<?php
require_once __DIR__ . '/../core/Database.php';

class Log
{
    private PDO $pdo;
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }
    public function getAll($limit = 100)
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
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
    public function search($articleQuery = '', $operationFilter = '', $dateFrom = '', $dateTo = '')
    {
        $pdo = Database::getConnection();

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

        if (!empty($articleQuery)) {
            $sql .= " AND (p.article = ? OR p.name LIKE CONCAT('%', ?, '%'))";
            $params[] = $articleQuery;
            $params[] = $articleQuery;
        }

        if ($operationFilter !== '' && $operationFilter !== 'all') {
            $sql .= " AND l.operation = ?";
            $params[] = $operationFilter;
        }

        if (!empty($dateFrom)) {
            $sql .= " AND l.datetime >= ?";
            $params[] = $dateFrom;
        }

        if (!empty($dateTo)) {
            $sql .= " AND l.datetime <= ?";
            $params[] = $dateTo;
        }

        $sql .= " ORDER BY l.datetime DESC LIMIT 200";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}