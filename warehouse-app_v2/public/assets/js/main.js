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

function openEditProductModal(product) {
    document.getElementById('edit-idProd').value = product.idProd;
    document.getElementById('edit-article').value = product.article;
    document.getElementById('edit-name').value = product.name;
    document.getElementById('edit-price').value = product.price;
    document.getElementById('edit-product-modal').style.display = 'flex';
}

function closeEditProductModal() {
    document.getElementById('edit-product-modal').style.display = 'none';
}

btnEdit.addEventListener('click', function() {
    const product = {
        idProd: document.querySelector('#product-modal [data-id]')?.dataset.id || 
                document.querySelector('.modal-body p:first-child')?.dataset.id,
        article: document.getElementById('modal-article').textContent,
        name: document.getElementById('modal-name').textContent,
        price: document.getElementById('modal-price').textContent
    };
    closeProductModal();
    openEditProductModal(product);
});

document.getElementById('btn-edit-submit').addEventListener('click', function() {
    const article = document.getElementById('modal-article').textContent;
    const rows = document.querySelectorAll('.products-table tbody tr');
    let idProd = null;
    for (const row of rows) {
        if (row.dataset.article === article) {
            idProd = row.dataset.id;
            break;
        }
    }


    if (!idProd) {
        alert('Не удалось определить ID товара');
        return;
    }
    const name = document.getElementById('edit-name').value.trim();
    const price = parseFloat(document.getElementById('edit-price').value);

    if (!name || isNaN(price) || price < 0) {
        alert('Заполните все поля корректно');
        return;
    }

    fetch('api/products.php?action=update', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ idProd, name, price })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'ok') {
            alert('Товар обновлён');
            closeEditProductModal();
            loadProducts();
        } else {
            alert('Ошибка: ' + data.error);
        }
    })
    .catch(err => alert('Ошибка сети: ' + err.message));
});

document.getElementById('btn-edit-cancel').addEventListener('click', closeEditProductModal);

window.addEventListener('click', function(e) {
    const editModal = document.getElementById('edit-product-modal');
    if (editModal && e.target === editModal) {
        closeEditProductModal();
    }
});


btnReceive.addEventListener('click', function() {
    const amount = prompt('Введите количество для приёма:');

    const article = document.getElementById('modal-article').textContent;
    const rows = document.querySelectorAll('.products-table tbody tr');
    let productId = null;
    for (const row of rows) {
        if (row.dataset.article === article) {
            productId = row.dataset.id;
            break;
        }
    }

    if (!productId) {
        alert('Не удалось определить ID товара');
        return;
    }

    fetch('api/remain.php?action=receive', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ product_id: productId, quantity: parseInt(amount) })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'ok') {
            alert(`Получено ${amount} единиц`);
            closeProductModal();
            loadProducts(); 
        } else {
            alert('Ошибка: ' + data.error);
        }
    })
    .catch(err => alert('Ошибка сети'));
});

btnWriteoff.addEventListener('click', function() {
    const amount = prompt('Введите количество для списания:');
    const article = document.getElementById('modal-article').textContent;
    const rows = document.querySelectorAll('.products-table tbody tr');
    let productId = null;
    for (const row of rows) {
        if (row.dataset.article === article) {
            productId = row.dataset.id;
            break;
        }
    }

    if (!productId) {
        alert('Не удалось определить ID товара');
        return;
    }

    fetch('api/remain.php?action=writeoff', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ product_id: productId, quantity: parseInt(amount) })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'ok') {
            alert(`Списано ${amount} единиц`);
            closeProductModal();
            loadProducts(); 
        } else {
            alert('Ошибка: ' + data.error);
        }
    })
    .catch(err => alert('Ошибка сети'));

});



//добавить
const addProductModal = document.getElementById('add-product-modal');
const btnAdd = document.querySelector('.btn-primary'); 
const btnAddSubmit = document.getElementById('btn-add-submit');
const btnAddCancel = document.getElementById('btn-add-cancel');

function openAddProductModal() {
    addProductModal.style.display = 'flex';
    document.getElementById('add-article').value = '';
    document.getElementById('add-name').value = '';
    document.getElementById('add-price').value = '0.00';
}

