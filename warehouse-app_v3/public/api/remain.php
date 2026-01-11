<?php
define('PUBLIC_ACCESS', true);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../app/core/Database.php';
require_once __DIR__ . '/../../app/models/Remain.php';
require_once __DIR__ . '/../../app/observers/LogObserver.php';
require_once __DIR__ . '/../../app/factories/StockOperationFactory.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Только POST-запросы разрешены']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$productId = $input['product_id'] ?? null;
$quantity = $input['quantity'] ?? null;
$action = $_GET['action'] ?? '';

if (!$productId || !$quantity || !in_array($action, ['receive', 'writeoff'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Некорректные параметры']);
    exit;
}

try {
    $pdo = Database::getConnection();
    $remain = new Remain($pdo);

    // Подключаем логирование через Observer
    $logger = new LogObserver($pdo);
    $remain->attach($logger); // ← требует реализации attach/notify в Remain

    $operationType = $action === 'receive' ? 'receipt' : 'writeoff';
    $operation = StockOperationFactory::create($operationType, $remain);
    $success = $operation->execute((int)$productId, (int)$quantity);

    if ($success) {
        echo json_encode(['status' => 'ok']);
    } else {
        http_response_code(400);
        echo json_encode([
            'error' => $action === 'writeoff'
                ? 'Недостаточно остатка для списания'
                : 'Ошибка приёма товара'
        ]);
    }
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    error_log("API remain error: " . $e->getMessage());
    echo json_encode(['error' => 'Внутренняя ошибка сервера']);
}