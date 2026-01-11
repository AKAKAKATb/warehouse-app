<?php
echo "<pre>";
define('BASE_URL', 'http://localhost/warehouse-app/public');

// === ГЛОБАЛЬНЫЕ ПЕРЕМЕННЫЕ ДЛЯ ОЧИСТКИ ===
$testProductId = null;
$pdoForCleanup = null;

// === ФУНКЦИИ ===

function request($method, $path, $data = null) {
    $url = BASE_URL . $path;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_NOBODY, false);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        }
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $body = substr($response, $headerSize);
    curl_close($ch);

    $json = json_decode($body, true);
    return [$httpCode, $json ?: $body];
}

function assertEqual($actual, $expected, $message) {
    if ($actual !== $expected) {
        throw new Exception(" $message\n!!!ОЖИДАЛОСЬ: $expected\n   ПОЛУЧЕНО: $actual!!!");
    }
    echo " $message\n";
}

// === ИНИЦИАЛИЗАЦИЯ PDO ДЛЯ ОЧИСТКИ ===
function initPdoForCleanup() {
    global $pdoForCleanup;
    if ($pdoForCleanup === null) {
        $host = 'localhost';
        $dbname = 'warehouse_develop_software';
        $user = 'root';
        $pass = '';
        $pdoForCleanup = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
    }
    return $pdoForCleanup;
}

// === ЖЁСТКОЕ УДАЛЕНИЕ ТОВАРА ИЗ БД ===
function hardDeleteTestProduct($productId) {
    if (!$productId) return;

    try {
        $pdo = initPdoForCleanup();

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

        //echo "🧹 Тестовый товар (ID: $productId) жёстко удалён из всех таблиц.\n";

    } catch (Exception $e) {
        echo "!!!НЕ УДАЛОСЬ ЖЕСТКО УДАЛИТЬ ТЕСТОВЫЙ ТОВАР: " . $e->getMessage() . "!!!\n";
    }
}

// === ОСНОВНОЙ КОД ТЕСТА ===

echo "Тесты API-контрактов...\n\n";

try {
    // --- Тест 1–2: Чтение ---
    [$code, $data] = request('GET', '/api/products.php?path=list_actual');
    assertEqual($code, 200, '+ HTTP 200 при запросе списка');
    assertEqual(is_array($data), true, '+ Ответ — массив');

    [$code, $data] = request('GET', '/api/products.php?path=search&q=несуществующий_товар_12345');
    assertEqual($code, 200, '+ HTTP 200 даже при пустом результате');

    // --- Тест 3: Создание товара ---
    $testArticle = 'API-TEST-' . time();
    [$code, $data] = request('POST', '/api/products.php', [
        'article' => $testArticle,
        'name' => 'Тестовый товар из API',
        'price' => 99.9
    ]);
    assertEqual($code, 200, '+ HTTP 200 при успешном создании');
    assertEqual($data['status'] ?? null, 'ok', '+ Ответ содержит { "status": "ok" }');

    // Получаем ID созданного товара через поиск
    [$code, $list] = request('GET', '/api/products.php?path=search&query=' . urlencode($testArticle));
    if ($code === 200 && !empty($list)) {
        global $testProductId;
        $testProductId = $list[0]['idProd'];
        echo " Создан тестовый товар с ID: $testProductId\n";
    }

    // --- Тест 4: Ошибка создания ---
    [$code, $data] = request('POST', '/api/products.php', [
        'article' => '',
        'name' => 'Без артикула',
        'price' => 50
    ]);
    assertEqual($code, 400, '+ HTTP 400 при некорректных данных');
    assertEqual(isset($data['error']), true, '+ Ответ содержит поле "error"');

    // --- Тесты 5–7: Обновление и операции (если есть товары) ---
    [$code, $allList] = request('GET', '/api/products.php?path=list_actual');
    if (!empty($allList)) {
        $productId = $allList[0]['idProd'];

        [$code, $data] = request('POST', '/api/products.php?action=update', [
            'idProd' => $productId,
            'name' => 'Обновлённое название',
            'price' => 199.9
        ]);
        assertEqual($code, 200, '+ HTTP 200 при обновлении');

        [$code, $data] = request('POST', '/api/remain.php?action=receive', [
            'product_id' => $productId,
            'quantity' => 5
        ]);
        assertEqual($code, 200, '+ HTTP 200 при приёме');

        [$code, $data] = request('POST', '/api/remain.php?action=receive', [
            'product_id' => $productId,
            'quantity' => -5
        ]);
        assertEqual(isset($data['error']), true, '+ Ошибка при отрицательном количестве');
    }

    // --- Тесты 8–10: Прочие проверки ---
    [$code, $data] = request('GET', '/api/products.php?path=unknown_method');
    assertEqual($code, 404, '+ HTTP 404 при неизвестном path');

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, BASE_URL . '/api/products.php');
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    assertEqual($httpCode, 405, '+ HTTP 405 при недопустимом методе');

    [$code, $data] = request('GET', '/api/logs.php');
    assertEqual($code, 200, '+ HTTP 200 при запросе истории');

    echo "\nВсе тесты API-контрактов пройдены!\n";

} catch (Throwable $e) {
    echo "!!!ОШИБКА: " . $e->getMessage() . "!!!\n";
} finally {
    // === ЖЁСТКАЯ ОЧИСТКА ===
    if (isset($testProductId)) {
        hardDeleteTestProduct($testProductId);
    }
}

echo "<pre>";