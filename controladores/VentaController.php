<?php
/**
 * InnovaPOS - Controlador de Ventas
 */
require_once dirname(__DIR__) . '/modelos/VentaModelo.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

function procesarVenta()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST')
        return null;

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input)
        return ['error' => 'Datos inválidos'];

    $datos = [
        'cliente_id' => intval($input['cliente_id'] ?? 0),
        'usuario_id' => $_SESSION['usuario_id'],
        'subtotal' => floatval($input['subtotal']),
        'impuesto' => floatval($input['impuesto'] ?? 0),
        'descuento' => floatval($input['descuento'] ?? 0),
        'total' => floatval($input['total']),
        'metodo_pago' => $input['metodo_pago'] ?? 'efectivo',
        'notas' => $input['notas'] ?? ''
    ];

    $productos = $input['productos'] ?? [];
    if (empty($productos))
        return ['error' => 'No hay productos en la venta'];

    return registrarVenta($datos, $productos);
}
