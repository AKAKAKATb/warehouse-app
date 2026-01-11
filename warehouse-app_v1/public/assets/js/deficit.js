function loadDeficit(query = '') {
    const url = query 
        ? `api/deficit.php?q=${encodeURIComponent(query)}`
        : 'api/deficit.php';

    fetch(url)
        .then(response => {
            if (!response.ok) throw new Error('Ошибка загрузки дефицита');
            return response.json();
        })
        .then(data => {
            const tbody = document.getElementById('deficit-entries');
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
            document.getElementById('deficit-entries').innerHTML =
                '<tr><td colspan="5">Ошибка загрузки дефицита</td></tr>';
        });
}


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
    } else if (e.target.id === 'btn-close') {
        closeProductModal();
    }
});

window.addEventListener('click', function(e) {
    if (modal && e.target === modal) {
        closeProductModal();
    }
});

document.querySelector('.btn-search').addEventListener('click', function() {
    const query = document.getElementById('search-input').value.trim();
    loadDeficit(query);
});

document.addEventListener('DOMContentLoaded', loadDeficit());