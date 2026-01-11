<?php
$rootPath = dirname(__DIR__, 1);
require_once($rootPath . '/core/Database.php');
class Product
{
    public static function getActual()
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("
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


    public static function getAll()
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("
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
     * Проверить уникальность артикула
     */
    public static function articleExists($article)
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT 1 FROM products WHERE article = ? AND is_deleted = 0");
        $stmt->execute([$article]);
        return $stmt->fetch() !== false;
    }

    /**
     * Добавить новый товар или восстановить удалённый с обновлением данных
     */
    public static function create($article, $name, $price)
    {
        if (empty(trim($article))) {
            throw new InvalidArgumentException('Артикул не может быть пустым');
        }
        if (empty(trim($name)) || strlen(trim($name)) < 2) {
            throw new InvalidArgumentException('Наименование должно содержать минимум 2 символа');
        }
        if (!is_numeric($price) || $price < 0) {
            throw new InvalidArgumentException('Цена должна быть неотрицательным числом');
        }

        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("SELECT idProd, is_deleted FROM products WHERE article = ?");
        $stmt->execute([$article]);
        $existing = $stmt->fetch();

        if ($existing) {
            $stmt = $pdo->prepare("
                UPDATE products 
                SET name = ?, price = ?, is_deleted = 0 
                WHERE idProd = ?
            ");
            $stmt->execute([$name, $price, $existing['idProd']]);

            $stmt = $pdo->prepare("
                INSERT INTO remains (idProd, quantity)
                VALUES (?, 0)
                ON DUPLICATE KEY UPDATE quantity = quantity
            ");
            $stmt->execute([$existing['idProd']]);

            try {
                $stmt = $pdo->prepare("
                    INSERT INTO logs (datetime, product_id, operation, quantity_b, quantity_a)
                    VALUES (NOW(), ?, 'восстановление', NULL, 0)
                ");
                $stmt->execute([$existing['idProd']]);
            } catch (Exception $e) {
                // Игнорируем ошибку логирования (требование: без отката)
                error_log("Не удалось записать лог добавления товара ID=", $existing['idProd'], ": " . $e->getMessage());
            }

            return $existing['idProd'];
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO products (article, name, price, is_deleted)
                VALUES (?, ?, ?, 0)
            ");
            $stmt->execute([$article, $name, $price]);

            $newId = $pdo->lastInsertId();

            $stmt = $pdo->prepare("
                INSERT INTO remains (idProd, quantity)
                VALUES (?, 0)
            ");
            $stmt->execute([$newId]);

            try {
                $stmt = $pdo->prepare("
                    INSERT INTO logs (datetime, product_id, operation, quantity_b, quantity_a)
                    VALUES (NOW(), ?, 'добавление', NULL, 0)
                ");
                $stmt->execute([$newId]);
            } catch (Exception $e) {
                // Игнорируем ошибку логирования (требование: без отката)
                error_log("Не удалось записать лог добавления товара ID=$newId: " . $e->getMessage());
            }

            return $newId;
        }
    }

    /**
     * Удалить товар (установить is_deleted = 1)
     */
    public static function delete($idProd)
    {
        if (!$idProd || !is_numeric($idProd)) {
            throw new InvalidArgumentException('Некорректный ID товара');
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            UPDATE products 
            SET is_deleted = 1 
            WHERE idProd = ? AND is_deleted = 0
        ");
        $stmt->execute([$idProd]);

        $stmt = $pdo->prepare("
            SELECT quantity FROM remains
            WHERE idProd = ?
        ");
        $stmt->execute([$idProd]);
        $quantity = $stmt->fetchColumn();

        try {
            $stmt = $pdo->prepare("
                INSERT INTO logs (datetime, product_id, operation, quantity_b, quantity_a)
                VALUES (NOW(), ?, 'удаление', ?, NULL)
            ");
            $stmt->execute([$idProd, $quantity]);
        } catch (Exception $e) {
            // Игнорируем ошибку логирования (требование: без отката)
            error_log("Не удалось записать лог добавления товара ID=$idProd: " . $e->getMessage());
        }

        return $stmt->rowCount() > 0;
    }

    /**
     * Получить активные товары с нулевым остатком (дефицит)
     */
    public static function getDeficit()
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("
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
     * Получить сводные данные для главной страницы
     */
    public static function getSummary()
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->query("
            SELECT
                COALESCE(SUM(CASE WHEN r.quantity > 0 THEN r.quantity ELSE 0 END), 0) AS total_quantity,
                COALESCE(SUM(CASE WHEN r.quantity > 0 THEN r.quantity * p.price ELSE 0 END), 0) AS total_value,
                COUNT(p.idProd) AS total_items
            FROM products p
            LEFT JOIN remains r ON p.idProd = r.idProd
            WHERE p.is_deleted = 0
        ");

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    /**
     * Обновить товар (name, price)
     */
    public static function update($idProd, $name, $price)
    {
        if (empty(trim($name)) || strlen(trim($name)) < 2) {
            throw new InvalidArgumentException('Наименование должно содержать минимум 2 символа');
        }
        if (!is_numeric($price) || $price < 0) {
            throw new InvalidArgumentException('Цена должна быть неотрицательным числом');
        }

        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("SELECT 1 FROM products WHERE idProd = ? AND is_deleted = 0");
        $stmt->execute([$idProd]);
        if (!$stmt->fetch()) {
            throw new InvalidArgumentException('Товар не найден');
        }

        $stmt = $pdo->prepare("
            UPDATE products 
            SET name = ?, price = ? 
            WHERE idProd = ?
        ");
        $stmt->execute([$name, $price, $idProd]);
    }
    /**
     * Поиск товаров по запросу
     */
    public static function search($query)
    {
        if (empty(trim($query))) {
            return self::getAll();
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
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
     * Поиск товаров с дефицитом (остаток = 0) по запросу
     */
    public static function searchDeficit($query = '')
    {
        $pdo = Database::getConnection();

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

        if (!empty(trim($query))) {
            $sql .= " AND (p.article = ? OR p.name LIKE CONCAT('%', ?, '%'))";
            $params[] = $query;
            $params[] = $query;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}