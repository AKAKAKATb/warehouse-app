// === ГЛОБАЛЬНОЕ СОСТОЯНИЕ ===
let productCatalog = new Map(); // Используем Map для надёжности

// === ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ ===

/**
 * Унифицированный fetch с обработкой ошибок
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
 * Загрузить справочник товаров один раз
 */
async function loadProductCatalog() {
    if (productCatalog.size > 0) return; // кэш
    try {
        const products = await apiRequest('api/products.php?path=list_all');
        productCatalog = new Map(products.map(p => [p.idProd, p]));
    } catch (err) {
        console.warn('Не удалось загрузить справочник товаров:', err);
        productCatalog = new Map();
    }
}

/**
 * Отформатировать дату из БД под input datetime-local
 */
function formatDateForInput(dateStr) {
    if (!dateStr) return '';
    return dateStr.replace(' ', 'T').slice(0, 16);
}

// === РЕНДЕРИНГ ИСТОРИИ ===

async function renderHistory(logs) {
    const tbody = document.getElementById('history-entries');
    if (!tbody) return;

    // Гарантируем, что справочник загружен
    await loadProductCatalog();

    tbody.innerHTML = logs.map(log => {
        const product = productCatalog.get(log.product_id) || {};
        return `
            <tr
                data-id="${log.product_id || ''}"
                data-article="${log.article || '—'}"
                data-name="${product.name || log.article || '—'}"
                data-quantity="${log.quantity_a !== null ? log.quantity_a : '—'}"
                data-price="${product.price || '—'}"
            >
                <td>${log.datetime}</td>
                <td>${log.article || '—'}</td>
                <td>${log.operation}</td>
                <td>${log.quantity_b !== null ? log.quantity_b : '—'}</td>
                <td>${log.quantity_a !== null ? log.quantity_a : '—'}</td>
                <td>
                    ${log.product_id ? '<button class="btn btn-info">Инфо</button>' : '—'}
                </td>
            </tr>
        `;
    }).join('');
}

// === ЗАГРУЗКА ДАННЫХ ===

async function loadHistory(article = '', operation = 'all', dateFrom = '', dateTo = '') {
    const params = new URLSearchParams({ article, operation, dateFrom, dateTo });
    try {
        const logs = await apiRequest(`api/logs.php?${params}`);
        await renderHistory(logs);
    } catch (err) {
        document.getElementById('history-entries').innerHTML =
            '<tr><td colspan="6">Ошибка загрузки истории</td></tr>';
    }
}

// === ОБРАБОТЧИКИ СОБЫТИЙ ===

document.getElementById('btn-search')?.addEventListener('click', () => {
    const article = document.getElementById('search-article')?.value.trim() || '';
    const operation = document.getElementById('search-operation')?.value || 'all';
    const dateFrom = document.getElementById('search-date-from')?.value || '';
    const dateTo = document.getElementById('search-date-to')?.value || '';
    loadHistory(article, operation, dateFrom, dateTo);
});

// === МОДАЛЬНОЕ ОКНО "ИНФО" ===

const modal = document.getElementById('product-modal');

function openProductModal(product) {
    document.getElementById('modal-article').textContent = product.article || '—';
    document.getElementById('modal-name').textContent = product.name || '—';
    document.getElementById('modal-quantity').textContent = product.quantity || '—';
    document.getElementById('modal-price').textContent = product.price || '—';
    modal.style.display = 'flex';
}

function closeProductModal() {
    modal.style.display = 'none';
}

document.addEventListener('click', (e) => {
    if (e.target.classList.contains('btn-info')) {
        const row = e.target.closest('tr');
        openProductModal({
            article: row.dataset.article,
            name: row.dataset.name,
            quantity: row.dataset.quantity,
            price: row.dataset.price,
            idProd: row.dataset.id
        });
    }
    if (e.target.id === 'btn-close') {
        closeProductModal();
    }
});

modal?.addEventListener('click', (e) => {
    if (e.target === modal) closeProductModal();
});

// === ИНИЦИАЛИЗАЦИЯ ===

document.addEventListener('DOMContentLoaded', () => {
    loadHistory(); // стартовая загрузка без фильтров
});