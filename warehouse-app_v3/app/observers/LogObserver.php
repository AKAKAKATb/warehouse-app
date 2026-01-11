<?php
require_once __DIR__ . '/Observer.php';
require_once __DIR__ . '/../core/Database.php';

class LogObserver implements Observer
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    private array $eventToOperation = [
        'product.created'   => 'добавление',
        'product.restored'  => 'восстановление',
        'product.deleted'   => 'удаление',
        'product.updated'   => 'обновление',
        'stock.received'    => 'прием',
        'stock.writeoff'    => 'списание',
    ];

    public function update(string $event, array $data): void
    {
        if (!isset($this->eventToOperation[$event])) {
            return; // Игнорируем неизвестные события
        }

        $operation = $this->eventToOperation[$event];

        try {
            if (str_starts_with($event, 'product.')) {
                $productId = $data['id'] ?? null;
                if ($productId === null) {
                    throw new InvalidArgumentException("Отсутствует 'id' в данных события '$event'");
                }
                $this->logProductEvent(
                    (int)$productId,
                    $operation,
                    $data['quantity_before'] ?? null,
                    $data['quantity_after'] ?? null
                );
            } else {
                $productId = $data['product_id'] ?? null;
                if ($productId === null) {
                    throw new InvalidArgumentException("Отсутствует 'product_id' в данных события '$event'");
                }
                $qtyBefore = $data['quantity_before'] ?? 0;
                $qtyAfter = $data['quantity_after'] ?? 0;
                $this->logStockEvent(
                    (int)$productId,
                    $operation,
                    (int)$qtyBefore,
                    (int)$qtyAfter
                );
            }
        } catch (Exception $e) {
            error_log("LogObserver error for event '$event': " . $e->getMessage());
            // Не прерываем выполнение основной логики из-за ошибки логирования
        }
    }

    private function logProductEvent(int $productId, string $operation, ?int $qtyBefore, ?int $qtyAfter): void
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO logs (datetime, product_id, operation, quantity_b, quantity_a)
            VALUES (NOW(), ?, ?, ?, ?)
        ");
        $stmt->execute([$productId, $operation, $qtyBefore, $qtyAfter]);
    }

    private function logStockEvent(int $productId, string $operation, int $qtyBefore, int $qtyAfter): void
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO logs (datetime, product_id, operation, quantity_b, quantity_a)
            VALUES (NOW(), ?, ?, ?, ?)
        ");
        $stmt->execute([$productId, $operation, $qtyBefore, $qtyAfter]);
    }
}