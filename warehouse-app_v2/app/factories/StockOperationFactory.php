<?php
require_once __DIR__ . '/../models/operations/ReceiptOperation.php';
require_once __DIR__ . '/../models/operations/WriteoffOperation.php';
/*
class StockOperationFactory
{
    /**
     * Создать операцию по типу
     *
     * @param string $operationType 'receipt' или 'writeoff'
     * @param Remain $remain Экземпляр Remain с подключением к БД
     * @return StockOperation
     * @throws InvalidArgumentException Если тип не поддерживается
     * /
    public static function create(string $operationType, Remain $remain): StockOperation
    {
        return match ($operationType) {
            'receipt' => new ReceiptOperation($remain),
            'writeoff' => new WriteoffOperation($remain),
            default => throw new InvalidArgumentException("Неизвестный тип операции: $operationType"),
        };
    }
}*/

class StockOperationFactory
{
    private static array $handlers = [];

    public static function register(string $type, callable $factory): void
    {
        self::$handlers[$type] = $factory;
    }

    public static function create(string $operationType, Remain $remain): StockOperation
    {
        if (!isset(self::$handlers[$operationType])) {
            throw new InvalidArgumentException("Неизвестный тип операции: $operationType");
        }
        return self::$handlers[$operationType]($remain);
    }
}

// Регистрация (например, в bootstrap.php)
StockOperationFactory::register('receipt', fn(Remain $r) => new ReceiptOperation($r));
StockOperationFactory::register('writeoff', fn(Remain $r) => new WriteoffOperation($r));