<?php
/**
 * Funciones Auxiliares - AutoSync
 * Funciones de uso común en todo el sistema
 */

/**
 * Genera una URL completa basada en la URL base de la aplicación
 * 
 * @param string $path Ruta relativa
 * @return string URL completa
 */
function url($path = '')
{
    $base = defined('APP_URL') ? APP_URL : '';
    $path = ltrim($path, '/');
    return $base . ($path ? '/' . $path : '');
}

/**
 * Genera una URL para assets (CSS, JS, imágenes)
 * 
 * @param string $path Ruta del asset
 * @return string URL completa del asset
 */
function asset($path)
{
    $base = defined('ASSETS_URL') ? ASSETS_URL : url('assets');
    $path = ltrim($path, '/');
    return $base . '/' . $path;
}

/**
 * Redirige a una URL
 * 
 * @param string $path Ruta a redirigir
 * @param int $statusCode Código de estado HTTP
 */
function redirect($path, $statusCode = 302)
{
    header('Location: ' . url($path), true, $statusCode);
    exit();
}

/**
 * Verifica si el usuario está autenticado
 * 
 * @return bool
 */
function isAuthenticated()
{
    return isset($_SESSION['user_id']);
}

/**
 * Verifica si el usuario tiene un rol específico
 * 
 * @param string|array $roles Rol o array de roles permitidos
 * @return bool
 */
function hasRole($roles)
{
    if (!isAuthenticated()) {
        return false;
    }

    $userRole = $_SESSION['user_role'] ?? '';

    if (is_array($roles)) {
        return in_array($userRole, $roles);
    }

    return $userRole === $roles;
}

/**
 * Requiere autenticación, redirige al login si no está autenticado
 */
function requireAuth()
{
    if (!isAuthenticated()) {
        redirect('login');
    }
}

/**
 * Requiere un rol específico, redirige si no tiene permisos
 * 
 * @param string|array $roles Rol o roles requeridos
 */
function requireRole($roles)
{
    requireAuth();

    if (!hasRole($roles)) {
        redirect('dashboard');
    }
}

/**
 * Obtiene el usuario actual de la sesión
 * 
 * @return array|null Datos del usuario o null
 */
function currentUser()
{
    if (!isAuthenticated()) {
        return null;
    }

    return [
        'id' => $_SESSION['user_id'] ?? null,
        'nombre' => $_SESSION['user_name'] ?? null,
        'email' => $_SESSION['user_email'] ?? null,
        'rol' => $_SESSION['user_role'] ?? null
    ];
}

/**
 * Escapa HTML para prevenir XSS
 * 
 * @param string $string Texto a escapar
 * @return string Texto escapado
 */
