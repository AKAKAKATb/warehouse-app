// === ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ ===

/**
 * Найти ID товара по артикулу в таблице
 */
function findProductIdByArticle(article) {
    const row = Array.from(document.querySelectorAll('.products-table tbody tr'))
        .find(row => row.dataset.article === article);
    return row ? row.dataset.id : null;
}

/**
 * Унифицированный fetch-запрос с обработкой ошибок
 */
async function apiRequest(url, options = {}) {
    try {
        const response = await fetch(url, {
            headers: { 'Content-Type': 'application/json' },
            ...options
        });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return await response.json();
    } catch (err) {
        console.error('API error:', err);
        throw err;
    }
}

/**
 * Показать уведомление
 */
function showAlert(message, isError = false) {
    alert(isError ? `Ошибка: ${message}` : message);
}

// === МОДАЛЬНЫЕ ОКНА ===

const modals = {
    info: document.getElementById('product-modal'),
    edit: document.getElementById('edit-product-modal'),
    add: document.getElementById('add-product-modal')
};

function openModal(name) {
    modals[name].style.display = 'flex';
}

function closeModal(name) {
    modals[name].style.display = 'none';
}

// Закрытие по клику вне окна
Object.values(modals).forEach(modal => {
    modal?.addEventListener('click', (e) => {
        if (e.target === modal) closeModal(Object.keys(modals).find(k => modals[k] === modal));
    });
});

// === РАБОТА С ТОВАРОМ ===

let currentProduct = null; // хранит данные открытого товара

function openProductModal(product) {
    currentProduct = product;
    document.getElementById('modal-article').textContent = product.article || '—';
    document.getElementById('modal-name').textContent = product.name || '—';
    document.getElementById('modal-quantity').textContent = product.quantity || '—';
    document.getElementById('modal-price').textContent = product.price || '—';
    openModal('info');
}

// === ОПЕРАЦИИ ИЗ МОДАЛЬНОГО ОКНА ===

document.getElementById('btn-edit')?.addEventListener('click', () => {
    if (!currentProduct) return;
    document.getElementById('edit-idProd').value = currentProduct.idProd;
    document.getElementById('edit-article').value = currentProduct.article;
    document.getElementById('edit-name').value = currentProduct.name;
    document.getElementById('edit-price').value = currentProduct.price;
    closeModal('info');
    openModal('edit');
});

document.getElementById('btn-delete')?.addEventListener('click', async () => {
    if (!confirm('Вы уверены, что хотите удалить товар?') || !currentProduct) return;

    try {
        const data = await apiRequest('api/products.php?action=delete', {
            method: 'POST',
            body: JSON.stringify({ idProd: currentProduct.idProd })
        });

        if (data.status === 'ok') {
            showAlert('Товар удалён');
            closeModal('info');
            loadProducts();
        } else {
            showAlert(data.error, true);
        }
    } catch (err) {
        showAlert('Ошибка удаления', true);
    }
});

['receive', 'writeoff'].forEach(action => {
    document.getElementById(`btn-${action}`)?.addEventListener('click', async () => {
        if (!currentProduct) return;

        const amount = prompt(`Введите количество для ${action === 'receive' ? 'приёма' : 'списания'}:`);
        const quantity = parseInt(amount);
        if (!amount || isNaN(quantity) || quantity <= 0) return;

        try {
            const data = await apiRequest(`api/remain.php?action=${action}`, {
                method: 'POST',
                body: JSON.stringify({ product_id: currentProduct.idProd, quantity })
            });

            if (data.status === 'ok') {
                showAlert(`${action === 'receive' ? 'Получено' : 'Списано'} ${quantity} единиц`);
                closeModal('info');
                loadProducts();
            } else {
                showAlert(data.error, true);
            }
        } catch (err) {
            showAlert('Ошибка операции', true);
        }
    });
});

// === ДОБАВЛЕНИЕ ТОВАРА ===

document.querySelector('.btn-primary')?.addEventListener('click', () => openModal('add'));

