<?php
echo "<pre>";
define('PUBLIC_ACCESS', true);

// === НАСТРОЙКИ ===
$host = 'localhost';
$dbname = 'warehouse_develop_software';
$user = 'root';
$pass = '';

// === ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ ===

/**
 * Жёстко удаляет товар и все связанные записи по idProd
 */
function hardDeleteProductById($pdo, $productId) {
    if (!$productId) return;
    // 1. Удаляем из stock_transactions
    $stmt = $pdo->prepare("DELETE FROM stock_transactions WHERE product_id = ?");
    $stmt->execute([$productId]);
    // 2. Удаляем из logs
    $stmt = $pdo->prepare("DELETE FROM logs WHERE product_id = ?");
    $stmt->execute([$productId]);
    // 3. Удаляем из remains
    $stmt = $pdo->prepare("DELETE FROM remains WHERE idProd = ?");
    $stmt->execute([$productId]);
    // 4. Удаляем из products
    $stmt = $pdo->prepare("DELETE FROM products WHERE idProd = ?");
    $stmt->execute([$productId]);
}

function assertEqual($actual, $expected, $message) {
    if ($actual !== $expected) {
        throw new Exception("!!! $message\n   ОЖИДАЛОСЬ: $expected\n   ПОЛУЧЕНО: $actual!!!");
    }
    echo " $message\n";
}

// === ГЛОБАЛЬНАЯ ПЕРЕМЕННАЯ ДЛЯ ХРАНЕНИЯ ID ТЕСТОВОГО ТОВАРА ===
$testProductId = null;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    echo "Подключение к БД успешно\n\n";

    // Загрузка классов
    require_once __DIR__ . '/../app/observers/Observer.php';
    require_once __DIR__ . '/../app/observers/LogObserver.php';
    require_once __DIR__ . '/../app/models/ProductWriter.php';
    require_once __DIR__ . '/../app/models/Remain.php';

    // === ТЕСТЫ ===

    $writer = new ProductWriter($pdo);
    $logger = new LogObserver($pdo);
    $writer->attach($logger);
    $productId = $writer->create('TEST-INT-001', 'Тест целостности', 100.0);
    $testProductId = $productId;
    assertEqual($productId > 0, true, '+ Создание товара');

    $remain = new Remain($pdo);
    $remain->attach($logger);
    $success = $remain->receive($productId, 5);
    assertEqual($success, true, '+ Приём товара');

    $stmt = $pdo->prepare("SELECT quantity FROM remains WHERE idProd = ?");
    $stmt->execute([$productId]);
    $qty = (int)$stmt->fetchColumn();
    assertEqual($qty, 5, '+ Остаток = 5');

    $success = $remain->writeOff($productId, 2);
    assertEqual($success, true, '+ Списание товара');
    $stmt->execute([$productId]);
    $qty = (int)$stmt->fetchColumn();
    assertEqual($qty, 3, '+ Остаток = 3');

    $success = $remain->writeOff($productId, 10);
    assertEqual($success, false, '+ Нельзя списать больше, чем есть');

    // === ТЕСТ НА СООТВЕТСТВИЕ ОСТАТКОВ ===
    echo "\nПроверка соответствия остатков в remains и\nсуммы quantity_delta в stock_transactions...\n\n";

    $stmt = $pdo->query("
        SELECT r.idProd, r.quantity as current_quantity
        FROM remains r
        INNER JOIN products p ON r.idProd = p.idProd
        WHERE p.is_deleted = 0
    ");
    $remainsData = $stmt->fetchAll();

    foreach ($remainsData as $item) {
        $productId = $item['idProd'];
        $currentQuantity = $item['current_quantity'];

        $stmtSum = $pdo->prepare("
            SELECT COALESCE(SUM(quantity_delta), 0) as calculated_quantity
            FROM stock_transactions
            WHERE product_id = ?
        ");
        $stmtSum->execute([$productId]);
        $calculatedQuantity = (int)$stmtSum->fetch()['calculated_quantity'];

        assertEqual($currentQuantity, $calculatedQuantity, "Товар ID: $productId\n - остаток в remains    ($currentQuantity)\n - сумма quantity_delta ($calculatedQuantity)\n");
    }

    echo "\nВсе тесты пройдены!\n";

} catch (Throwable $e) {
    echo "ОШИБКА: " . $e->getMessage() . "!!!\n";
} finally {
    if (isset($pdo) && isset($testProductId)) {
        hardDeleteProductById($pdo, $testProductId);
    }
}
echo "<pre>";