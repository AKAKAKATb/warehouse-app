<?php

interface StockOperation
{
    /**
     * Выполнить складскую операцию
     *
     * @param int $productId ID товара
     * @param int $quantity Количество
     * @return bool Успешность операции
     */
    public function execute(int $productId, int $quantity): bool;
}