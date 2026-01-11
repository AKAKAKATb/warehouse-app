<?php
require_once __DIR__ . '/../models/Log.php';
require_once __DIR__ . '/../core/Database.php';

class LogController
{
    public static function list($limit = 100)
    {
        $pdo = Database::getConnection();
        $log = new Log($pdo);
        return $log->getAll($limit);
    }
    /**
     * Поиск в истории операций
     */
    public static function search($articleQuery = '', $operationFilter = '', $dateFrom = '', $dateTo = '')
    {
        $pdo = Database::getConnection();
        $log = new Log($pdo);
        return $log->search($articleQuery, $operationFilter, $dateFrom, $dateTo);
    }
}