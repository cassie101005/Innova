<?php
/**
 * InnovaPOS - Controlador del Agente IA
 */
require_once dirname(__DIR__) . '/modelos/IAModelo.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

function procesarConsultaIA()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST')
        return null;

    $input = json_decode(file_get_contents('php://input'), true);
    $pregunta = trim($input['pregunta'] ?? '');

    if (empty($pregunta)) {
        return ['success' => false, 'message' => 'Escribe una pregunta'];
    }

    $usuario_id = $_SESSION['usuario_id'];
    return consultarIA($pregunta, $usuario_id);
}
