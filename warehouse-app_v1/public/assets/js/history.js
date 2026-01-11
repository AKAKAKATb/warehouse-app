function formatDateForInput(dateStr) {
    if (!dateStr) return '';
    //'2025-01-15 14:30:00' в '2025-01-15T14:30'
    return dateStr.replace(' ', 'T').slice(0, 16);
}

let productCatalog = {};
function loadHistory(article = '', operation = 'all', dateFrom = '', dateTo = '') {
    const params = new URLSearchParams({
        article: article,
        operation: operation,
        dateFrom: dateFrom,
        dateTo: dateTo
    });
    
    fetch(`api/logs.php?${params}`)
        .then(res => res.json())
        .then(logs => {
            const tbody = document.getElementById('history-entries');
            if (!tbody) return;

            tbody.innerHTML = logs.map(log => {
                const product = productCatalog[log.product_id] || {};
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
        })
        .catch(err => {
            console.error(err);
            document.getElementById('history-entries').innerHTML =
                '<tr><td colspan="6">Ошибка загрузки истории</td></tr>';
        });
}

document.getElementById('btn-search').addEventListener('click', function() {
    const article = document.getElementById('search-article').value.trim();
    const operation = document.getElementById('search-operation').value;
    const dateFrom = document.getElementById('search-date-from').value;
    const dateTo = document.getElementById('search-date-to').value;
    
    loadHistory(article, operation, dateFrom, dateTo);
});

function loadProductCatalog() {
    return fetch('api/products.php?path=list_all', {
        method: 'GET',
        headers: { 'Content-Type': 'application/json' },
    })
        .then(res => {
            if (!res.ok) throw new Error('Не удалось загрузить справочник товаров');
            return res.json();
        })
        .then(products => {
            products.forEach(p => {
                productCatalog[p.idProd] = p;
            });
        });
}

//ini
document.addEventListener('DOMContentLoaded', function() {
    loadProductCatalog()
        .then(() => loadHistory())
        .catch(err => {
            console.error('Ошибка инициализации:', err);
            document.getElementById('history-entries').innerHTML =
                '<tr><td colspan="6">Ошибка загрузки данных</td></tr>';
        });
});

//инфо
const modal = document.getElementById('product-modal');
const btnEdit = document.getElementById('btn-edit');
const btnDelete = document.getElementById('btn-delete');
const btnReceive = document.getElementById('btn-receive');
const btnWriteoff = document.getElementById('btn-writeoff');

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

document.addEventListener('click', function(e) {
    if (e.target.classList.contains('btn-info')) {
        const row = e.target.closest('tr');
        const product = {
            article: row.dataset.article,
            name: row.dataset.name,
            quantity: row.dataset.quantity,
            price: row.dataset.price,
            idProd: row.dataset.id
        };
        openProductModal(product);
    }
});

window.addEventListener('click', function(e) {
    if (e.target === modal) {
        closeProductModal();
    }
});

document.addEventListener('click', function(e) {
    if (e.target.id === 'btn-close') {
        closeProductModal();    
    }
});