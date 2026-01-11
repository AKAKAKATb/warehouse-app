<?php
define('PUBLIC_ACCESS', true);
header('Content-Type: application/json; charset=utf-8');

$rootPath = dirname(__DIR__, 2);
require_once($rootPath . '/app/controllers/ProductController.php');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['error' => 'Только GET']);
        exit;
    }

    $query = $_GET['q'] ?? '';
    $data = ProductController::searchDeficit($query);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}