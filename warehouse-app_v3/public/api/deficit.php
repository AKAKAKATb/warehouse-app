<?php
define('PUBLIC_ACCESS', true);
header('Content-Type: application/json; charset=utf-8');

// Отключить вывод ошибок в продакшене
ini_set('display_errors', 0);

$rootPath = dirname(__DIR__, 2);
require_once $rootPath . '/app/controllers/ProductController.php';

/**
 * Унифицированный ответ API
 */
function respond(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_NUMERIC_CHECK);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        respond(['error' => 'Только GET-запросы разрешены'], 405);
    }

    $query = trim($_GET['q'] ?? '');

    $data = ProductController::searchDeficit($query);

    respond($data);

} catch (Throwable $e) {
    error_log("API deficit error: " . $e->getMessage());
    respond(['error' => 'Внутренняя ошибка сервера'], 500);
}