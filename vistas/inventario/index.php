<?php
/**
 * InnovaPOS - Inventario
 */
require_once __DIR__ . '/../../modelos/ProductoModelo.php';
$productos = getProductos();
$stockBajo = getProductosStockBajo();
?>

<div class="container">
    <div class="page-header">
        <div>
            <h2 class="page-header__title">Inventario</h2>
            <p class="page-header__subtitle">
                <?= count($productos) ?> productos en inventario
            </p>
        </div>
    </div>

    <!-- Resumen rápido -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-card__icon kpi-card__icon--blue">📦</div>
            <div class="kpi-card__content">
                <div class="kpi-card__label">Total Productos</div>
                <div class="kpi-card__value">
                    <?= count($productos) ?>
                </div>
            </div>
        </div>
        <div class="kpi-card">
            <div class="kpi-card__icon kpi-card__icon--red">⚠️</div>
            <div class="kpi-card__content">
                <div class="kpi-card__label">Stock Bajo</div>
                <div class="kpi-card__value">
                    <?= count($stockBajo) ?>
                </div>
            </div>
        </div>
        <div class="kpi-card">
            <div class="kpi-card__icon kpi-card__icon--green">✅</div>
            <div class="kpi-card__content">
                <div class="kpi-card__label">Stock Normal</div>
                <div class="kpi-card__value">
                    <?= count($productos) - count($stockBajo) ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla de inventario -->
    <div class="card">
        <div class="card__header">
            <h3 class="card__title">Control de Inventario</h3>
        </div>
        <?php if (empty($productos)): ?>
            <div class="empty-state">
                <div class="empty-state__icon">📋</div>
                <div class="empty-state__title">Sin productos en inventario</div>
                <p class="empty-state__text">Agrega productos para ver el control de inventario.</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th>Stock</th>
                            <th>Mínimo</th>
                            <th>Unidad</th>
                            <th>Estado</th>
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
                                    <?= $prod['stock'] ?>
                                </td>
                                <td class="font-mono">
                                    <?= $prod['stock_minimo'] ?>
                                </td>
                                <td>
                                    <?= sanitize($prod['unidad']) ?>
                                </td>
                                <td>
                                    <?php if ($prod['stock'] <= 0): ?>
                                        <span class="badge badge--danger">🔴 Sin Stock</span>
                                    <?php elseif ($prod['stock'] <= $prod['stock_minimo']): ?>
                                        <span class="badge badge--warning">🟡 Bajo</span>
                                    <?php else: ?>
                                        <span class="badge badge--success">🟢 Normal</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>