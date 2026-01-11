<?php
$rootPath = dirname(__DIR__, 1);
require_once($rootPath . '/core/Database.php');
class Remain
{
    private PDO $pdo;
    private array $observers = [];
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }
    public function attach(Observer $observer): void
    {
        $this->observers[] = $observer;
    }
    private function notify(string $event, array $data): void
    {
        foreach ($this->observers as $observer) {
            $observer->update($event, $data);
        }
    }

    /**
     * Приём товара
     */
    public function receive($productId, $quantity)
    {
        if ($quantity <= 0) {
            return false;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO stock_transactions (product_id, operation_type, quantity_delta, created_at)
            VALUES (?, 'receipt', ?, NOW())
        ");
        $stmt->execute([$productId, $quantity]);

        // Обновляем остатки
        $stmt = $this->pdo->prepare("
            INSERT INTO remains (idProd, quantity)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE quantity = quantity + ?
        ");
        $stmt->execute([$productId, $quantity, $quantity]);

        // Получаем итоговый остаток
        $stmt = $this->pdo->prepare("SELECT quantity FROM remains WHERE idProd = ?");
        $stmt->execute([$productId]);
        $qtyAfter = (int)$stmt->fetchColumn();
        $qtyBefore = $qtyAfter - $quantity;

        $this->notify('stock.received', [
            'product_id' => $productId,
            'quantity_before' => $qtyBefore,
            'quantity_after' => $qtyAfter
        ]);

        return true;
    }

    /**
     * Списание товара
     */
    public function writeOff($productId, $quantity)
    {
        if ($quantity <= 0) {
            return false;
        }

        $stmt = $this->pdo->prepare("SELECT COALESCE(quantity, 0) as current_quantity FROM remains WHERE idProd = ?");
        $stmt->execute([$productId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $currentQuantity = $row['current_quantity'];

        if ($currentQuantity < $quantity) {
            return false;
        }

        // Вставляем транзакцию
        $stmt = $this->pdo->prepare("
            INSERT INTO stock_transactions (product_id, operation_type, quantity_delta, created_at)
            VALUES (?, 'writeoff', ?, NOW())
        ");
        $stmt->execute([$productId, -$quantity]);

        // Обновляем остатки
        $stmt = $this->pdo->prepare("
            UPDATE remains 
            SET quantity = quantity - ? 
            WHERE idProd = ?
        ");
        $stmt->execute([$quantity, $productId]);

        // Получаем итоговый остаток
        $stmt = $this->pdo->prepare("SELECT quantity FROM remains WHERE idProd = ?");
        $stmt->execute([$productId]);
        $qtyAfter = (int)$stmt->fetchColumn();
        $qtyBefore = $qtyAfter + $quantity;

        $this->notify('stock.writeoff', [
            'product_id' => $productId,
            'quantity_before' => $qtyBefore,
            'quantity_after' => $qtyAfter
        ]);

        return true;
    }
}