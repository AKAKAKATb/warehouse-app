<?php
require_once __DIR__ . '/../models/Log.php';

class LogController
{
    public static function list($limit = 100)
    {
        return Log::getAll($limit);
    }
    /**
     * Поиск в истории операций
     */
    public static function search($articleQuery = '', $operationFilter = '', $dateFrom = '', $dateTo = '')
    {
        return Log::search($articleQuery, $operationFilter, $dateFrom, $dateTo);
    }
}