<?php

interface Observer
{
    /**
     * Реакция на событие
     *
     * @param string $event Название события (например, 'product.created')
     * @param array $data Данные события
     */
    public function update(string $event, array $data): void;
}