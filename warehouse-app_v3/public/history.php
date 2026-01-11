<?php define('PUBLIC_ACCESS', true);?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>История операций</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Верхняя панель -->
    <div class="header-bar">
        <a href="index.php" class="btn btn-primary">На главную</a>
        <div class="stats">
            <span>История операций</span>
        </div>
    </div>

    <!-- Поиск -->
    <div class="search-bar">
        <input type="text" placeholder="Артикул или наименование..." id="search-article">
        
        <select id="search-operation">
            <option value="all">все операции</option>
            <option value="прием">прием</option>
            <option value="списание">списание</option>
            <option value="добавление">добавление</option>
            <option value="удаление">удаление</option>
            <option value="восстановление">восстановление</option>
            <option value="обновление">обновление</option>
        </select>
        
        <input type="datetime-local" id="search-date-from" placeholder="С">
        <input type="datetime-local" id="search-date-to" placeholder="По">
        
        <button id="btn-search" class="btn btn-search">Искать</button>
    </div>

    <!-- Таблица истории -->
    <table class="products-table">
        <thead>
            <tr>
                <th>Дата/время</th>
                <th>Артикул</th>
                <th>Операция</th>
                <th>Кол-во до</th>
                <th>Кол-во после</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody id="history-entries">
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

    <script src="assets/js/history.js"></script>
</body>
</html>