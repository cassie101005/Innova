<?php
/**
 * InnovaPOS - Compras
 */
require_once __DIR__ . '/../../modelos/CompraModelo.php';
require_once __DIR__ . '/../../modelos/ProveedorModelo.php';
$compras = getCompras();
$proveedores = getProveedores();
?>

<div class="container">
    <div class="page-header">
        <div>
            <h2 class="page-header__title">Compras</h2>
            <p class="page-header__subtitle">Registro de compras a proveedores</p>
        </div>
        <button class="btn btn--primary" onclick="abrirModal('modal-compra')" type="button">
            🛒 Nueva Compra
        </button>
    </div>

    <div class="card">
        <?php if (empty($compras)): ?>
            <div class="empty-state">
                <div class="empty-state__icon">🛒</div>
                <div class="empty-state__title">Sin compras registradas</div>
                <p class="empty-state__text">Registra tu primera compra a proveedor.</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Proveedor</th>
                            <th>Total</th>
                            <th>Estado</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($compras as $compra): ?>
                            <tr>
                                <td><code><?= sanitize($compra['folio']) ?></code></td>
                                <td>
                                    <?= sanitize($compra['proveedor_nombre'] ?? 'Sin proveedor') ?>
                                </td>
                                <td class="font-mono">
                                    <?= formatMoney($compra['total']) ?>
                                </td>
                                <td>
                                    <?php
                                    $badgeClass = match ($compra['estado']) {
                                        'recibida' => 'badge--success',
                                        'pendiente' => 'badge--warning',
                                        'cancelada' => 'badge--danger',
                                        default => 'badge--info'
                                    };
                                    ?>
                                    <span class="badge <?= $badgeClass ?>">
                                        <?= ucfirst($compra['estado']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?= formatDateTime($compra['created_at']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>