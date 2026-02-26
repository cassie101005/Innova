<?php
/**
 * InnovaPOS - Controlador del Dashboard
 */
require_once dirname(__DIR__) . '/modelos/VentaModelo.php';
require_once dirname(__DIR__) . '/modelos/ProductoModelo.php';
require_once dirname(__DIR__) . '/modelos/ClienteModelo.php';

function getDashboardData()
{
    $ventasHoy = getVentasHoy();
    $ventasMes = getVentasMes();
    $ventasMesAnterior = getVentasMesAnterior();
    $topProductos = getProductosMasVendidos(5);
    $stockBajo = getProductosStockBajo();
    $ventasPorDia = getVentasPorDia(30);
    $totalClientes = getTotalClientes();

    // Calcular crecimiento
    $totalMes = floatval($ventasMes['total']);
    $totalMesAnterior = floatval($ventasMesAnterior['total']);
    $crecimiento = $totalMesAnterior > 0
        ? round(($totalMes - $totalMesAnterior) / $totalMesAnterior * 100, 1)
        : 0;

    return [
        'ventas_hoy' => $ventasHoy,
        'ventas_mes' => $ventasMes,
        'ventas_mes_anterior' => $ventasMesAnterior,
        'crecimiento' => $crecimiento,
        'top_productos' => $topProductos,
        'stock_bajo' => $stockBajo,
        'ventas_por_dia' => $ventasPorDia,
        'total_clientes' => $totalClientes,
    ];
}
