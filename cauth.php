<?php
/**
 * Controlador de Autenticación - AutoSync
 */

// Cargar configuración
if (!defined('MODEL_PATH')) {
    require_once dirname(__DIR__) . '/config/config.php';
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Headers JSON
header('Content-Type: application/json; charset=utf-8');

class cauth
{
    private $userModel;

    public function __construct()
    {
        require_once MODEL_PATH . 'mauth.php';
        $this->userModel = new mauth();
    }

    public function login()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Método no permitido']);
                return;
            }

            $email    = trim($_POST['email']    ?? '');
            $password = trim($_POST['password'] ?? '');

            if (empty($email) || empty($password)) {
                echo json_encode(['success' => false, 'message' => 'Complete todos los campos']);
                return;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'message' => 'Email inválido']);
                return;
            }

            $user = $this->userModel->authenticate($email, $password);

            if ($user) {
                $_SESSION['user_id']       = $user['id'];
                $_SESSION['user_name']     = $user['nombre'];
                $_SESSION['user_email']    = $user['email'];
                $_SESSION['user_role']     = $user['rol'];
                $_SESSION['last_activity'] = time();

                // Actualizar último acceso en BD
                $this->userModel->updateUltimoAcceso($user['id']);
    
                require_once MODEL_PATH . 'mlogs.php';
                $log = new mlogs();
                $log->registrar(
                    $user['id'],
                    $user['email'],
                    $user['rol'],
                    'LOGIN',
                    'Inicio de sesión exitoso'
                );

                echo json_encode([
                    'success' => true,
                    'message' => 'Login exitoso',
                    'user'    => [
                        'id'     => $user['id'],
                        'nombre' => $user['nombre'],
                        'email'  => $user['email'],
                        'rol'    => $user['rol']
                    ]
                ]);

            } else {
                require_once MODEL_PATH . 'mlogs.php';
                $log = new mlogs();
                $log->registrar(
                    null,
                    $email,
                    'desconocido',
                    'LOGIN_FALLIDO',
                    'Intento de acceso con credenciales incorrectas'
                );
                echo json_encode(['success' => false, 'message' => 'Credenciales incorrectas']);
            }

        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    public function logout()
    {
        session_unset();
        session_destroy();
        header('Location: /proyectoautosync/');
        exit();
    }

    public function checkSession()
    {
        if (isset($_SESSION['user_id'])) {
            if (isset($_SESSION['last_activity'])) {
                $inactivo = time() - $_SESSION['last_activity'];
                if ($inactivo > SESSION_TIMEOUT) {
                    session_unset();
                    session_destroy();
                    http_response_code(401);
                    echo json_encode(['success' => false, 'message' => 'Sesion expirada']);
                    return;
                }
            }
            $_SESSION['last_activity'] = time();
            echo json_encode([
                'success' => true,
                'user'    => [
                    'id'     => $_SESSION['user_id'],
                    'nombre' => $_SESSION['user_name'],
                    'email'  => $_SESSION['user_email'],
                    'rol'    => $_SESSION['user_role']
                ]
            ]);
        } else {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Sin sesion']);
        }
    }

    public function requestPasswordReset()
    {
        $email = trim($_POST['email'] ?? '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Email inválido']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Si el correo existe, recibirás instrucciones']);
    }

    public function register()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Método no permitido']);
                return;
            }

            $nombre           = htmlspecialchars(trim($_POST['nombre']           ?? ''), ENT_QUOTES, 'UTF-8');
            $email            = trim($_POST['email']            ?? '');
            $telefono         = trim($_POST['telefono']         ?? '');
            $password         = trim($_POST['password']         ?? '');
            $password_confirm = trim($_POST['password_confirm'] ?? '');

            if (empty($nombre) || empty($email) || empty($password)) {
                echo json_encode(['success' => false, 'message' => 'Complete los campos obligatorios']);
                return;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'message' => 'Email inválido']);
                return;
            }

            if (strlen($password) < 6) {
                echo json_encode(['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres']);
                return;
            }

            if ($password !== $password_confirm) {
                echo json_encode(['success' => false, 'message' => 'Las contraseñas no coinciden']);
                return;
            }

            if ($this->userModel->emailExists($email)) {
                echo json_encode(['success' => false, 'message' => 'Este email ya está registrado']);
                return;
            }

            $userData = [
                'nombre'   => $nombre,
                'email'    => $email,
                'telefono' => $telefono,
                'password' => $password,
                'rol'      => 'cliente',
                'estado'   => 'activo'
            ];

            $userId = $this->userModel->create($userData);

            if ($userId) {
                // Crear automáticamente registro en tabla clientes
                try {
                    require_once MODEL_PATH . 'mclientes.php';
                    $clienteModel = new mclientes();
                    $partes   = explode(' ', $nombre, 2);
                    $clienteModel->create([
                        'nombre'           => $partes[0],
                        'apellido'         => $partes[1] ?? '',
                        'email'            => $email,
                        'telefono'         => $telefono ?: null,
                        'numero_documento' => '000000000',
                        'estado'           => 'activo',
                    ]);
                } catch (Exception $eCliente) {
                    error_log('Error al crear cliente para usuario ' . $userId . ': ' . $eCliente->getMessage());
                }

                echo json_encode([
                    'success' => true,
                    'message' => 'Usuario registrado exitosamente',
                    'user_id' => $userId
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error al crear el usuario']);
            }

        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
}

// Ejecutar
$controller = new cauth();
$action     = $_GET['action'] ?? '';

switch ($action) {
    case 'login':    $controller->login();                break;
    case 'logout':   $controller->logout();               break;
    case 'check':    $controller->checkSession();         break;
    case 'reset':    $controller->requestPasswordReset(); break;
    case 'register': $controller->register();             break;
    default:
        echo json_encode(['success' => false, 'message' => 'Acción inválida']);
        break;
}