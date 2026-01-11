<?php
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../observers/Observer.php';

class ProductWriter
{
    private PDO $pdo;
    private array $observers = [];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function attach(Observer $observer): void
    {
        $this->observers[] = $observer;
    }

    private function notify(string $event, array $data): void
    {
        foreach ($this->observers as $observer) {
            try {
                $observer->update($event, $data);
            } catch (Exception $e) {
                error_log("Observer error in ProductWriter: " . $e->getMessage());
                // Игнорируем ошибку — не прерываем основную логику
            }
        }
    }

    /**
     * Проверить уникальность артикула среди активных товаров
     */
    public function articleExists(string $article): bool
    {
        $stmt = $this->pdo->prepare("SELECT 1 FROM products WHERE article = ? AND is_deleted = 0");
        $stmt->execute([$article]);
        return $stmt->fetch() !== false;
    }

    /**
     * Добавить новый товар или восстановить удалённый
     */
    public function create(string $article, string $name, float $price): int
    {
        $article = trim($article);
        $name = trim($name);

        if ($article === '') {
            throw new InvalidArgumentException('Артикул не может быть пустым');
        }
        if ($name === '' || strlen($name) < 2) {
            throw new InvalidArgumentException('Наименование должно содержать минимум 2 символа');
        }
        if ($price < 0) {
            throw new InvalidArgumentException('Цена должна быть неотрицательным числом');
        }

        // Проверяем существование по артикулу (включая удалённые)
        $stmt = $this->pdo->prepare("SELECT idProd, is_deleted FROM products WHERE article = ?");
        $stmt->execute([$article]);
        $existing = $stmt->fetch();

        if ($existing) {
            if ((bool)$existing['is_deleted']) {
                // Восстановление удалённого товара
                $stmt = $this->pdo->prepare("
                    UPDATE products
                    SET name = ?, price = ?, is_deleted = 0
                    WHERE idProd = ?
                ");
                $stmt->execute([$name, $price, $existing['idProd']]);

                $stmt = $this->pdo->prepare("
                    INSERT INTO remains (idProd, quantity)
                    VALUES (?, 0)
                    ON DUPLICATE KEY UPDATE quantity = quantity
                ");
                $stmt->execute([$existing['idProd']]);

                $this->notify('product.restored', ['id' => $existing['idProd']]);
                return (int)$existing['idProd'];
            } else {
                // Товар уже существует и активен
                throw new InvalidArgumentException('Товар с таким артикулом уже существует');
            }
        } else {
            // Новый товар
            $stmt = $this->pdo->prepare("
                INSERT INTO products (article, name, price, is_deleted)
                VALUES (?, ?, ?, 0)
            ");
            $stmt->execute([$article, $name, $price]);
            $newId = (int)$this->pdo->lastInsertId();

            $stmt = $this->pdo->prepare("
                INSERT INTO remains (idProd, quantity)
                VALUES (?, 0)
            ");
            $stmt->execute([$newId]);

            $this->notify('product.created', [
                'id' => $newId,
                'quantity_after' => 0  // ← добавить явно
            ]);
            return $newId;
        }
    }

    /**
     * Обновить товар
     */
    public function update(int $idProd, string $name, float $price): void
    {
        $name = trim($name);

        if ($name === '' || strlen($name) < 2) {
            throw new InvalidArgumentException('Наименование должно содержать минимум 2 символа');
        }
        if ($price < 0) {
            throw new InvalidArgumentException('Цена должна быть неотрицательным числом');
        }

        $stmt = $this->pdo->prepare("SELECT 1 FROM products WHERE idProd = ? AND is_deleted = 0");
        $stmt->execute([$idProd]);
        if (!$stmt->fetch()) {
            throw new InvalidArgumentException('Товар не найден');
        }

        $stmt = $this->pdo->prepare("
            UPDATE products
            SET name = ?, price = ?
            WHERE idProd = ?
        ");
        $stmt->execute([$name, $price, $idProd]);

        $this->notify('product.updated', ['id' => $idProd]);
    }

    /**
     * Удалить товар (мягкое удаление)
     */
    public function delete(int $idProd): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE products
            SET is_deleted = 1
            WHERE idProd = ? AND is_deleted = 0
        ");
        $stmt->execute([$idProd]);

        $stmt = $this->pdo->prepare("SELECT quantity FROM remains WHERE idProd = ?");
        $stmt->execute([$idProd]);
        $quantity = $stmt->fetchColumn();

        $this->notify('product.deleted', [
            'id' => $idProd,
            'quantity_before' => $quantity
        ]);

        return $stmt->rowCount() > 0;
    }
}