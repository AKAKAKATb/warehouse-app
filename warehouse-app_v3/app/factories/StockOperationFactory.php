<?php
require_once __DIR__ . '/../models/operations/ReceiptOperation.php';
require_once __DIR__ . '/../models/operations/WriteoffOperation.php';
require_once __DIR__ . '/../models/operations/WriteoffOperation.php';


class StockOperationFactory
{
    private static array $handlers = [];

    /**
     * Регистрирует обработчик для типа операции
     */
    public static function register(string $type, callable $factory): void
    {
        self::$handlers[$type] = $factory;
    }

    /**
     * Создаёт операцию по типу
     *
     * @throws InvalidArgumentException если тип не зарегистрирован
     */
    public static function create(string $operationType, Remain $remain): StockOperation
    {
        if (!isset(self::$handlers[$operationType])) {
            throw new InvalidArgumentException("Неизвестный тип операции: $operationType");
        }
        return self::$handlers[$operationType]($remain);
    }
}

StockOperationFactory::register('receipt', fn(Remain $r) => new ReceiptOperation($r));
StockOperationFactory::register('writeoff', fn(Remain $r) => new WriteoffOperation($r));
