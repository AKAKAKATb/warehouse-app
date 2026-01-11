<?php
require_once __DIR__ . '/../core/Database.php';

class Log
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll(int $limit = 100): array
    {
        $stmt = $this->pdo->prepare("
            SELECT 
                l.datetime,
                p.article,
                l.operation,
                l.quantity_b,
                l.quantity_a,
                l.product_id
            FROM logs l
            LEFT JOIN products p ON l.product_id = p.idProd
            ORDER BY l.datetime DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Поиск в истории операций с фильтрацией
     */
    public function search(
        string $articleQuery = '',
        string $operationFilter = '',
        string $dateFrom = '',
        string $dateTo = ''
    ): array {
        $sql = "
            SELECT 
                l.datetime,
                p.article,
                p.name,
                l.operation,
                l.quantity_b,
                l.quantity_a,
                l.product_id
            FROM logs l
            LEFT JOIN products p ON l.product_id = p.idProd
            WHERE 1=1
        ";

        $params = [];

        if ($articleQuery !== '') {
            $sql .= " AND (p.article = ? OR p.name LIKE CONCAT('%', ?, '%'))";
            $params[] = $articleQuery;
            $params[] = $articleQuery;
        }

        if ($operationFilter !== '' && $operationFilter !== 'all') {
            $sql .= " AND l.operation = ?";
            $params[] = $operationFilter;
        }

        if ($dateFrom !== '') {
            $sql .= " AND l.datetime >= ?";
            $params[] = $dateFrom;
        }

        if ($dateTo !== '') {
            $sql .= " AND l.datetime <= ?";
            $params[] = $dateTo;
        }

        $sql .= " ORDER BY l.datetime DESC LIMIT 200";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}