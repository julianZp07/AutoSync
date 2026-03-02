<?php
/**
 * Archivo de configuración - AutoSync
 * Define constantes y configuraciones globales del sistema
 */

// Configuración de base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'autosync');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Configuración de la aplicación
define('APP_NAME', 'AutoSync');
define('APP_VERSION', '1.0.0');

// Detectar URL base automáticamente (siempre desde la raíz del proyecto)
$protocol   = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host       = $_SERVER['HTTP_HOST'] ?? 'localhost';
// ROOT_PATH apunta a la carpeta raíz del proyecto (dirname de /config)
// Calculamos la sub-carpeta relativa al document root del servidor
$doc_root   = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
$root_path  = str_replace('\\', '/', realpath(dirname(__DIR__)));
$sub_folder = str_replace($doc_root, '', $root_path);
define('APP_URL',  rtrim($protocol . '://' . $host . $sub_folder, '/'));
define('BASE_URL', APP_URL); // Alias

// URL para assets
define('ASSETS_URL', APP_URL . '/assets');

// Configuración de sesiones
define('SESSION_TIMEOUT', 1800); // 30 minutos en segundos
define('SESSION_NAME', 'autosync_session');

// Configuración de seguridad
define('PASSWORD_MIN_LENGTH', 8);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutos en segundos

// Configuración de timezone
date_default_timezone_set('America/Bogota');

// Configuración de errores (cambiar en producción)
if ($_SERVER['SERVER_NAME'] === 'localhost') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    define('DEBUG_MODE', true);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    define('DEBUG_MODE', false);
}

// Configuración de email (para recuperación de contraseña)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'noreply@autosync.com');
define('SMTP_PASS', '');
define('SMTP_FROM_NAME', 'AutoSync');
define('SMTP_FROM_EMAIL', 'noreply@autosync.com');

// Rutas del sistema
define('ROOT_PATH', dirname(__DIR__));
define('CONTROLLER_PATH', ROOT_PATH . '/controllers/');
define('MODEL_PATH', ROOT_PATH . '/models/');
define('VIEW_PATH', ROOT_PATH . '/views/');
define('UPLOAD_PATH', ROOT_PATH . '/uploads/');

// Crear directorios necesarios si no existen
$directories = [UPLOAD_PATH, UPLOAD_PATH . 'profile_photos/'];
foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Configuración de cookies seguras
session_name(SESSION_NAME);
session_set_cookie_params([
    'lifetime' => SESSION_TIMEOUT,
    'path'     => '/',
    'secure'   => false, // cambiar a true en producción con HTTPS
    'httponly' => true,  // HttpOnly - no accesible por JavaScript
    'samesite' => 'Strict' // SameSiteStrict
]);
?>