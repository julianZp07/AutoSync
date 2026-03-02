<?php
/**
 * Middleware de Autorización - AutoSync
 * Centraliza la verificación de sesión y permisos por rol para todos los controladores CRUD.
 * Uso: require_once __DIR__ . '/../includes/auth_middleware.php';
 */

if (!defined('MODEL_PATH')) {
    require_once dirname(__DIR__, 2) . '/config/config.php';
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

/**
 * Verifica que el usuario tiene sesión activa y rol permitido.
 * Si no, responde con JSON 401/403 y termina la ejecución.
 *
 * @param array $rolesPermitidos Roles que pueden acceder (ej: ['admin'], ['admin','mecanico'])
 * @return array Datos del usuario en sesión
 */
function verificarAcceso(array $rolesPermitidos): array
{
    // 1. Verificar sesión activa
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Sesión no iniciada', 'code' => 401]);
        exit();
    }

    // 2. Verificar timeout de inactividad
    if (isset($_SESSION['last_activity'])) {
        if ((time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
            session_unset();
            session_destroy();
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Sesión expirada', 'code' => 401]);
            exit();
        }
    }
    $_SESSION['last_activity'] = time();

    $usuario = [
        'id'    => $_SESSION['user_id'],
        'nombre'=> $_SESSION['user_name'],
        'email' => $_SESSION['user_email'],
        'rol'   => $_SESSION['user_role'],
    ];

    // 3. Verificar rol
    if (!in_array($usuario['rol'], $rolesPermitidos)) {
        // Registrar intento de acceso denegado
        _logAccesoDenegado($usuario);
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Acceso denegado. Su rol (' . $usuario['rol'] . ') no tiene permiso para esta operación.',
            'code'    => 403
        ]);
        exit();
    }

    return $usuario;
}

/**
 * Verifica acceso Y que el recurso pertenece al usuario (para roles cliente/mecánico).
 * @param int   $propietarioId  ID del dueño del recurso en BD
 * @param array $rolesExcluidos Roles que NO necesitan verificación de propiedad (ej: ['admin'])
 */
function verificarPropietario(int $propietarioId, array $rolesExcluidos = ['admin']): void
{
    $userId = $_SESSION['user_id'] ?? 0;
    $userRol = $_SESSION['user_role'] ?? '';

    if (in_array($userRol, $rolesExcluidos)) return; // Admin siempre puede

    if ((int)$userId !== $propietarioId) {
        _logAccesoDenegado(['id' => $userId, 'rol' => $userRol, 'email' => $_SESSION['user_email'] ?? '']);
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Acceso denegado. No puede acceder a recursos de otros usuarios.',
            'code'    => 403
        ]);
        exit();
    }
}

/**
 * Valida que el método HTTP sea el esperado.
 */
function verificarMetodo(string $metodo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== strtoupper($metodo)) {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Método HTTP no permitido']);
        exit();
    }
}

/**
 * Registra el acceso denegado en la tabla logs.
 */
function _logAccesoDenegado(array $usuario): void
{
    try {
        require_once MODEL_PATH . 'mlogs.php';
        $log = new mlogs();
        $ruta = $_SERVER['REQUEST_URI'] ?? 'desconocida';
        $log->registrar(
            $usuario['id']    ?? null,
            $usuario['email'] ?? 'desconocido',
            $usuario['rol']   ?? 'desconocido',
            'ACCESO_DENEGADO',
            'Intento de acceso no autorizado a: ' . $ruta
        );
    } catch (Exception $e) {
        error_log('Error al registrar acceso denegado: ' . $e->getMessage());
    }
}
