<?php
$rootPath = dirname(__DIR__, 1);
require_once($rootPath . '/models/Product.php');

class ProductController
{
    /**
     * Получить список всех товаров
     */
    public static function list_actual()
    {
        return Product::getActual();
    }

    public static function list_all()
    {
        return Product::getAll();
    }
    /**
     * Добавить новый товар
     */
    public static function create($article, $name, $price)
    {
        Product::create($article, $name, $price);
        return ['status' => 'ok'];
    }
    /**
     * Удалить товар
     */
    public static function delete($idProd)
    {
        $success = Product::delete($idProd);
        if (!$success) {
            throw new Exception('Товар не найден или уже удалён');
        }
        return ['status' => 'ok'];
    }
    /**
     * Получить список товаров с дефицитом
     */
    public static function deficit()
    {
        return Product::getDeficit();
    }
    /**
     * Получить сводные данные для главной страницы
     */
    public static function summary()
    {
        return Product::getSummary();
    }
    /**
     * Обновить товар
     */
    public static function update($idProd, $name, $price)
    {
        Product::update($idProd, $name, $price);
        return ['status' => 'ok'];
    }
    /**
     * Поиск товаров
     */
    public static function search($query)
    {
        return Product::search($query);
    }
    /**
     * Поиск в дефиците
     */
    public static function searchDeficit($query = '')
    {
        return Product::searchDeficit($query);
    }
}