document.getElementById('btn-add-submit')?.addEventListener('click', async () => {
    const article = document.getElementById('add-article').value.trim();
    const name = document.getElementById('add-name').value.trim();
    const price = parseFloat(document.getElementById('add-price').value);

    if (!article || !name) return showAlert('Заполните артикул и наименование!', true);
    if (isNaN(price) || price <= 0) return showAlert('Укажите корректную цену!', true);

    try {
        const data = await apiRequest('api/products.php', {
            method: 'POST',
            body: JSON.stringify({ article, name, price })
        });

        if (data.status === 'ok') {
            showAlert('Товар успешно добавлен!');
            closeModal('add');
            loadProducts();
        } else {
            showAlert(data.error, true);
        }
    } catch (err) {
        showAlert('Ошибка добавления', true);
    }
});

document.getElementById('btn-add-cancel')?.addEventListener('click', () => closeModal('add'));

// === РЕДАКТИРОВАНИЕ ТОВАРА ===

document.getElementById('btn-edit-submit')?.addEventListener('click', async () => {
    if (!currentProduct) return;

    const name = document.getElementById('edit-name').value.trim();
    const price = parseFloat(document.getElementById('edit-price').value);

    if (!name || isNaN(price) || price < 0) return showAlert('Заполните все поля корректно', true);

    try {
        const data = await apiRequest('api/products.php?action=update', {
            method: 'POST',
            body: JSON.stringify({ idProd: currentProduct.idProd, name, price })
        });

        if (data.status === 'ok') {
            showAlert('Товар обновлён');
            closeModal('edit');         
            loadProducts();
            loadSummary();
        } else {
            showAlert(data.error, true);
        }
    } catch (err) {
        showAlert('Ошибка сети', true);
    }
});

document.getElementById('btn-edit-cancel')?.addEventListener('click', () => closeModal('edit'));

// === ЗАГРУЗКА ДАННЫХ ===

async function loadProducts(query = '') {
    const url = query
        ? `api/products.php?path=search&query=${encodeURIComponent(query)}`
        : 'api/products.php?path=list_actual';

    try {
        const data = await apiRequest(url);
        const tbody = document.querySelector('.products-table tbody');
        if (!tbody) return;

        tbody.innerHTML = data.map(p => `
            <tr data-id="${p.idProd}" data-article="${p.article}" 
                data-name="${p.name}" data-quantity="${p.quantity}" data-price="${p.price}">
                <td>${p.article}</td>
                <td>${p.name}</td>
                <td>${p.quantity}</td>
                <td>${p.price}</td>
                <td><button class="btn btn-info">Инфо</button></td>
            </tr>
        `).join('');
    } catch (err) {
        document.querySelector('.products-table tbody').innerHTML =
            '<tr><td colspan="5">Ошибка загрузки</td></tr>';
    }
}

async function loadSummary() {
    try {
        const data = await apiRequest('api/products.php?path=summary');
        const stats = document.querySelector('.stats');
        if (stats) {
            stats.innerHTML = `
                <span>Кол-во остатков: ${data.total_quantity}</span>
                <span>Стоимость: ${data.total_value} ₽</span>
                <span>Наименований: ${data.total_items}</span>
            `;
        }
    } catch (err) {
        console.error('Ошибка загрузки статистики:', err);
    }
}

// === ОБРАБОТЧИКИ СОБЫТИЙ ===

document.addEventListener('click', (e) => {
    if (e.target.classList.contains('btn-info')) {
        const row = e.target.closest('tr');
        openProductModal({
            idProd: row.dataset.id,
            article: row.dataset.article,
            name: row.dataset.name,
            quantity: row.dataset.quantity,
            price: row.dataset.price
        });
    }
});

document.querySelector('.btn-search')?.addEventListener('click', () => {
    const query = document.getElementById('search-input')?.value.trim() || '';
    loadProducts(query);
});

document.addEventListener('DOMContentLoaded', () => {
    loadProducts();
    loadSummary();
});