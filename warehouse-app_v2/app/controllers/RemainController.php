<?php
require_once __DIR__ . '/../models/Remain.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../factories/StockOperationFactory.php';
require_once __DIR__ . '/../observers/LogObserver.php';

class RemainController
{
    /**
     * Выполнить складскую операцию (приём или списание)
     */
    public static function handleOperation(string $operationType)
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $productId = $input['product_id'] ?? null;
        $quantity = $input['quantity'] ?? null;

        if (!$productId || !$quantity) {
            return ['error' => 'Не указаны product_id или quantity'];
        }

        $pdo = Database::getConnection();
        $remain = new Remain($pdo);
        $logger = new LogObserver($pdo);
        $remain->attach($logger);

        try {
            $operation = StockOperationFactory::create($operationType, $remain);
            $success = $operation->execute((int)$productId, (int)$quantity);

            if ($success) {
                return ['status' => 'ok'];
            } else {
                $errorMsg = $operationType === 'writeoff'
                    ? 'Недостаточно остатка для списания'
                    : 'Ошибка приёма товара';
                return ['error' => $errorMsg];
            }
        } catch (InvalidArgumentException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    // Сохраняем старые методы для обратной совместимости (опционально)
    public static function receive()
    {
        return self::handleOperation('receipt');
    }

    public static function writeOff()
    {
        return self::handleOperation('writeoff');
    }
}
