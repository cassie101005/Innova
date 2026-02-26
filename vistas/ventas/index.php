<?php
/**
 * InnovaPOS - Punto de Venta
 */
require_once __DIR__ . '/../../modelos/ProductoModelo.php';
require_once __DIR__ . '/../../modelos/ClienteModelo.php';
$productos = getProductos();
$clientes = getClientes();
?>

<div class="container">
    <div class="pos-layout">
        <!-- Products Panel -->
        <div>
            <div class="pos-search mb-4">
                <span class="pos-search__icon">🔍</span>
                <input type="search" class="pos-search__input" id="pos-buscar"
                    placeholder="Busca productos por nombre o código…" autocomplete="off" spellcheck="false"
                    aria-label="Buscar producto">
            </div>

            <div class="pos-products" id="pos-products">
                <?php if (empty($productos)): ?>
                    <div class="empty-state" style="grid-column: 1/-1;">
                        <div class="empty-state__icon">📦</div>
                        <div class="empty-state__title">Sin productos</div>
                        <p class="empty-state__text">Agrega productos desde la sección de gestión.</p>
                        <a href="?page=productos" class="btn btn--primary btn--sm">Ir a Productos</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($productos as $prod): ?>
                        <div class="pos-product-card" tabindex="0" role="button"
                            aria-label="Agregar <?= sanitize($prod['nombre']) ?> al carrito" data-id="<?= $prod['id'] ?>"
                            data-codigo="<?= sanitize($prod['codigo']) ?>" data-nombre="<?= sanitize($prod['nombre']) ?>"
                            data-precio="<?= $prod['precio_venta'] ?>" data-stock="<?= $prod['stock'] ?>"
                            onclick="agregarAlCarrito(this)" onkeydown="if(event.key==='Enter')agregarAlCarrito(this)">
                            <div class="pos-product-card__name">
                                <?= sanitize($prod['nombre']) ?>
                            </div>
                            <div class="pos-product-card__price">
                                <?= formatMoney($prod['precio_venta']) ?>
                            </div>
                            <div class="pos-product-card__stock">Stock:
                                <?= $prod['stock'] ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Cart Panel -->
        <div class="pos-cart" id="pos-cart">
            <div class="pos-cart__header">
                <span>🛒 Carrito</span>
                <span id="cart-count" class="badge badge--info">0</span>
            </div>
            <div class="pos-cart__items" id="cart-items">
                <div class="pos-cart__empty" id="cart-empty">
                    <div class="pos-cart__empty-icon">🛒</div>
                    <p>El carrito está vacío</p>
                    <p style="font-size:0.78rem; margin-top:4px;">Haz clic en un producto para agregarlo</p>
                </div>
            </div>
            <div class="pos-cart__summary" id="cart-summary" style="display:none;">
                <div class="pos-cart__summary-row">
                    <span>Subtotal</span>
                    <span id="cart-subtotal" class="font-mono">$0.00</span>
                </div>
                <div class="pos-cart__summary-row pos-cart__summary-row--total">
                    <span>Total</span>
                    <span id="cart-total" class="font-mono">$0.00</span>
                </div>
            </div>
            <div class="pos-cart__actions" id="cart-actions" style="display:none;">
                <div class="form-group" style="margin-bottom:10px;">
                    <label for="pos-cliente" class="form-label">Cliente (Opcional)</label>
                    <select id="pos-cliente" class="form-select">
                        <option value="">Público general</option>
                        <?php foreach ($clientes as $cli): ?>
                            <option value="<?= $cli['id'] ?>">
                                <?= sanitize($cli['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:10px;">
                    <label for="pos-metodo-pago" class="form-label">Método de Pago</label>
                    <select id="pos-metodo-pago" class="form-select">
                        <option value="efectivo">💵 Efectivo</option>
                        <option value="tarjeta">💳 Tarjeta</option>
                        <option value="transferencia">🏦 Transferencia</option>
                    </select>
                </div>
                <button class="btn btn--success btn--lg" id="btn-cobrar" onclick="procesarCobro()" type="button">
                    💰 Cobrar
                </button>
            </div>
        </div>
    </div>
</div>