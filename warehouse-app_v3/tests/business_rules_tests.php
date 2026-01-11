<?php
echo "<pre>";
define('PUBLIC_ACCESS', true);

$host = 'localhost';
$dbname = 'warehouse_develop_software';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    echo "Подключение к БД успешно\n\n";

    // Очистка тестовых данных
    $stmt = $pdo->prepare("DELETE FROM products WHERE article LIKE 'TEST-BR-%'");
    $stmt->execute();

    // Загрузка классов
    require_once __DIR__ . '/../app/models/ProductWriter.php';

    function assertThrows($callback, $message) {
        try {
            $callback();
            throw new Exception("!!! $message — ИСКЛЮЧЕНИЕ НЕ БЫЛО ВЫБРОШЕНО!!!\n");
        } catch (InvalidArgumentException $e) {
            echo " $message\n";
        }
    }

    $writer = new ProductWriter($pdo);
    assertThrows(function() use ($writer) {
        $writer->create('TEST-BR-001', 'Товар', -100.0);
    }, '+ Нельзя создать товар с отрицательной ценой');

    assertThrows(function() use ($writer) {
        $writer->create('TEST-BR-002', 'A', 100.0);
    }, '+ Нельзя создать товар с наименованием короче 2 символов');

    assertThrows(function() use ($writer) {
        $writer->create('', 'Товар', 100.0);
    }, '+ Нельзя создать товар с пустым артикулом');

    $id1 = $writer->create('TEST-BR-UNIQUE', 'Товар 1', 100.0);
    assertThrows(function() use ($writer) {
        $writer->create('TEST-BR-UNIQUE', 'Товар 2', 200.0);
    }, '+ Нельзя создать второй активный товар с тем же артикулом');

    $writer->delete($id1);
    $id2 = $writer->create('TEST-BR-UNIQUE', 'Восстановленный', 150.0);
    if ($id2 === $id1) {
        echo " + Восстановление удалённого товара разрешено\n";
    } else {
        throw new Exception("!!!ВОССТАНОВЛЕНИЕ НЕ ВЕРНУЛО ТОГО ЖЕ ID!!!\n");
    }

    require_once __DIR__ . '/../app/models/Remain.php';
    $remain = new Remain($pdo);
    $success = $remain->writeOff($id1, 999); // заведомо много
    if ($success === false) {
        echo " + Списание отклонено при недостатке остатка\n";
    } else {
        throw new Exception("!!!СПИСАНИЕ НЕ ДОЛЖНО БЫТЬ РАЗРЕШЕНО!!!");
    }

    $success = $remain->receive($id1, 0);
    if ($success === false) {
        echo " + Приём 0 товаров отклонён\n";
    } else {
        throw new Exception("!!!ПРИЁМ С QUANTITY = 0 НЕ ДОЛЖЕН ВЫПОЛНЯТЬСЯ!!!");
    }

    echo "\nВсе тесты бизнес-правил пройдены!\n";

} catch (Throwable $e) {
    echo "!!!ОШИБКА: " . $e->getMessage() . "!!!\n";
} finally {
    if (isset($pdo)) {
        $stmt = $pdo->prepare("DELETE FROM products WHERE article LIKE 'TEST-BR-%'");
        $stmt->execute();
    }
}
echo "<pre>";