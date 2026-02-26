<?php
/**
 * InnovaPOS - API de Ventas
 */
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/controladores/VentaController.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'No autorizado'], 401);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultado = procesarVenta();
    jsonResponse($resultado);
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $fecha_inicio = $_GET['fecha_inicio'] ?? null;
    $fecha_fin = $_GET['fecha_fin'] ?? null;
    $ventas = getVentas($fecha_inicio, $fecha_fin);
    jsonResponse(['success' => true, 'data' => $ventas]);
} else {
    jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
}
