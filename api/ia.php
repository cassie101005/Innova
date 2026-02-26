<?php
/**
 * InnovaPOS - API del Agente IA
 */
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/controladores/IAController.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'No autorizado'], 401);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultado = procesarConsultaIA();
    jsonResponse($resultado);
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Obtener historial
    require_once dirname(__DIR__) . '/modelos/IAModelo.php';
    $historial = getHistorialIA($_SESSION['usuario_id']);
    jsonResponse(['success' => true, 'data' => $historial]);
} else {
    jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
}
