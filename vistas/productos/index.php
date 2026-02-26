<?php
/**
 * InnovaPOS - Gestión de Productos
 */
require_once __DIR__ . '/../../modelos/ProductoModelo.php';
$buscar = $_GET['buscar'] ?? '';
$productos = getProductos($buscar);
$categorias = getCategorias();
?>

<div class="container">
    <div class="page-header">
        <div>
            <h2 class="page-header__title">Productos</h2>
            <p class="page-header__subtitle">
                <?= count($productos) ?> productos registrados
            </p>
        </div>
        <button class="btn btn--primary" id="btn-nuevo-producto" type="button" onclick="abrirModalProducto()">
            ➕ Nuevo Producto
        </button>
    </div>

    <!-- Search -->
    <div class="card mb-4">
        <div class="card__body" style="padding:16px 24px;">
            <form method="GET" class="flex items-center gap-3">
                <input type="hidden" name="page" value="productos">
                <label for="buscar-producto" class="form-label" style="margin:0;white-space:nowrap;">Buscar:</label>
                <input type="search" id="buscar-producto" name="buscar" class="form-input"
                    placeholder="Nombre o código…" value="<?= sanitize($buscar) ?>" autocomplete="off"
                    style="max-width:400px;">
                <button type="submit" class="btn btn--secondary btn--sm">🔍 Buscar</button>
                <?php if ($buscar): ?>
                    <a href="?page=productos" class="btn btn--ghost btn--sm">✕ Limpiar</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Products Table -->
    <div class="card">
        <?php if (empty($productos)): ?>
            <div class="empty-state">
                <div class="empty-state__icon">📦</div>
                <div class="empty-state__title">No hay productos</div>
                <p class="empty-state__text">Agrega tu primer producto para comenzar a vender.</p>
                <button class="btn btn--primary" onclick="abrirModalProducto()">➕ Agregar Producto</button>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Categoría</th>
                            <th>P. Compra</th>
                            <th>P. Venta</th>
                            <th>Stock</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($productos as $prod): ?>
                            <tr>
                                <td><code><?= sanitize($prod['codigo']) ?></code></td>
                                <td>
                                    <?= sanitize($prod['nombre']) ?>
                                </td>
                                <td>
                                    <?= sanitize($prod['categoria_nombre'] ?? '—') ?>
                                </td>
                                <td class="font-mono">
                                    <?= formatMoney($prod['precio_compra']) ?>
                                </td>
                                <td class="font-mono">
                                    <?= formatMoney($prod['precio_venta']) ?>
                                </td>
                                <td>
                                    <?php
                                    $stockClass = 'stock-ok';
                                    if ($prod['stock'] <= 0)
                                        $stockClass = 'stock-out';
                                    elseif ($prod['stock'] <= $prod['stock_minimo'])
                                        $stockClass = 'stock-low';
                                    ?>
                                    <span class="<?= $stockClass ?> font-mono">
                                        <?= $prod['stock'] ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="table__actions">
                                        <button class="btn btn--ghost btn--sm"
                                            onclick='editarProducto(<?= json_encode($prod) ?>)'
                                            aria-label="Editar <?= sanitize($prod['nombre']) ?>" type="button">✏️</button>
                                        <button class="btn btn--ghost btn--sm text-danger"
                                            onclick="eliminarProducto(<?= $prod['id'] ?>, '<?= sanitize($prod['nombre']) ?>')"
                                            aria-label="Eliminar <?= sanitize($prod['nombre']) ?>" type="button">🗑️</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Producto -->
