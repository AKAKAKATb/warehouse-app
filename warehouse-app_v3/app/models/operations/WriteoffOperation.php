<?php
require_once __DIR__ . '/StockOperation.php';
require_once __DIR__ . '/../Remain.php';

class WriteoffOperation implements StockOperation
{
    private Remain $remain;

    public function __construct(Remain $remain)
    {
        $this->remain = $remain;
    }

    public function execute(int $productId, int $quantity): bool
    {
        return $this->remain->writeOff($productId, $quantity);
    }
}