function closeAddProductModal() {
    addProductModal.style.display = 'none';
}

btnAdd.addEventListener('click', openAddProductModal);

btnAddCancel.addEventListener('click', closeAddProductModal);

window.addEventListener('click', function(e) {
    if (e.target === addProductModal) {
        closeAddProductModal();
    }
});

btnAddSubmit.addEventListener('click', function() {
    const article = document.getElementById('add-article').value.trim();
    const name = document.getElementById('add-name').value.trim();
    const price = parseFloat(document.getElementById('add-price').value);
    if (!article || !name) {
        alert('Заполните артикул и наименование!');
        return;
    }
    if (isNaN(price) || price <= 0) {
        alert('Укажите корректную цену!');
        return;
    }

    fetch('api/products.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ article, name, price })
    })
    .then(response => {
        if (!response.ok) throw new Error('Ошибка сети');
        return response.json();
    })
    .then(data => {
        if (data.status === 'ok') {
            alert('Товар успешно добавлен!');
            closeAddProductModal();
            loadProducts();
        } else {
            alert('Ошибка: ' + data.error);
        }
    })
    .catch(err => {
        alert('Ошибка добавления: ' + err.message);
    });
});


//удалить

btnDelete.addEventListener('click', function() {
    if (!confirm('Вы уверены, что хотите удалить товар?')) return;

    const article = document.getElementById('modal-article').textContent;
    const rows = document.querySelectorAll('.products-table tbody tr');
    let productId = null;
    for (const row of rows) {
        if (row.dataset.article === article) {
            productId = row.dataset.id;
            break;
        }
    }

    if (!productId) {
        alert('Не удалось определить ID товара');
        return;
    }

    fetch('api/products.php?action=delete', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ idProd: productId })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'ok') {
            alert('Товар удалён');
            closeProductModal();
            loadProducts(); 
        } else {
            alert('Ошибка: ' + data.error);
        }
    })
    .catch(err => {
        alert('Ошибка удаления: ' + err.message);
    });
});

function loadProducts(query = '') {
    const url = query 
        ? `api/products.php?path=search&query=${encodeURIComponent(query)}`
        : 'api/products.php?path=list_actual';

    fetch(url, {
        method: 'GET',
        headers: { 'Content-Type': 'application/json' },
    })
        .then(res => {
            if (!res.ok) throw new Error('Ошибка загрузки товаров');
            return res.json();
        })
        .then(data => {
            const tbody = document.querySelector('.products-table tbody');
            if (!tbody) return;

            tbody.innerHTML = data.map(p => `
                <tr 
                    data-id="${p.idProd}"
                    data-article="${p.article}"
                    data-name="${p.name}"
                    data-quantity="${p.quantity}"
                    data-price="${p.price}"
                >
                    <td>${p.article}</td>
                    <td>${p.name}</td>
                    <td>${p.quantity}</td>
                    <td>${p.price}</td>
                    <td><button class="btn btn-info">Инфо</button></td>
                </tr>
            `).join('');
        })
        .catch(err => {
            console.error(err);
            const tbody = document.querySelector('.products-table tbody');
            if (tbody) {
                tbody.innerHTML = '<tr><td colspan="5">Ошибка загрузки</td></tr>';
            }
        });
}

document.querySelector('.btn-search').addEventListener('click', function() {
    const query = document.getElementById('search-input').value.trim();
    loadProducts(query);
});



document.addEventListener('DOMContentLoaded', () => {
    loadProducts();
    loadSummary();
});

function loadSummary() {
    fetch('api/products.php?path=summary')
        .then(res => res.json())
        .then(data => {
            const stats = document.querySelector('.stats');
            if (stats) {
                stats.innerHTML = `
                    <span>Кол-во остатков: ${data.total_quantity}</span>
                    <span>Стоимость: ${data.total_value} ₽</span>
                    <span>Наименований: ${data.total_items}</span>
                `;
            }
        })
        .catch(err => console.error('Ошибка загрузки статистики:', err));
}