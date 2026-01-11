<?php
$rootPath = dirname(__DIR__, 1);
require_once $rootPath . '/core/Database.php';
require_once $rootPath . '/observers/Observer.php'; // ← добавлено для корректной типизации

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
            try {
                $observer->update($event, $data);
            } catch (Exception $e) {
                error_log("Observer error in Remain: " . $e->getMessage());
                // Игнорируем ошибку
            }
        }
    }

    /**
     * Приём товара
     */
    public function receive(int $productId, int $quantity): bool
    {
        if ($quantity <= 0) {
            return false;
        }

        // Начинаем транзакцию для целостности данных
        $this->pdo->beginTransaction();
        try {
            // Фиксируем транзакцию склада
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

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollback();
            throw $e; // или логировать и возвращать false
        }
    }

    /**
     * Списание товара
     */
    public function writeOff(int $productId, int $quantity): bool
    {
        if ($quantity <= 0) {
            return false;
        }

        // Проверяем наличие достаточного остатка
        $stmt = $this->pdo->prepare("SELECT COALESCE(quantity, 0) FROM remains WHERE idProd = ?");
        $stmt->execute([$productId]);
        $currentQuantity = (int)$stmt->fetchColumn();

        if ($currentQuantity < $quantity) {
            return false;
        }

        // Начинаем транзакцию
        $this->pdo->beginTransaction();
        try {
            // Фиксируем транзакцию склада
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

            $qtyAfter = $currentQuantity - $quantity;
            $qtyBefore = $currentQuantity;

            $this->notify('stock.writeoff', [
                'product_id' => $productId,
                'quantity_before' => $qtyBefore,
                'quantity_after' => $qtyAfter
            ]);

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollback();
            throw $e;
        }
    }
}