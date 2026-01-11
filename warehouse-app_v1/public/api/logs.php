<?php
define('PUBLIC_ACCESS', true);
header('Content-Type: application/json; charset=utf-8');

$rootPath = dirname(__DIR__, 2);
require_once($rootPath . '/app/controllers/LogController.php');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['error' => 'Только GET']);
        exit;
    }

    $article = $_GET['article'] ?? '';
    $operation = $_GET['operation'] ?? 'all';
    $dateFrom = $_GET['dateFrom'] ?? '';
    $dateTo = $_GET['dateTo'] ?? '';
    $limit = $_GET['limit'] ?? 100;
    $data = LogController::search($article, $operation, $dateFrom, $dateTo);

    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_NUMERIC_CHECK);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}