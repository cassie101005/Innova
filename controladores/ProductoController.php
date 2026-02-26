<?php
/**
 * InnovaPOS - Controlador de Productos
 */
require_once dirname(__DIR__) . '/modelos/ProductoModelo.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

function procesarProducto($accion)
{
    switch ($accion) {
        case 'crear':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $datos = [
                    'codigo' => sanitize($_POST['codigo']),
                    'nombre' => sanitize($_POST['nombre']),
                    'descripcion' => sanitize($_POST['descripcion'] ?? ''),
                    'categoria_id' => intval($_POST['categoria_id'] ?? 0),
                    'precio_compra' => floatval($_POST['precio_compra']),
                    'precio_venta' => floatval($_POST['precio_venta']),
                    'stock' => intval($_POST['stock'] ?? 0),
                    'stock_minimo' => intval($_POST['stock_minimo'] ?? 5),
                    'unidad' => sanitize($_POST['unidad'] ?? 'pieza')
                ];
                return crearProducto($datos)
                    ? ['success' => 'Producto creado exitosamente']
                    : ['error' => 'Error al crear el producto'];
            }
            break;

        case 'editar':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $id = intval($_POST['id']);
                $datos = [
                    'codigo' => sanitize($_POST['codigo']),
                    'nombre' => sanitize($_POST['nombre']),
                    'descripcion' => sanitize($_POST['descripcion'] ?? ''),
                    'categoria_id' => intval($_POST['categoria_id'] ?? 0),
                    'precio_compra' => floatval($_POST['precio_compra']),
                    'precio_venta' => floatval($_POST['precio_venta']),
                    'stock' => intval($_POST['stock'] ?? 0),
                    'stock_minimo' => intval($_POST['stock_minimo'] ?? 5),
                    'unidad' => sanitize($_POST['unidad'] ?? 'pieza')
                ];
                return actualizarProducto($id, $datos)
                    ? ['success' => 'Producto actualizado exitosamente']
                    : ['error' => 'Error al actualizar el producto'];
            }
            break;

        case 'eliminar':
            $id = intval($_GET['id'] ?? $_POST['id'] ?? 0);
            return eliminarProducto($id)
                ? ['success' => 'Producto eliminado exitosamente']
                : ['error' => 'Error al eliminar el producto'];
    }
    return null;
}
