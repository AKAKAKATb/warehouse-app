<?php
$rootPath = dirname(__DIR__, 1);
require_once $rootPath . '/models/ProductReader.php';
require_once $rootPath . '/models/ProductWriter.php';
require_once $rootPath . '/core/Database.php';
require_once __DIR__ . '/../observers/LogObserver.php';

class ProductController
{
    /**
     * Создаёт экземпляр ProductReader с подключённым логгером (если нужно)
     */
    private static function getReader(): ProductReader
    {
        $pdo = Database::getConnection();
        return new ProductReader($pdo);
    }

    /**
     * Создаёт экземпляр ProductWriter с подключённым LogObserver
     */
    private static function getWriter(): ProductWriter
    {
        $pdo = Database::getConnection();
        $writer = new ProductWriter($pdo);
        $logger = new LogObserver($pdo);
        $writer->attach($logger);
        return $writer;
    }

    // === МЕТОДЫ ЧТЕНИЯ ===

    public static function list_actual(): array
    {
        return self::getReader()->getActual();
    }

    public static function list_all(): array
    {
        return self::getReader()->getAll();
    }

    public static function deficit(): array
    {
        return self::getReader()->getDeficit();
    }

    public static function search(string $query): array
    {
        return self::getReader()->search($query);
    }

    public static function searchDeficit(string $query = ''): array
    {
        return self::getReader()->searchDeficit($query);
    }

    public static function summary(): array
    {
        return self::getReader()->getSummary();
    }

    // === МЕТОДЫ ЗАПИСИ ===

    public static function create(string $article, string $name, float $price): array
    {
        self::getWriter()->create($article, $name, $price);
        return ['status' => 'ok'];
    }

    public static function delete(int $idProd): array
    {
        $success = self::getWriter()->delete($idProd);
        if (!$success) {
            throw new Exception('Товар не найден или уже удалён');
        }
        return ['status' => 'ok'];
    }

    public static function update(int $idProd, string $name, float $price): array
    {
        self::getWriter()->update($idProd, $name, $price);
        return ['status' => 'ok'];
    }
}