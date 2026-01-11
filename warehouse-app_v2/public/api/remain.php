<?php
define('PUBLIC_ACCESS', true);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../app/controllers/RemainController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Только POST']);
    exit;
}

try {
    $action = $_GET['action'] ?? '';

    switch ($action) {
        case 'receive':
            $result = RemainController::handleOperation('receipt');
            break;

        case 'writeoff':
            $result = RemainController::handleOperation('writeoff');
            break;

        default:
            http_response_code(400);
            $result = ['error' => 'Неизвестное действие'];
    }

    echo json_encode($result, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}