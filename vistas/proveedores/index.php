<?php
/**
 * InnovaPOS - Proveedores
 */
require_once __DIR__ . '/../../modelos/ProveedorModelo.php';
$buscar = $_GET['buscar'] ?? '';
$proveedores = getProveedores($buscar);
?>

<div class="container">
    <div class="page-header">
        <div>
            <h2 class="page-header__title">Proveedores</h2>
            <p class="page-header__subtitle">
                <?= count($proveedores) ?> proveedores registrados
            </p>
        </div>
        <button class="btn btn--primary" onclick="abrirModalProveedor()" type="button">
            ➕ Nuevo Proveedor
        </button>
    </div>

    <!-- Search -->
    <div class="card mb-4">
        <div class="card__body" style="padding:16px 24px;">
            <form method="GET" class="flex items-center gap-3">
                <input type="hidden" name="page" value="proveedores">
                <label for="buscar-prov" class="form-label" style="margin:0;white-space:nowrap;">Buscar:</label>
                <input type="search" id="buscar-prov" name="buscar" class="form-input" placeholder="Nombre o contacto…"
                    value="<?= sanitize($buscar) ?>" autocomplete="off" style="max-width:400px;">
                <button type="submit" class="btn btn--secondary btn--sm">🔍 Buscar</button>
            </form>
        </div>
    </div>

    <div class="card">
        <?php if (empty($proveedores)): ?>
            <div class="empty-state">
                <div class="empty-state__icon">🏭</div>
                <div class="empty-state__title">Sin proveedores</div>
                <p class="empty-state__text">Registra tus proveedores para gestionar compras.</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Contacto</th>
                            <th>Email</th>
                            <th>Teléfono</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($proveedores as $prov): ?>
                            <tr>
                                <td>
                                    <?= sanitize($prov['nombre']) ?>
                                </td>
                                <td>
                                    <?= sanitize($prov['contacto'] ?: '—') ?>
                                </td>
                                <td>
                                    <?= sanitize($prov['email'] ?: '—') ?>
                                </td>
                                <td>
                                    <?= sanitize($prov['telefono'] ?: '—') ?>
                                </td>
                                <td>
                                    <div class="table__actions">
                                        <button class="btn btn--ghost btn--sm"
                                            onclick='editarProveedor(<?= json_encode($prov) ?>)'
                                            aria-label="Editar <?= sanitize($prov['nombre']) ?>" type="button">✏️</button>
                                        <button class="btn btn--ghost btn--sm text-danger"
                                            onclick="eliminarProveedor(<?= $prov['id'] ?>, '<?= sanitize($prov['nombre']) ?>')"
                                            aria-label="Eliminar <?= sanitize($prov['nombre']) ?>" type="button">🗑️</button>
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

<!-- Modal Proveedor -->
<div class="modal-overlay" id="modal-proveedor">
    <div class="modal" role="dialog" aria-labelledby="modal-prov-title" aria-modal="true">
        <div class="modal__header">
            <h3 class="modal__title" id="modal-prov-title">Nuevo Proveedor</h3>
            <button class="modal__close" onclick="cerrarModal('modal-proveedor')" aria-label="Cerrar modal"
                type="button">✕</button>
        </div>
        <form method="POST" action="?page=proveedores&action=crear" id="form-proveedor">
            <div class="modal__body">
                <input type="hidden" name="id" id="prov-id">
                <div class="form-group">
                    <label for="prov-nombre" class="form-label">Nombre del Proveedor *</label>
                    <input type="text" id="prov-nombre" name="nombre" class="form-input" required
                        autocomplete="organization" placeholder="Distribuidora ABC…">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="prov-contacto" class="form-label">Persona de Contacto</label>
                        <input type="text" id="prov-contacto" name="contacto" class="form-input" autocomplete="name"
                            placeholder="Juan Pérez…">
                    </div>
                    <div class="form-group">
                        <label for="prov-email" class="form-label">Email</label>
                        <input type="email" id="prov-email" name="email" class="form-input" autocomplete="email"
                            inputmode="email" spellcheck="false" placeholder="proveedor@email.com…">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="prov-telefono" class="form-label">Teléfono</label>
                        <input type="tel" id="prov-telefono" name="telefono" class="form-input" autocomplete="tel"
                            inputmode="tel" placeholder="55 1234 5678…">
                    </div>
                    <div class="form-group">
                        <label for="prov-rfc" class="form-label">RFC</label>
                        <input type="text" id="prov-rfc" name="rfc" class="form-input" autocomplete="off"
                            spellcheck="false" placeholder="XAXX010101000…" maxlength="13">
                    </div>
                </div>
                <div class="form-group">
                    <label for="prov-direccion" class="form-label">Dirección</label>
                    <textarea id="prov-direccion" name="direccion" class="form-textarea" rows="2"
                        placeholder="Dirección del proveedor…"></textarea>
                </div>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--secondary"
                    onclick="cerrarModal('modal-proveedor')">Cancelar</button>
                <button type="submit" class="btn btn--primary">Guardar Proveedor</button>
            </div>
        </form>
    </div>
</div>

<script>
    function abrirModalProveedor() {
        document.getElementById('form-proveedor').reset();
        document.getElementById('form-proveedor').action = '?page=proveedores&action=crear';
        document.getElementById('prov-id').value = '';
        document.getElementById('modal-prov-title').textContent = 'Nuevo Proveedor';
        abrirModal('modal-proveedor');
    }

    function editarProveedor(prov) {
        document.getElementById('form-proveedor').action = '?page=proveedores&action=editar';
        document.getElementById('modal-prov-title').textContent = 'Editar Proveedor';
        document.getElementById('prov-id').value = prov.id;
        document.getElementById('prov-nombre').value = prov.nombre;
        document.getElementById('prov-contacto').value = prov.contacto || '';
        document.getElementById('prov-email').value = prov.email || '';
        document.getElementById('prov-telefono').value = prov.telefono || '';
        document.getElementById('prov-rfc').value = prov.rfc || '';
        document.getElementById('prov-direccion').value = prov.direccion || '';
        abrirModal('modal-proveedor');
    }

    function eliminarProveedor(id, nombre) {
        if (confirm('¿Estás seguro de eliminar al proveedor "' + nombre + '"?')) {
            window.location.href = '?page=proveedores&action=eliminar&id=' + id;
        }
    }
</script>