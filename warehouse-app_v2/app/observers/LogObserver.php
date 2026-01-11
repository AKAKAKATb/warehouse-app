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
/*
    public function update(string $event, array $data): void
    {
        try {
            switch ($event) {
                case 'product.created':
                    $this->logProductEvent($data['id'], 'добавление', null, 0);
                    break;
                case 'product.restored':
                    $this->logProductEvent($data['id'], 'восстановление', null, 0);
                    break;
                case 'product.deleted':
                    $this->logProductEvent($data['id'], 'удаление', $data['quantity_before'], null);
                    break;
                case 'product.updated':
                    $this->logProductEvent( 
                        $data['product_id'],
                        'обновление',
                        $data['quantity_before'],
                        $data['quantity_after']
                    );
                    break;
                case 'stock.received':
                    $this->logStockEvent(
                        $data['product_id'],
                        'прием',
                        $data['quantity_before'],
                        $data['quantity_after']
                    );
                    break;
                case 'stock.writeoff':
                    $this->logStockEvent(
                        $data['product_id'],
                        'списание',
                        $data['quantity_before'],
                        $data['quantity_after']
                    );
                    break;
            }
        } catch (Exception $e) {
            error_log("Ошибка логирования события '$event': " . $e->getMessage());
        }
    }*/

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
            return; // или throw
        }

        $operation = $this->eventToOperation[$event];
        
        // Определяем, какие данные передавать
        if (str_starts_with($event, 'product.')) {
            $this->logProductEvent($data['id'], $operation, $data['quantity_before'] ?? null, $data['quantity_after'] ?? null);
        } else {
            $this->logStockEvent($data['product_id'], $operation, $data['quantity_before'], $data['quantity_after']);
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