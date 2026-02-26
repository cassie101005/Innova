<?php
/**
 * InnovaPOS - API del Dashboard
 */
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/controladores/DashboardController.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'No autorizado'], 401);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $data = getDashboardData();
    jsonResponse(['success' => true, 'data' => $data]);
} else {
    jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
}
