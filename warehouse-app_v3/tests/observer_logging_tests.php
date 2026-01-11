<?php
echo "<pre>";
define('PUBLIC_ACCESS', true);

$host = 'localhost';
$dbname = 'warehouse_develop_software';
$user = 'root';
$pass = '';

// Глобальные переменные для хранения ID товаров
$mainTestId = null;
$errorTestId = null;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    echo "Подключение к БД успешно\n";

    require_once __DIR__ . '/../app/observers/Observer.php';
    require_once __DIR__ . '/../app/observers/LogObserver.php';
    require_once __DIR__ . '/../app/models/ProductWriter.php';
    require_once __DIR__ . '/../app/models/Remain.php';

    function assertEqual($actual, $expected, $message) {
        if ($actual !== $expected) {
            throw new Exception("!!!$message\n   ОЖИДАЛОСЬ: $expected\n   ПОЛУЧЕНО: $actual!!!");
        }
        echo " $message\n";
    }

    function getLogEntry($pdo, $productId, $operation) {
        $stmt = $pdo->prepare("
            SELECT operation, quantity_b, quantity_a
            FROM logs
            WHERE product_id = ? AND operation = ?
            ORDER BY datetime DESC
            LIMIT 1
        ");
        $stmt->execute([$productId, $operation]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // === ТЕСТЫ ===

    echo "\n Запись в лог операции \"добавление\"\n";
    $writer = new ProductWriter($pdo);
    $logger = new LogObserver($pdo);
    $writer->attach($logger);

    $id1 = $writer->create('OBS-001', 'Товар для Observer', 100.0);
    $mainTestId = $id1;

    $log = getLogEntry($pdo, $id1, 'добавление');
    assertEqual($log['operation'], 'добавление', ' + Записано событие "добавление"');
    assertEqual($log['quantity_b'], null, ' + кол-во до = NULL');
    assertEqual($log['quantity_a'], 0, ' + кол-во после = 0');

    echo "\n Запись в лог операции \"удаление\"\n";
    $success = $writer->delete($id1);
    assertEqual($success, true, ' + Товар удалён');
    $log = getLogEntry($pdo, $id1, 'удаление');
    assertEqual($log['operation'], 'удаление', ' + Записано событие "удаление"');
    assertEqual((int)$log['quantity_b'], 0, ' + кол-во до = 0');
    assertEqual($log['quantity_a'], null, ' + кол-во после = NULL');

    echo "\n Запись в лог операции \"восстановление\"\n";
    $id2 = $writer->create('OBS-001', 'Восстановленный', 150.0);
    assertEqual($id2, $id1, ' + Восстановлен тот же ID');
    $log = getLogEntry($pdo, $id1, 'восстановление');
    assertEqual($log['operation'], 'восстановление', ' + Записано событие "восстановление"');

    echo "\n Запись в лог операции \"обновление\"\n";
    $writer->update($id1, 'Обновлённый товар', 200.0);
    $log = getLogEntry($pdo, $id1, 'обновление');
    assertEqual($log['operation'], 'обновление', ' + Записано событие "обновление"');

    echo "\n Запись в лог операции \"приём\"\n";
    $remain = new Remain($pdo);
    $remain->attach($logger);
    $success = $remain->receive($id1, 10);
    assertEqual($success, true, ' + Приём выполнен');
    $log = getLogEntry($pdo, $id1, 'прием');
    assertEqual($log['operation'], 'прием', ' + Записано событие "прием"');
    assertEqual((int)$log['quantity_b'], 0, ' + Остаток до приёма = 0');
    assertEqual((int)$log['quantity_a'], 10, ' + Остаток после приёма = 10');

    echo "\n Запись в лог операции \"списание\"\n";
    $success = $remain->writeOff($id1, 3);
    assertEqual($success, true, ' + Списание выполнено');
    $log = getLogEntry($pdo, $id1, 'списание');
    assertEqual($log['operation'], 'списание', ' + Записано событие "списание"');
    assertEqual((int)$log['quantity_b'], 10, ' + Остаток до списания = 10');
    assertEqual((int)$log['quantity_a'], 7, ' + Остаток после списания = 7');

    echo "\n Ошибка в Observer не ломает операцию\n";
    class BrokenObserver implements Observer {
        public function update(string $event, array $data): void {
            throw new Exception("Искусственная ошибка");
        }
    }
    $writerTest = new ProductWriter($pdo);
    $writerTest->attach(new BrokenObserver());
    try {
        $errorId = $writerTest->create('OBS-ERROR', 'Товар с ошибкой', 99.9);
        $errorTestId = $errorId; // ← сохраняем ID!
        echo "  + Операция прошла, несмотря на ошибку в Observer\n";
    } catch (Exception $e) {
        throw new Exception("ОШИБКА OBSERVER ПРЕРВАЛА ОСНОВНУЮ ОПЕРАЦИЮ");
    }

    echo "\nВсе тесты Observer и логирования пройдены!\n";

} catch (Exception $e) {
    echo "!!!ОШИБКА: " . $e->getMessage() . "!!!\n";
} finally {
    // === ЖЁСТКОЕ УДАЛЕНИЕ ВСЕХ ТЕСТОВЫХ ТОВАРОВ ===
    $idsToDelete = array_filter([$mainTestId, $errorTestId]);
    foreach ($idsToDelete as $id) {
        if (!$id) continue;
        try {
            $pdo->prepare("DELETE FROM stock_transactions WHERE product_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM logs WHERE product_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM remains WHERE idProd = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM products WHERE idProd = ?")->execute([$id]);
        } catch (Exception $e) {
            echo "\n!!!НЕ УДАЛОСЬ УДАЛИТЬ ТОВАР ID=$id: " . $e->getMessage() . "\n";
        }
    }
}
echo "</pre>";