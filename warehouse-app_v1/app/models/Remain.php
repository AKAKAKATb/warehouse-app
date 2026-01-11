<?php
$rootPath = dirname(__DIR__, 1);
require_once($rootPath . '/core/Database.php');
class Remain
{
    /**
     * Записать операцию в лог
     */
    private static function logOperation($productId, $operation, $quantityBefore, $quantityAfter)
    {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("
                INSERT INTO logs (datetime, product_id, operation, quantity_b, quantity_a)
                VALUES (NOW(), ?, ?, ?, ?)
            ");
            $stmt->execute([$productId, $operation, $quantityBefore, $quantityAfter]);
        } catch (Exception $e) {
            error_log("Ошибка логирования операции '$operation' для товара ID=$productId: " . $e->getMessage());
        }
    }
    /**
     * Приём товара
     */
    public static function receive($productId, $quantity)
    {
        if ($quantity <= 0) {
            return false;
        }

        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("
            INSERT INTO stock_transactions (product_id, operation_type, quantity_delta, created_at)
            VALUES (?, 'receipt', ?, NOW())
        ");
        $stmt->execute([$productId, $quantity]);

        // Обновляем остатки
        $stmt = $pdo->prepare("
            INSERT INTO remains (idProd, quantity)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE quantity = quantity + ?
        ");
        $stmt->execute([$productId, $quantity, $quantity]);

        // Получаем итоговый остаток
        $stmt = $pdo->prepare("SELECT quantity FROM remains WHERE idProd = ?");
        $stmt->execute([$productId]);
        $qtyAfter = (int)$stmt->fetchColumn();
        $qtyBefore = $qtyAfter - $quantity;

        // Логируем (без отката)
        self::logOperation($productId, 'прием', $qtyBefore, $qtyAfter);

        return true;
    }

    /**
     * Списание товара
     */
    public static function writeOff($productId, $quantity)
    {
        if ($quantity <= 0) {
            return false;
        }

        $pdo = Database::getConnection();

        // Проверяем остаток
        $stmt = $pdo->prepare("SELECT COALESCE(quantity, 0) as current_quantity FROM remains WHERE idProd = ?");
        $stmt->execute([$productId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $currentQuantity = $row['current_quantity'];

        if ($currentQuantity < $quantity) {
            return false;
        }

        // Вставляем транзакцию
        $stmt = $pdo->prepare("
            INSERT INTO stock_transactions (product_id, operation_type, quantity_delta, created_at)
            VALUES (?, 'writeoff', ?, NOW())
        ");
        $stmt->execute([$productId, -$quantity]);

        // Обновляем остатки
        $stmt = $pdo->prepare("
            UPDATE remains 
            SET quantity = quantity - ? 
            WHERE idProd = ?
        ");
        $stmt->execute([$quantity, $productId]);

        // Получаем итоговый остаток
        $stmt = $pdo->prepare("SELECT quantity FROM remains WHERE idProd = ?");
        $stmt->execute([$productId]);
        $qtyAfter = (int)$stmt->fetchColumn();
        $qtyBefore = $qtyAfter + $quantity;

        // Логируем (без отката)
        self::logOperation($productId, 'списание', $qtyBefore, $qtyAfter);

        return true;
    }
}