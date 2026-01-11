<?php
error_reporting(E_ALL);
ini_set('display_errors', 0); // ← отключить в продакшене
define('PUBLIC_ACCESS', true);
header('Content-Type: application/json; charset=utf-8');

$rootPath = dirname(__DIR__, 2);
require_once $rootPath . '/app/core/Database.php';
require_once $rootPath . '/app/controllers/ProductController.php';

// Вспомогательные функции
function respond($data, int $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function getJsonInput(): array {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    return is_array($data) ? $data : [];
}

// Основная логика
try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $path = $_GET['path'] ?? '';
        $query = $_GET['query'] ?? '';

        switch ($path) {
            case 'list_actual':
                $data = ProductController::list_actual();
                break;
            case 'list_all':
                $data = ProductController::list_all();
                break;
            case 'summary':
                $data = ProductController::summary();
                break;
            case 'search':
                $data = ProductController::search($query);
                break;
            default:
                respond(['error' => 'Метод не найден'], 404);
        }
        respond($data);

    } elseif ($method === 'POST') {
        $action = $_GET['action'] ?? 'create';
        $input = getJsonInput();

        // Валидация и маршрутизация
        switch ($action) {
            case 'delete':
                $idProd = $input['idProd'] ?? null;
                if (!$idProd) respond(['error' => 'Не указан idProd'], 400);
                $result = ProductController::delete($idProd);
                break;

            case 'update':
                $idProd = $input['idProd'] ?? null;
                $name = trim($input['name'] ?? '');
                $price = $input['price'] ?? null;
                if (!$idProd || $name === '' || !is_numeric($price)) {
                    respond(['error' => 'Некорректные данные'], 400);
                }
                $result = ProductController::update($idProd, $name, (float)$price);
                break;

            case 'create':
            default:
                $article = trim($input['article'] ?? '');
                $name = trim($input['name'] ?? '');
                $price = $input['price'] ?? null;
                if ($article === '' || $name === '' || !is_numeric($price)) {
                    respond(['error' => 'Не все обязательные поля заполнены или цена некорректна'], 400);
                }
                $result = ProductController::create($article, $name, (float)$price);
        }

        respond($result ?? ['status' => 'ok']);

    } else {
        respond(['error' => 'Разрешены только GET и POST запросы'], 405);
    }

} catch (Throwable $e) {
    error_log("API products error: " . $e->getMessage());
    respond(['error' => 'Внутренняя ошибка сервера'], 500);
}