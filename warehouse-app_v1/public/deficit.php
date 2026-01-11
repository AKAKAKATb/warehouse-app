<?php define('PUBLIC_ACCESS', true); ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Дефицит</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="header-bar">
        <a href="index.php" class="btn btn-primary">На главную</a>
        <div class="stats">
            <span>Товары с нулевым остатком</span>
        </div>
    </div>
    <!-- Поиск -->
    <div class="search-bar">
        <input type="text" placeholder="Искать..." id="search-input">
        <button class="btn btn-search">Искать</button>
    </div>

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
        <tbody id="deficit-entries">
            <!-- Загрузка через JS -->
        </tbody>
    </table>

    <!-- Модальное окно -->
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
                    <p id="modal-article">—</p>
                    <p id="modal-name">—</p>
                    <p id="modal-quantity">—</p>
                    <p id="modal-price">—</p>
                </div>
            </div>
            <div class="modal-footer">
                <button id="btn-close" class="modal-btn">Закрыть</button>
            </div>
        </div>
    </div>

    <script src="assets/js/deficit.js"></script>
</body>
</html>