<?php
require_once __DIR__ . '/../models/Remain.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../factories/StockOperationFactory.php';
require_once __DIR__ . '/../observers/LogObserver.php';

class RemainController
{
    /**
     * Создаёт экземпляр Remain с подключённым LogObserver
     */
    private static function getRemainWithLogger(): Remain
    {
        $pdo = Database::getConnection();
        $remain = new Remain($pdo);
        $logger = new LogObserver($pdo);
        $remain->attach($logger);
        return $remain;
    }

    /**
     * Выполнить складскую операцию (приём или списание)
     */
    public static function handleOperation(string $operationType): array
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $productId = $input['product_id'] ?? null;
        $quantity = $input['quantity'] ?? null;

        if (!$productId || !$quantity) {
            return ['error' => 'Не указаны product_id или quantity'];
        }

        try {
            $remain = self::getRemainWithLogger();
            $operation = StockOperationFactory::create($operationType, $remain);
            $success = $operation->execute((int)$productId, (int)$quantity);

            if ($success) {
                return ['status' => 'ok'];
            }

            $errorMsg = $operationType === 'writeoff'
                ? 'Недостаточно остатка для списания'
                : 'Ошибка приёма товара';
            return ['error' => $errorMsg];

        } catch (InvalidArgumentException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    // Обратная совместимость
    public static function receive(): array
    {
        return self::handleOperation('receipt');
    }

    public static function writeOff(): array
    {
        return self::handleOperation('writeoff');
    }
}