function e($string)
{
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitiza una cadena de texto
 * 
 * @param string $string Texto a sanitizar
 * @return string Texto sanitizado
 */
function sanitize($string)
{
    return trim(strip_tags($string ?? ''));
}

/**
 * Valida un email
 * 
 * @param string $email Email a validar
 * @return bool
 */
function isValidEmail($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Formatea una fecha
 * 
 * @param string $date Fecha a formatear
 * @param string $format Formato deseado (por defecto: d/m/Y H:i)
 * @return string Fecha formateada
 */
function formatDate($date, $format = 'd/m/Y H:i')
{
    if (empty($date)) {
        return '';
    }

    $timestamp = is_numeric($date) ? $date : strtotime($date);
    return date($format, $timestamp);
}

/**
 * Formatea un número como moneda
 * 
 * @param float $amount Cantidad
 * @param string $currency Símbolo de moneda
 * @return string Cantidad formateada
 */
function formatCurrency($amount, $currency = '$')
{
    return $currency . ' ' . number_format($amount, 2, ',', '.');
}

/**
 * Genera un token CSRF
 * 
 * @return string Token generado
 */
function generateCsrfToken()
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifica un token CSRF
 * 
 * @param string $token Token a verificar
 * @return bool
 */
function verifyCsrfToken($token)
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Genera un campo hidden con el token CSRF
 * 
 * @return string HTML del campo
 */
function csrfField()
{
    $token = generateCsrfToken();
    return '<input type="hidden" name="csrf_token" value="' . e($token) . '">';
}

/**
 * Muestra un mensaje flash y lo elimina de la sesión
 * 
 * @param string $key Clave del mensaje
 * @return string|null Mensaje o null
 */
function flash($key)
{
    if (isset($_SESSION['flash'][$key])) {
        $message = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $message;
    }
    return null;
}

/**
 * Establece un mensaje flash
 * 
 * @param string $key Clave del mensaje
 * @param string $message Mensaje
 */
function setFlash($key, $message)
{
    $_SESSION['flash'][$key] = $message;
}

/**
 * Verifica si existe un mensaje flash
 * 
 * @param string $key Clave del mensaje
 * @return bool
 */
function hasFlash($key)
{
    return isset($_SESSION['flash'][$key]);
}

/**
 * Obtiene un valor de $_GET de forma segura
 * 
 * @param string $key Clave
 * @param mixed $default Valor por defecto
 * @return mixed Valor o default
 */
function get($key, $default = null)
{
    return $_GET[$key] ?? $default;
}

/**
 * Obtiene un valor de $_POST de forma segura
 * 
 * @param string $key Clave
 * @param mixed $default Valor por defecto
 * @return mixed Valor o default
 */
function post($key, $default = null)
{
    return $_POST[$key] ?? $default;
}

/**
 * Obtiene un valor de $_REQUEST de forma segura
 * 
 * @param string $key Clave
 * @param mixed $default Valor por defecto
 * @return mixed Valor o default
 */
function request($key, $default = null)
{
    return $_REQUEST[$key] ?? $default;
}

/**
 * Debug - imprime información de depuración
 * Solo funciona si DEBUG_MODE está activo
 * 
 * @param mixed $data Datos a imprimir
 * @param bool $die Detener ejecución después
 */
function dd($data, $die = true)
{
    if (defined('DEBUG_MODE') && DEBUG_MODE) {
        echo '<pre style="background: #1a1a1a; color: #00ff00; padding: 20px; border-radius: 8px; font-family: monospace; margin: 20px;">';
        print_r($data);
        echo '</pre>';

        if ($die) {
            die();
        }
    }
}

/**
 * Registra un mensaje en el log
 * 
 * @param string $message Mensaje
 * @param string $level Nivel (info, warning, error)
 */
function logMessage($message, $level = 'info')
{
    $logFile = ROOT_PATH . '/logs/app.log';
    $logDir = dirname($logFile);

    if (!file_exists($logDir)) {
        mkdir($logDir, 0755, true);
    }

    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;

    file_put_contents($logFile, $logEntry, FILE_APPEND);
}

/**
 * Genera una cadena aleatoria
 * 
 * @param int $length Longitud
 * @return string Cadena aleatoria
 */
function randomString($length = 10)
{
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';

    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[random_int(0, $charactersLength - 1)];
    }

    return $randomString;
}

/**
 * Trunca un texto
 * 
 * @param string $text Texto
 * @param int $length Longitud máxima
 * @param string $suffix Sufijo (por defecto: ...)
 * @return string Texto truncado
 */
function truncate($text, $length = 100, $suffix = '...')
{
    if (strlen($text) <= $length) {
        return $text;
    }

    return substr($text, 0, $length) . $suffix;
}

/**
 * Calcula el tiempo transcurrido desde una fecha
 * 
 * @param string $datetime Fecha/hora
 * @return string Tiempo transcurrido en formato legible
 */
function timeAgo($datetime)
{
    $timestamp = is_numeric($datetime) ? $datetime : strtotime($datetime);
    $diff = time() - $timestamp;

    if ($diff < 60) {
        return 'Hace unos segundos';
    }

    if ($diff < 3600) {
        $mins = floor($diff / 60);
        return "Hace {$mins} " . ($mins == 1 ? 'minuto' : 'minutos');
    }

    if ($diff < 86400) {
        $hours = floor($diff / 3600);
        return "Hace {$hours} " . ($hours == 1 ? 'hora' : 'horas');
    }

    if ($diff < 604800) {
        $days = floor($diff / 86400);
        return "Hace {$days} " . ($days == 1 ? 'día' : 'días');
    }

    if ($diff < 2592000) {
        $weeks = floor($diff / 604800);
        return "Hace {$weeks} " . ($weeks == 1 ? 'semana' : 'semanas');
    }

    if ($diff < 31536000) {
        $months = floor($diff / 2592000);
        return "Hace {$months} " . ($months == 1 ? 'mes' : 'meses');
    }

    $years = floor($diff / 31536000);
    return "Hace {$years} " . ($years == 1 ? 'año' : 'años');
}
function registrarAcceso($userId, $rol, $ruta, $estado) {
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    $log = date('Y-m-d H:i:s') . " | Usuario: $userId | Rol: $rol | Ruta: $ruta | Estado: $estado\n";
    file_put_contents($logDir . '/accesos.log', $log, FILE_APPEND);
}
?>