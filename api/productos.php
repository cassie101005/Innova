<?php
/**
 * InnovaPOS - API de Productos
 */
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/modelos/ProductoModelo.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'No autorizado'], 401);
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $buscar = $_GET['buscar'] ?? '';
        $id = $_GET['id'] ?? null;

        if ($id) {
            $producto = getProductoById($id);
            jsonResponse($producto ?: ['success' => false, 'message' => 'Producto no encontrado']);
        }

        $productos = getProductos($buscar);
        jsonResponse(['success' => true, 'data' => $productos]);
        break;

    case 'POST':
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $resultado = crearProducto($input);
        jsonResponse(['success' => $resultado, 'message' => $resultado ? 'Producto creado' : 'Error al crear']);
        break;

    case 'PUT':
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? 0;
        $resultado = actualizarProducto($id, $input);
        jsonResponse(['success' => $resultado, 'message' => $resultado ? 'Producto actualizado' : 'Error al actualizar']);
        break;

    case 'DELETE':
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? $_GET['id'] ?? 0;
        $resultado = eliminarProducto($id);
        jsonResponse(['success' => $resultado, 'message' => $resultado ? 'Producto eliminado' : 'Error al eliminar']);
        break;

    default:
        jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
}
