<?php
/**
 * InnovaPOS - Dashboard
 */
require_once __DIR__ . '/../../controladores/DashboardController.php';
$data = getDashboardData();
$ventasHoy = $data['ventas_hoy'];
$ventasMes = $data['ventas_mes'];
$crecimiento = $data['crecimiento'];
$totalClientes = $data['total_clientes'];
$stockBajo = $data['stock_bajo'];
$topProductos = $data['top_productos'];
?>

<div class="container">
    <div class="page-header">
        <div>
            <h2 class="page-header__title">Dashboard</h2>
            <p class="page-header__subtitle">Resumen general de tu negocio</p>
        </div>
        <a href="?page=ia" class="btn btn--primary">
            🤖 Consultar Agente IA
        </a>
    </div>

    <!-- KPI Cards -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-card__icon kpi-card__icon--blue">💰</div>
            <div class="kpi-card__content">
                <div class="kpi-card__label">Ventas Hoy</div>
                <div class="kpi-card__value">
                    <?= formatMoney($ventasHoy['total']) ?>
                </div>
                <div class="kpi-card__change kpi-card__change--up">
                    <?= $ventasHoy['cantidad'] ?> transacciones
                </div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-card__icon kpi-card__icon--green">📈</div>
            <div class="kpi-card__content">
                <div class="kpi-card__label">Ventas del Mes</div>
                <div class="kpi-card__value">
                    <?= formatMoney($ventasMes['total']) ?>
                </div>
                <div
                    class="kpi-card__change <?= $crecimiento >= 0 ? 'kpi-card__change--up' : 'kpi-card__change--down' ?>">
                    <?= $crecimiento >= 0 ? '↑' : '↓' ?>
                    <?= abs($crecimiento) ?>% vs mes anterior
                </div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-card__icon kpi-card__icon--cyan">👥</div>
            <div class="kpi-card__content">
                <div class="kpi-card__label">Total Clientes</div>
                <div class="kpi-card__value">
                    <?= number_format($totalClientes) ?>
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
                <div class="kpi-card__change kpi-card__change--down">
                    productos por reabastecer
                </div>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="charts-grid">
        <div class="card">
            <div class="card__header">
                <h3 class="card__title">📈 Ventas Últimos 30 Días</h3>
            </div>
            <div class="card__body">
                <div class="chart-container">
                    <canvas id="chart-ventas" width="400" height="300"></canvas>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card__header">
                <h3 class="card__title">🏆 Productos Más Vendidos</h3>
            </div>
            <div class="card__body">
                <div class="chart-container">
                    <canvas id="chart-productos" width="400" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Stock Bajo -->
    <?php if (!empty($stockBajo)): ?>
        <div class="card mt-6">
            <div class="card__header">
                <h3 class="card__title">🔴 Productos con Stock Bajo</h3>
                <a href="?page=inventario" class="btn btn--sm btn--secondary">Ver inventario</a>
            </div>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Stock Actual</th>
                            <th>Stock Mínimo</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($stockBajo, 0, 8) as $prod): ?>
                            <tr>
                                <td>
                                    <?= sanitize($prod['nombre']) ?>
                                </td>
                                <td class="font-mono">
                                    <?= $prod['stock'] ?>
                                </td>
                                <td class="font-mono">
                                    <?= $prod['stock_minimo'] ?>
                                </td>
                                <td>
                                    <?php if ($prod['stock'] <= 0): ?>
                                        <span class="badge badge--danger">Sin stock</span>
                                    <?php else: ?>
                                        <span class="badge badge--warning">Bajo</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Dashboard data for charts -->
<script>
    window.dashboardData = {
        ventasPorDia: <?= json_encode($data['ventas_por_dia']) ?>,
        topProductos: <?= json_encode($topProductos) ?>
    };
</script>