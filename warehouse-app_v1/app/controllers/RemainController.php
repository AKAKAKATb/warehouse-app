<?php
require_once __DIR__ . '/../models/Remain.php';

class RemainController
{
    /**
     * Приём товара
     */
    public static function receive()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $productId = $input['product_id'] ?? null;
        $quantity = $input['quantity'] ?? null;

        if (!$productId || !$quantity) {
            return ['error' => 'Не указаны product_id или quantity'];
        }

        $success = Remain::receive($productId, $quantity);

        if ($success) {
            return ['status' => 'ok'];
        } else {
            return ['error' => 'Ошибка приёма товара'];
        }
    }

    /**
     * Списание товара
     */
    public static function writeOff()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $productId = $input['product_id'] ?? null;
        $quantity = $input['quantity'] ?? null;

        if (!$productId || !$quantity) {
            return ['error' => 'Не указаны product_id или quantity'];
        }

        $success = Remain::writeOff($productId, $quantity);

        if ($success) {
            return ['status' => 'ok'];
        } else {
            return ['error' => 'Недостаточно остатка для списания'];
        }
    }
}