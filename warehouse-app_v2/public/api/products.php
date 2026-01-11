<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
define('PUBLIC_ACCESS', true);
header('Content-Type: application/json; charset=utf-8');

$rootPath = dirname(__DIR__, 2);
require_once($rootPath . '/app/controllers/ProductController.php');

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $path = $_GET['path'] ?? null;
        $id = $_GET['id'] ?? null;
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
                http_response_code(404);
                throw new Exception('Метод не найден');
        }
        echo json_encode($data, JSON_UNESCAPED_UNICODE);

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_GET['action'] ?? null;
        if ($action === 'delete') {
            $input = json_decode(file_get_contents('php://input'), true);
            $idProd = $input['idProd'] ?? null;

            if (!$idProd) {
                http_response_code(400);
                echo json_encode(['error' => 'Не указан idProd']);
                exit;
            }

            $result = ProductController::delete($idProd);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
            exit;
        } else if ($action === 'update') {
            $input = json_decode(file_get_contents('php://input'), true);
            $idProd = $input['idProd'] ?? null;
            $name = $input['name'] ?? '';
            $price = $input['price'] ?? null;

            if (!$idProd || $name === '' || !is_numeric($price)) {
                http_response_code(400);
                echo json_encode(['error' => 'Некорректные данные']);
                exit;
            }

            $result = ProductController::update($idProd, $name, (float)$price);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
            exit;
        } else {
            $input = json_decode(file_get_contents('php://input'), true);

            $article = isset($input['article']) ? trim($input['article']) : '';
            $name = isset($input['name']) ? trim($input['name']) : '';
            $price = isset($input['price']) ? $input['price'] : null;

            if ($article === '' || $name === '' || !is_numeric($price)) {
                http_response_code(400);
                echo json_encode(['error' => 'Не все обязательные поля заполнены или цена некорректна']);
                exit;
            }

            $result = ProductController::create($article, $name, (float)$price);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        }
    } else {
        http_response_code(405);
        echo json_encode(['error' => 'Разрешены только GET и POST запросы']);
    }

} catch (Throwable $e) { 
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}