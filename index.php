<?php
/**
 * AutoSync - Punto de Entrada Principal
 * Sistema de 4 roles: Administrador, Mecánico, Cliente y ClienteNew
 */

// Cargar configuración
require_once __DIR__ . '/config/config.php';

// Iniciar sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar expiración de sesión
if (isset($_SESSION['last_activity'])) {
    if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        header('Location: ' . url('login'));
        exit();
    }
    $_SESSION['last_activity'] = time();
}

// Cargar funciones auxiliares
require_once __DIR__ . '/includes/functions.php';

// Autoload de clases
spl_autoload_register(function ($class) {
    $paths = [
        CONTROLLER_PATH . $class . '.php',
        MODEL_PATH . $class . '.php'
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// Obtener la URL solicitada
$request_uri = $_SERVER['REQUEST_URI'];
$script_name = dirname($_SERVER['SCRIPT_NAME']);

if ($script_name !== '/') {
    $request_uri = str_replace($script_name, '', $request_uri);
}

$request_uri = strtok($request_uri, '?');
$request_uri = trim($request_uri, '/');

if (empty($request_uri)) {
    $request_uri = 'home';
}

// Sistema de routing
$routes = [
    'home' => function () {
        if (!isset($_SESSION['user_id'])) {
            require_once VIEW_PATH . 'login.php';
        } else {
            switch ($_SESSION['user_role']) {
                case 'admin':
                    header('Location: ' . url('admin/dashboard'));
                    break;
                case 'mecanico':
                    header('Location: ' . url('mecanico/dashboard'));
                    break;
                case 'clientenew':
                    header('Location: ' . url('clientenew/dashboard'));
                    break;
                default:
                    header('Location: ' . url('cliente/dashboard'));
                    break;
            }
            exit();
        }
    },

    'login' => function () {
        if (isset($_SESSION['user_id'])) {
            switch ($_SESSION['user_role']) {
                case 'admin':
                    header('Location: ' . url('admin/dashboard'));
                    break;
                case 'mecanico':
                    header('Location: ' . url('mecanico/dashboard'));
                    break;
                case 'clientenew':
                    header('Location: ' . url('clientenew/dashboard'));
                    break;
                default:
                    header('Location: ' . url('cliente/dashboard'));
                    break;
            }
            exit();
        }
        require_once VIEW_PATH . 'login.php';
    },

    'register' => function () {
        if (isset($_SESSION['user_id'])) {
            header('Location: ' . url('dashboard'));
            exit();
        }
        require_once VIEW_PATH . 'register.php';
    },

    // ── Dashboards ──
    'admin/dashboard' => function () {
        if (!isset($_SESSION['user_id'])) { header('Location: ' . url('login')); exit(); }
        require_once VIEW_PATH . 'dashboardadmin.php';
    },

    'mecanico/dashboard' => function () {
        if (!isset($_SESSION['user_id'])) { header('Location: ' . url('login')); exit(); }
        require_once VIEW_PATH . 'dashboardmecanico.php';
    },

    'cliente/dashboard' => function () {
        if (!isset($_SESSION['user_id'])) { header('Location: ' . url('login')); exit(); }
        require_once VIEW_PATH . 'dashboardcliente.php';
    },

    'clientenew/dashboard' => function () {
        if (!isset($_SESSION['user_id'])) { header('Location: ' . url('login')); exit(); }
        require_once VIEW_PATH . 'dashboardcliente.php';
    },

    'dashboard' => function () {
        if (!isset($_SESSION['user_id'])) { header('Location: ' . url('login')); exit(); }
        switch ($_SESSION['user_role']) {
            case 'admin':    header('Location: ' . url('admin/dashboard'));    break;
            case 'mecanico': header('Location: ' . url('mecanico/dashboard')); break;
            case 'clientenew': header('Location: ' . url('clientenew/dashboard')); break;
            default:         header('Location: ' . url('cliente/dashboard'));  break;
        }
        exit();
    },

    // ── CRUD Admin ──
    'admin/usuarios' => function () {
        if (!isset($_SESSION['user_id'])) { header('Location: ' . url('login')); exit(); }
        require_once VIEW_PATH . 'crud/usuarios.php';
    },

    'admin/vehiculos' => function () {
        if (!isset($_SESSION['user_id'])) { header('Location: ' . url('login')); exit(); }
        require_once VIEW_PATH . 'crud/vehiculos.php';
    },

    'admin/citas' => function () {
        if (!isset($_SESSION['user_id'])) { header('Location: ' . url('login')); exit(); }
        require_once VIEW_PATH . 'crud/citas.php';
    },

    'admin/ordenes' => function () {
        if (!isset($_SESSION['user_id'])) { header('Location: ' . url('login')); exit(); }
        require_once VIEW_PATH . 'crud/ordenes.php';
    },

    'admin/clientes' => function () {
        if (!isset($_SESSION['user_id'])) { header('Location: ' . url('login')); exit(); }
        require_once VIEW_PATH . 'crud/clientes.php';
    },

    'admin/logs' => function () {
        if (!isset($_SESSION['user_id'])) { header('Location: ' . url('login')); exit(); }
        require_once VIEW_PATH . 'crud/logs.php';
    },

    'admin/reportes' => function () {
    if (!isset($_SESSION['user_id'])) { header('Location: ' . url('login')); exit(); }
    if ($_SESSION['user_role'] !== 'admin') { header('Location: ' . url('login')); exit(); }
    require_once VIEW_PATH . 'crud/reportes.php';
    },

    // ── CRUD Mecánico ──
    'mecanico/citas' => function () {
        if (!isset($_SESSION['user_id'])) { header('Location: ' . url('login')); exit(); }
        require_once VIEW_PATH . 'crud/citas.php';
    },

    'mecanico/ordenes' => function () {
        if (!isset($_SESSION['user_id'])) { header('Location: ' . url('login')); exit(); }
        require_once VIEW_PATH . 'crud/ordenes.php';
    },

    'mecanico/vehiculos' => function () {
        if (!isset($_SESSION['user_id'])) { header('Location: ' . url('login')); exit(); }
        require_once VIEW_PATH . 'crud/vehiculos.php';
    },

    // ── CRUD Cliente ──
    'cliente/citas' => function () {
        if (!isset($_SESSION['user_id'])) { header('Location: ' . url('login')); exit(); }
        require_once VIEW_PATH . 'crud/citas.php';
    },

    'cliente/vehiculos' => function () {
        if (!isset($_SESSION['user_id'])) { header('Location: ' . url('login')); exit(); }
        require_once VIEW_PATH . 'crud/vehiculos.php';
    },

    'cliente/perfil' => function () {
        if (!isset($_SESSION['user_id'])) { header('Location: ' . url('login')); exit(); }
        require_once VIEW_PATH . 'crud/usuarios.php';
    },

    // ── Logout ──
    'logout' => function () {
        session_unset();
        session_destroy();
        header('Location: ' . url('login'));
        exit();
    },

    'install' => function () {
        if (file_exists(__DIR__ . '/install.php')) {
            require_once __DIR__ . '/install.php';
        } else {
            http_response_code(404);
            echo 'Instalador no encontrado';
        }
    }
];

// Ejecutar la ruta correspondiente
if (isset($routes[$request_uri])) {
    $routes[$request_uri]();
} else {
    if (strpos($request_uri, 'controllers/') === 0) {
        return;
    }

    if (!isset($_SESSION['user_id'])) {
        require_once VIEW_PATH . 'login.php';
    } else {
        http_response_code(404);
        echo '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Página no encontrada</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(135deg, #1a365d 0%, #2d3748 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 2rem;
            text-align: center;
        }
        .container { max-width: 500px; }
        .logo { margin-bottom: 1.5rem; animation: bounce 2s infinite; }
        .logo img { max-width: 120px; height: auto; filter: drop-shadow(0 4px 12px rgba(0,0,0,0.3)); }
        h1 {
            font-size: 6rem; margin: 0;
            background: linear-gradient(135deg, #e53e3e, #dd6b20);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        h2 { font-size: 2rem; margin: 1rem 0; font-weight: 600; }
        p { font-size: 1.2rem; opacity: 0.9; margin-bottom: 2rem; line-height: 1.6; }
        a {
            display: inline-block; padding: 1rem 2rem;
            background: linear-gradient(135deg, #e53e3e 0%, #dd6b20 100%);
            color: white; text-decoration: none; border-radius: 8px;
            font-weight: 600; transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(229,62,62,0.4);
        }
        a:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(229,62,62,0.6); }
        .error-code {
            display: inline-block; padding: 0.5rem 1rem;
            background: rgba(255,255,255,0.1); border-radius: 6px;
            font-family: monospace; margin-top: 1rem; font-size: 0.875rem;
        }
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <img src="' . url('imgs/logo.png') . '" alt="AutoSync Logo">
        </div>
        <h1>404</h1>
        <h2>Página no encontrada</h2>
        <p>La página que buscas no existe o ha sido movida.</p>
        <a href="' . url('') . '">Volver al inicio</a>
        <div class="error-code">Error: Ruta no encontrada</div>
    </div>
</body>
</html>';
    }
}
?>