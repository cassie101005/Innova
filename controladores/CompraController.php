<?php
/**
 * InnovaPOS - Controlador de Compras
 */
require_once dirname(__DIR__) . '/modelos/CompraModelo.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

function procesarCompra()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST')
        return null;

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input)
        return ['error' => 'Datos inválidos'];

    $datos = [
        'proveedor_id' => intval($input['proveedor_id'] ?? 0),
        'usuario_id' => $_SESSION['usuario_id'],
        'subtotal' => floatval($input['subtotal']),
        'impuesto' => floatval($input['impuesto'] ?? 0),
        'total' => floatval($input['total']),
        'notas' => $input['notas'] ?? ''
    ];

    $productos = $input['productos'] ?? [];
    if (empty($productos))
        return ['error' => 'No hay productos en la compra'];

    return registrarCompra($datos, $productos);
}