<div class="modal-overlay" id="modal-producto">
    <div class="modal" role="dialog" aria-labelledby="modal-producto-title" aria-modal="true">
        <div class="modal__header">
            <h3 class="modal__title" id="modal-producto-title">Nuevo Producto</h3>
            <button class="modal__close" onclick="cerrarModal('modal-producto')" aria-label="Cerrar modal"
                type="button">✕</button>
        </div>
        <form method="POST" action="?page=productos&action=crear" id="form-producto">
            <div class="modal__body">
                <input type="hidden" name="id" id="prod-id">
                <div class="form-row">
                    <div class="form-group">
                        <label for="prod-codigo" class="form-label">Código *</label>
                        <input type="text" id="prod-codigo" name="codigo" class="form-input" required autocomplete="off"
                            placeholder="SKU001…">
                    </div>
                    <div class="form-group">
                        <label for="prod-nombre" class="form-label">Nombre *</label>
                        <input type="text" id="prod-nombre" name="nombre" class="form-input" required autocomplete="off"
                            placeholder="Nombre del producto…">
                    </div>
                </div>
                <div class="form-group">
                    <label for="prod-descripcion" class="form-label">Descripción</label>
                    <textarea id="prod-descripcion" name="descripcion" class="form-textarea" rows="2"
                        placeholder="Descripción opcional…"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="prod-categoria" class="form-label">Categoría</label>
                        <select id="prod-categoria" name="categoria_id" class="form-select">
                            <option value="">Sin categoría</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?= $cat['id'] ?>">
                                    <?= sanitize($cat['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="prod-unidad" class="form-label">Unidad</label>
                        <select id="prod-unidad" name="unidad" class="form-select">
                            <option value="pieza">Pieza</option>
                            <option value="kg">Kilogramo</option>
                            <option value="litro">Litro</option>
                            <option value="metro">Metro</option>
                            <option value="caja">Caja</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="prod-precio-compra" class="form-label">Precio de Compra *</label>
                        <input type="number" id="prod-precio-compra" name="precio_compra" class="form-input" step="0.01"
                            min="0" required placeholder="0.00">
                    </div>
                    <div class="form-group">
                        <label for="prod-precio-venta" class="form-label">Precio de Venta *</label>
                        <input type="number" id="prod-precio-venta" name="precio_venta" class="form-input" step="0.01"
                            min="0" required placeholder="0.00">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="prod-stock" class="form-label">Stock Inicial</label>
                        <input type="number" id="prod-stock" name="stock" class="form-input" min="0" value="0">
                    </div>
                    <div class="form-group">
                        <label for="prod-stock-min" class="form-label">Stock Mínimo</label>
                        <input type="number" id="prod-stock-min" name="stock_minimo" class="form-input" min="0"
                            value="5">
                    </div>
                </div>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--secondary"
                    onclick="cerrarModal('modal-producto')">Cancelar</button>
                <button type="submit" class="btn btn--primary" id="btn-guardar-producto">Guardar Producto</button>
            </div>
        </form>
    </div>
</div>

<script>
    function abrirModalProducto() {
        document.getElementById('form-producto').reset();
        document.getElementById('form-producto').action = '?page=productos&action=crear';
        document.getElementById('prod-id').value = '';
        document.getElementById('modal-producto-title').textContent = 'Nuevo Producto';
        document.getElementById('btn-guardar-producto').textContent = 'Guardar Producto';
        abrirModal('modal-producto');
    }

    function editarProducto(prod) {
        document.getElementById('form-producto').action = '?page=productos&action=editar';
        document.getElementById('modal-producto-title').textContent = 'Editar Producto';
        document.getElementById('btn-guardar-producto').textContent = 'Actualizar Producto';
        document.getElementById('prod-id').value = prod.id;
        document.getElementById('prod-codigo').value = prod.codigo;
        document.getElementById('prod-nombre').value = prod.nombre;
        document.getElementById('prod-descripcion').value = prod.descripcion || '';
        document.getElementById('prod-categoria').value = prod.categoria_id || '';
        document.getElementById('prod-unidad').value = prod.unidad || 'pieza';
        document.getElementById('prod-precio-compra').value = prod.precio_compra;
        document.getElementById('prod-precio-venta').value = prod.precio_venta;
        document.getElementById('prod-stock').value = prod.stock;
        document.getElementById('prod-stock-min').value = prod.stock_minimo;
        abrirModal('modal-producto');
    }

    function eliminarProducto(id, nombre) {
        if (confirm('¿Estás seguro de eliminar "' + nombre + '"? Esta acción no se puede deshacer.')) {
            window.location.href = '?page=productos&action=eliminar&id=' + id;
        }
    }
</script>