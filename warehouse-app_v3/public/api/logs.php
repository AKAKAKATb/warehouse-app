<?php
define('PUBLIC_ACCESS', true);
header('Content-Type: application/json; charset=utf-8');

$rootPath = dirname(__DIR__, 2);
require_once $rootPath . '/app/core/Database.php';
require_once $rootPath . '/app/controllers/LogController.php';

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

    $pdo = Database::getConnection();
    $controller = new LogController($pdo);

    // Валидация и фильтрация входных данных
    $article   = trim($_GET['article'] ?? '');
    $operation = $_GET['operation'] ?? 'all';
    $dateFrom  = trim($_GET['dateFrom'] ?? '');
    $dateTo    = trim($_GET['dateTo'] ?? '');
    $limit     = (int)($_GET['limit'] ?? 100);

    // Опционально: ограничить максимальное значение limit
    $limit = min($limit, 1000);

    // Вызов контроллера
    $data = $controller->search($article, $operation, $dateFrom, $dateTo);
   
    respond($data);

} catch (Throwable $e) {
    error_log("API logs error: " . $e->getMessage());
    respond(['error' => 'Внутренняя ошибка сервера'], 500);
}