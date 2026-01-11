<?php
require_once __DIR__ . '/../models/Log.php';
require_once __DIR__ . '/../core/Database.php';

class LogController
{
    private \PDO $pdo;

    public function __construct(\PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function list(int $limit = 100): array
    {
        $log = new Log($this->pdo);
        return $log->getAll($limit);
    }

    /**
     * Поиск в истории операций
     */
    public function search(
        string $articleQuery = '',
        string $operationFilter = '',
        string $dateFrom = '',
        string $dateTo = ''
    ): array {
        $log = new Log($this->pdo);
        return $log->search($articleQuery, $operationFilter, $dateFrom, $dateTo);
    }
}