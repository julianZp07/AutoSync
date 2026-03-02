<?php
/**
 * Controlador de Logs (solo lectura) - AutoSync
 * Acceso: Solo ADMIN
 */
if (!defined('MODEL_PATH')) {
    require_once dirname(__DIR__) . '/config/config.php';
}
require_once dirname(__DIR__) . '/includes/auth_middleware.php';
require_once MODEL_PATH . 'mlogs.php';

header('Content-Type: application/json; charset=utf-8');

$user   = verificarAcceso(['admin']);
$model  = new mlogs();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        $filtros = [
            'rol'    => $_GET['rol']    ?? '',
            'accion' => $_GET['accion'] ?? '',
            'desde'  => $_GET['desde']  ?? '',
            'hasta'  => $_GET['hasta']  ?? '',
        ];
        $data = array_filter($filtros) ? $model->filtrar($filtros) : $model->getAll();
        echo json_encode(['success' => true, 'data' => $data, 'total' => count($data)]);
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Acción no reconocida']);
}
