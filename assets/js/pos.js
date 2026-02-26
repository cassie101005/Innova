/**
 * InnovaPOS - POS (Punto de Venta)
 * Lógica del carrito de compras y procesamiento de ventas
 */

var cart = [];

// ============================================
// Search Filter
// ============================================
(function initPOSSearch() {
    var searchInput = document.getElementById('pos-buscar');
    if (!searchInput) return;

    searchInput.addEventListener('input', function () {
        var term = this.value.toLowerCase().trim();
        var cards = document.querySelectorAll('.pos-product-card');

        cards.forEach(function (card) {
            var nombre = (card.getAttribute('data-nombre') || '').toLowerCase();
            var codigo = (card.getAttribute('data-codigo') || '').toLowerCase();
            var visible = nombre.indexOf(term) !== -1 || codigo.indexOf(term) !== -1;
            card.style.display = visible ? '' : 'none';
        });
    });
})();

// ============================================
// Add to Cart
// ============================================
function agregarAlCarrito(el) {
    var id = parseInt(el.getAttribute('data-id'));
    var nombre = el.getAttribute('data-nombre');
    var precio = parseFloat(el.getAttribute('data-precio'));
    var stock = parseInt(el.getAttribute('data-stock'));

    // Check if already in cart
    var existente = cart.find(function (item) { return item.id === id; });

    if (existente) {
        if (existente.cantidad >= stock) {
            showToast('Stock insuficiente para "' + nombre + '"', 'warning');
            return;
        }
        existente.cantidad++;
    } else {
        if (stock <= 0) {
            showToast('"' + nombre + '" no tiene stock disponible', 'warning');
            return;
        }
        cart.push({
            id: id,
            nombre: nombre,
            precio: precio,
            stock: stock,
            cantidad: 1
        });
    }

    renderCart();
    showToast(nombre + ' agregado al carrito', 'success');
}

// ============================================
// Render Cart
// ============================================
function renderCart() {
    var container = document.getElementById('cart-items');
    var emptyEl = document.getElementById('cart-empty');
    var summaryEl = document.getElementById('cart-summary');
    var actionsEl = document.getElementById('cart-actions');
    var countEl = document.getElementById('cart-count');

    if (cart.length === 0) {
        container.innerHTML = '<div class="pos-cart__empty" id="cart-empty"><div class="pos-cart__empty-icon">🛒</div><p>El carrito está vacío</p></div>';
        if (summaryEl) summaryEl.style.display = 'none';
        if (actionsEl) actionsEl.style.display = 'none';
        if (countEl) countEl.textContent = '0';
        return;
    }

    var html = '';
    var subtotal = 0;

    cart.forEach(function (item, index) {
        var itemTotal = item.precio * item.cantidad;
        subtotal += itemTotal;

        html += '<div class="pos-cart__item">' +
            '<div class="pos-cart__item-info">' +
            '<div class="pos-cart__item-name">' + item.nombre + '</div>' +
            '<div class="pos-cart__item-price">' + formatCurrency(item.precio) + ' c/u</div>' +
            '</div>' +
            '<div class="pos-cart__item-qty">' +
            '<button type="button" onclick="cambiarCantidad(' + index + ', -1)" aria-label="Disminuir cantidad de ' + item.nombre + '">−</button>' +
            '<span>' + item.cantidad + '</span>' +
            '<button type="button" onclick="cambiarCantidad(' + index + ', 1)" aria-label="Aumentar cantidad de ' + item.nombre + '">+</button>' +
            '</div>' +
            '<span class="pos-cart__item-total">' + formatCurrency(itemTotal) + '</span>' +
            '<button type="button" class="pos-cart__item-remove" onclick="removerItem(' + index + ')" aria-label="Eliminar ' + item.nombre + ' del carrito">✕</button>' +
            '</div>';
    });

    container.innerHTML = html;

    // Update totals
    var total = subtotal; // Could add tax here
    document.getElementById('cart-subtotal').textContent = formatCurrency(subtotal);
    document.getElementById('cart-total').textContent = formatCurrency(total);
    if (countEl) countEl.textContent = cart.length.toString();
    if (summaryEl) summaryEl.style.display = 'block';
    if (actionsEl) actionsEl.style.display = 'block';
}

// ============================================
// Cart Actions
// ============================================
function cambiarCantidad(index, delta) {
    var item = cart[index];
    if (!item) return;

    var newQty = item.cantidad + delta;
    if (newQty <= 0) {
        cart.splice(index, 1);
    } else if (newQty > item.stock) {
        showToast('Stock máximo alcanzado para "' + item.nombre + '"', 'warning');
        return;
    } else {
        item.cantidad = newQty;
    }
    renderCart();
}

function removerItem(index) {
    cart.splice(index, 1);
    renderCart();
}

// ============================================
// Process Sale
// ============================================
function procesarCobro() {
    if (cart.length === 0) {
        showToast('El carrito está vacío', 'warning');
        return;
    }

    var btn = document.getElementById('btn-cobrar');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Procesando…';

    var subtotal = 0;
    var productos = cart.map(function (item) {
        var itemSub = item.precio * item.cantidad;
        subtotal += itemSub;
        return {
            producto_id: item.id,
            cantidad: item.cantidad,
            precio_unitario: item.precio
        };
    });

    var payload = {
        cliente_id: document.getElementById('pos-cliente').value || 0,
        metodo_pago: document.getElementById('pos-metodo-pago').value,
        subtotal: subtotal,
        total: subtotal,
        productos: productos
    };

    fetchAPI('api/ventas.php', {
        method: 'POST',
        body: JSON.stringify(payload)
    })
        .then(function (result) {
            if (result.success) {
                showToast('¡Venta registrada! Folio: ' + result.folio, 'success');
                cart = [];
                renderCart();
                // Actualizar stock visual
                productos.forEach(function (p) {
                    var cards = document.querySelectorAll('.pos-product-card[data-id="' + p.producto_id + '"]');
                    cards.forEach(function (card) {
                        var currentStock = parseInt(card.getAttribute('data-stock')) - p.cantidad;
                        card.setAttribute('data-stock', currentStock);
                        var stockEl = card.querySelector('.pos-product-card__stock');
                        if (stockEl) stockEl.textContent = 'Stock: ' + currentStock;
                    });
                });
            } else {
                showToast(result.message || 'Error al procesar la venta', 'error');
            }
        })
        .catch(function () {
            showToast('Error de conexión al registrar la venta', 'error');
        })
        .finally(function () {
            btn.disabled = false;
            btn.innerHTML = '💰 Cobrar';
        });
}
