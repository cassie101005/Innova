<?php
/**
 * InnovaPOS - Clientes
 */
require_once __DIR__ . '/../../modelos/ClienteModelo.php';
$buscar = $_GET['buscar'] ?? '';
$clientes = getClientes($buscar);
?>

<div class="container">
    <div class="page-header">
        <div>
            <h2 class="page-header__title">Clientes</h2>
            <p class="page-header__subtitle">
                <?= count($clientes) ?> clientes registrados
            </p>
        </div>
        <button class="btn btn--primary" id="btn-nuevo-cliente" onclick="abrirModalCliente()" type="button">
            ➕ Nuevo Cliente
        </button>
    </div>

    <!-- Search -->
    <div class="card mb-4">
        <div class="card__body" style="padding:16px 24px;">
            <form method="GET" class="flex items-center gap-3">
                <input type="hidden" name="page" value="clientes">
                <label for="buscar-cliente" class="form-label" style="margin:0;white-space:nowrap;">Buscar:</label>
                <input type="search" id="buscar-cliente" name="buscar" class="form-input"
                    placeholder="Nombre, email o teléfono…" value="<?= sanitize($buscar) ?>" autocomplete="off"
                    style="max-width:400px;">
                <button type="submit" class="btn btn--secondary btn--sm">🔍 Buscar</button>
            </form>
        </div>
    </div>

    <div class="card">
        <?php if (empty($clientes)): ?>
            <div class="empty-state">
                <div class="empty-state__icon">👥</div>
                <div class="empty-state__title">Sin clientes</div>
                <p class="empty-state__text">Registra tu primer cliente para gestionar tus ventas.</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Teléfono</th>
                            <th>RFC</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clientes as $cli): ?>
                            <tr>
                                <td>
                                    <?= sanitize($cli['nombre']) ?>
                                </td>
                                <td>
                                    <?= sanitize($cli['email'] ?: '—') ?>
                                </td>
                                <td>
                                    <?= sanitize($cli['telefono'] ?: '—') ?>
                                </td>
                                <td>
                                    <?= sanitize($cli['rfc'] ?: '—') ?>
                                </td>
                                <td>
                                    <div class="table__actions">
                                        <button class="btn btn--ghost btn--sm" onclick='editarCliente(<?= json_encode($cli) ?>)'
                                            aria-label="Editar <?= sanitize($cli['nombre']) ?>" type="button">✏️</button>
                                        <button class="btn btn--ghost btn--sm text-danger"
                                            onclick="eliminarCliente(<?= $cli['id'] ?>, '<?= sanitize($cli['nombre']) ?>')"
                                            aria-label="Eliminar <?= sanitize($cli['nombre']) ?>" type="button">🗑️</button>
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

<!-- Modal Cliente -->
<div class="modal-overlay" id="modal-cliente">
    <div class="modal" role="dialog" aria-labelledby="modal-cliente-title" aria-modal="true">
        <div class="modal__header">
            <h3 class="modal__title" id="modal-cliente-title">Nuevo Cliente</h3>
            <button class="modal__close" onclick="cerrarModal('modal-cliente')" aria-label="Cerrar modal"
                type="button">✕</button>
        </div>
        <form method="POST" action="?page=clientes&action=crear" id="form-cliente">
            <div class="modal__body">
                <input type="hidden" name="id" id="cli-id">
                <div class="form-group">
                    <label for="cli-nombre" class="form-label">Nombre Completo *</label>
                    <input type="text" id="cli-nombre" name="nombre" class="form-input" required autocomplete="name"
                        placeholder="Nombre del cliente…">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="cli-email" class="form-label">Email</label>
                        <input type="email" id="cli-email" name="email" class="form-input" autocomplete="email"
                            inputmode="email" spellcheck="false" placeholder="correo@ejemplo.com…">
                    </div>
                    <div class="form-group">
                        <label for="cli-telefono" class="form-label">Teléfono</label>
                        <input type="tel" id="cli-telefono" name="telefono" class="form-input" autocomplete="tel"
                            inputmode="tel" placeholder="55 1234 5678…">
                    </div>
                </div>
                <div class="form-group">
                    <label for="cli-direccion" class="form-label">Dirección</label>
                    <textarea id="cli-direccion" name="direccion" class="form-textarea" rows="2"
                        autocomplete="street-address" placeholder="Dirección completa…"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="cli-rfc" class="form-label">RFC</label>
                        <input type="text" id="cli-rfc" name="rfc" class="form-input" autocomplete="off"
                            spellcheck="false" placeholder="XAXX010101000…" maxlength="13">
                    </div>
                    <div class="form-group">
                        <label for="cli-notas" class="form-label">Notas</label>
                        <input type="text" id="cli-notas" name="notas" class="form-input" autocomplete="off"
                            placeholder="Notas adicionales…">
                    </div>
                </div>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--secondary"
                    onclick="cerrarModal('modal-cliente')">Cancelar</button>
                <button type="submit" class="btn btn--primary" id="btn-guardar-cliente">Guardar Cliente</button>
            </div>
        </form>
    </div>
</div>

<script>
    function abrirModalCliente() {
        document.getElementById('form-cliente').reset();
        document.getElementById('form-cliente').action = '?page=clientes&action=crear';
        document.getElementById('cli-id').value = '';
        document.getElementById('modal-cliente-title').textContent = 'Nuevo Cliente';
        abrirModal('modal-cliente');
    }

    function editarCliente(cli) {
        document.getElementById('form-cliente').action = '?page=clientes&action=editar';
        document.getElementById('modal-cliente-title').textContent = 'Editar Cliente';
        document.getElementById('cli-id').value = cli.id;
        document.getElementById('cli-nombre').value = cli.nombre;
        document.getElementById('cli-email').value = cli.email || '';
        document.getElementById('cli-telefono').value = cli.telefono || '';
        document.getElementById('cli-direccion').value = cli.direccion || '';
        document.getElementById('cli-rfc').value = cli.rfc || '';
        document.getElementById('cli-notas').value = cli.notas || '';
        abrirModal('modal-cliente');
    }

    function eliminarCliente(id, nombre) {
        if (confirm('¿Estás seguro de eliminar al cliente "' + nombre + '"?')) {
            window.location.href = '?page=clientes&action=eliminar&id=' + id;
        }
    }
</script>