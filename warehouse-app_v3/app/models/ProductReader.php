<?php
require_once __DIR__ . '/../core/Database.php';

class ProductReader
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Получить все товары (включая удалённые) — для истории операций
     */
    public function getAll(): array
    {
        $stmt = $this->pdo->query("
            SELECT idProd, article, name, price
            FROM products
        ");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($products as &$p) {
            $p['quantity'] = 0;
        }
        return $products;
    }

    /**
     * Получить только активные товары с остатками
     */
    public function getActual(): array
    {
        $stmt = $this->pdo->query("
            SELECT
                p.idProd,
                p.article,
                p.name,
                p.price,
                COALESCE(r.quantity, 0) AS quantity
            FROM products p
            LEFT JOIN remains r ON p.idProd = r.idProd
            WHERE p.is_deleted = 0
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Найти товар по ID (активный)
     */
    public function findById(int $idProd): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT 
                p.idProd,
                p.article,
                p.name,
                p.price,
                COALESCE(r.quantity, 0) AS quantity
            FROM products p
            LEFT JOIN remains r ON p.idProd = r.idProd
            WHERE p.idProd = ? AND p.is_deleted = 0
        ");
        $stmt->execute([$idProd]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Поиск активных товаров
     */
    public function search(string $query): array
    {
        if (trim($query) === '') {
            return $this->getActual(); // ← исправлено: self:: → $this->
        }

        $stmt = $this->pdo->prepare("
            SELECT
                p.idProd,
                p.article,
                p.name,
                p.price,
                COALESCE(r.quantity, 0) AS quantity
            FROM products p
            LEFT JOIN remains r ON p.idProd = r.idProd
            WHERE p.is_deleted = 0
              AND (p.article = ? OR p.name LIKE CONCAT('%', ?, '%'))
        ");
        $stmt->execute([$query, $query]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Товары с дефицитом
     */
    public function getDeficit(): array
    {
        $stmt = $this->pdo->query("
            SELECT
                p.idProd,
                p.article,
                p.name,
                p.price,
                COALESCE(r.quantity, 0) AS quantity
            FROM products p
            LEFT JOIN remains r ON p.idProd = r.idProd
            WHERE p.is_deleted = 0
              AND (r.quantity = 0 OR r.idProd IS NULL)
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Поиск в дефиците
     */
    public function searchDeficit(string $query = ''): array
    {
        $sql = "
            SELECT
                p.idProd,
                p.article,
                p.name,
                p.price,
                COALESCE(r.quantity, 0) AS quantity
            FROM products p
            LEFT JOIN remains r ON p.idProd = r.idProd
            WHERE p.is_deleted = 0
              AND (r.quantity = 0 OR r.idProd IS NULL)
        ";

        $params = [];
        if (trim($query) !== '') {
            $sql .= " AND (p.article = ? OR p.name LIKE CONCAT('%', ?, '%'))";
            $params[] = $query;
            $params[] = $query;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Сводные данные для главной страницы
     */
    public function getSummary(): array
    {
        $stmt = $this->pdo->query("
            SELECT
                COALESCE(SUM(CASE WHEN r.quantity > 0 THEN r.quantity ELSE 0 END), 0) AS total_quantity,
                COALESCE(SUM(CASE WHEN r.quantity > 0 THEN r.quantity * p.price ELSE 0 END), 0) AS total_value,
                COUNT(p.idProd) AS total_items
            FROM products p
            LEFT JOIN remains r ON p.idProd = r.idProd
            WHERE p.is_deleted = 0
        ");
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }
}