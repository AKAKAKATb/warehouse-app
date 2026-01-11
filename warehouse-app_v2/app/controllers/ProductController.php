<?php
$rootPath = dirname(__DIR__, 1);
require_once($rootPath . '/models/ProductReader.php');
require_once($rootPath . '/models/ProductWriter.php');
require_once($rootPath . '/core/Database.php');
require_once __DIR__ . '/../observers/LogObserver.php';
class ProductController
{
    /**
     * Получить список всех актуальных товаров
     */
    public static function list_actual()
    {
        $pdo = Database::getConnection();
        $reader = new ProductReader($pdo);
        return $reader->getActual();
    }
    /**
     * Получить список всех товаров
     */
    public static function list_all()
    {
        $pdo = Database::getConnection();
        $reader = new ProductReader($pdo);
        return $reader->getAll();
    }
    /**
     * Получить список товаров с дефицитом
     */
    public static function deficit()
    {
        $pdo = Database::getConnection();
        $reader = new ProductReader($pdo);
        return $reader->getDeficit();
    }
    /**
     * Поиск товаров
     */
    public static function search($query)
    {
        $pdo = Database::getConnection();
        $reader = new ProductReader($pdo);
        return $reader->search($query);
    }
    /**
     * Поиск в дефиците
     */
    public static function searchDeficit($query = '')
    {
        $pdo = Database::getConnection();
        $reader = new ProductReader($pdo);
        return $reader->searchDeficit($query);
    }
    /**
     * Получить сводные данные для главной страницы
     */
    public static function summary()
    {
        $pdo = Database::getConnection();
        $reader = new ProductReader($pdo);
        return $reader->getSummary();
    }
    /**
     * Добавить новый товар
     */
    public static function create($article, $name, $price)
    {
        $pdo = Database::getConnection();
        $writer = new ProductWriter($pdo);
        $logger = new LogObserver($pdo);
        $writer->attach($logger);
        $writer->create($article, $name, $price);
        return ['status' => 'ok'];
    }
    /**
     * Удалить товар
     */
    public static function delete($idProd)
    {
        $pdo = Database::getConnection();
        $writer = new ProductWriter($pdo);
        $logger = new LogObserver($pdo);
        $writer->attach($logger);
        $success = $writer->delete($idProd);
        if (!$success) {
            throw new Exception('Товар не найден или уже удалён');
        }
        return ['status' => 'ok'];
    }
    /**
     * Обновить товар
     */
    public static function update($idProd, $name, $price)
    {
        $pdo = Database::getConnection();
        $writer = new ProductWriter($pdo);
        $logger = new LogObserver($pdo);
        $writer->attach($logger);
        $writer->update($idProd, $name, $price);
        return ['status' => 'ok'];
    }
}