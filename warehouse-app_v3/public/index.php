<?php define('PUBLIC_ACCESS', true);?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Складской учёт</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Верхняя панель -->
    <div class="header-bar">
        <button class="btn btn-primary">Добавить</button>
        <div class="stats">
            <span>Кол-во остатков: <strong>-</strong></span>
            <span>Стоимость остатков: <strong>-</strong></span>
            <span>Кол-во наименований: <strong>-</strong></span>
        </div>
        <div class="actions">
            <a href="deficit.php" class="btn btn-secondary">Дефицит</a>
            <a href="history.php" class="btn btn-secondary">История операций</a>
        </div>
    </div>

    <!-- Поиск -->
    <div class="search-bar">
        <input type="text" placeholder="Искать..." id="search-input">
        <button class="btn btn-search">Искать</button>
    </div>

    <!-- Таблица товаров -->
    <table class="products-table">
        <thead>
            <tr>
                <th>Артикул</th>
                <th>Наименование</th>
                <th>Кол-во</th>
                <th>Цена</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
        </tbody>
    </table>

    <!-- Модальное окно "Информация о товаре"-->
    <div id="product-modal" class="modal">
        <div class="modal-content">

            <div class="modal-header">
                <div>Артикул</div>
                <div>Наименование</div>
                <div>Кол-во</div>
                <div>Цена</div>
            </div>

            <div class="modal-body">
                <div class="product-info-grid">
                    <span id="modal-article">—</span>
                    <span id="modal-name">—</span>
                    <span id="modal-quantity">—</span>
                    <span id="modal-price">—</span>
                </div>
            </div>

            <div class="modal-footer">
                <button id="btn-edit" class="modal-btn">Изменить</button>
                <button id="btn-delete" class="modal-btn">Удалить</button>
                <button id="btn-receive" class="modal-btn">Принять</button>
                <button id="btn-writeoff" class="modal-btn">Списать</button>
            </div>
        </div>
    </div>

    <!-- Модальное окно "Добавить товар" -->
    <div id="add-product-modal" class="modal">
        <div class="modal-content">
            <h3>Добавить новый товар</h3>

            <div class="form-group">
                <label for="add-article">Артикул:</label>
                <input type="text" id="add-article" placeholder="Например: ART001" required>
            </div>

            <div class="form-group">
                <label for="add-name">Наименование:</label>
                <input type="text" id="add-name" placeholder="Название товара" required>
            </div>

            <div class="form-group">
                <label for="add-price">Цена:</label>
                <input type="number" id="add-price" min="0" step="0.01" value="0.00" required>
            </div>

            <div class="modal-footer">
                <button id="btn-add-submit" class="modal-btn">Добавить</button>
                <button id="btn-add-cancel" class="modal-btn">Отмена</button>
            </div>
        </div>
    </div>

    <!-- Модальное окно "Редактировать товар" -->
    <div id="edit-product-modal" class="modal">
        <div class="modal-content">
            <h3>Редактировать товар</h3>
            <input type="hidden" id="edit-idProd">
            <div class="form-group">
                <label>Артикул:</label>
                <input type="text" id="edit-article" readonly>
            </div>
            <div class="form-group">
                <label>Наименование:</label>
                <input type="text" id="edit-name" required>
            </div>
            <div class="form-group">
                <label>Цена:</label>
                <input type="number" id="edit-price" min="0" step="0.01" required>
            </div>
            <div class="modal-footer">
                <button id="btn-edit-submit" class="modal-btn">Сохранить</button>
                <button id="btn-edit-cancel" class="modal-btn">Отмена</button>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>