<?php
/**
 * Controlador CRUD de Usuarios - AutoSync
 * Acceso: Solo ADMIN
 * Rutas: /controllers/cusers.php?action=xxx
 */

if (!defined('MODEL_PATH')) {
    require_once dirname(__DIR__) . '/config/config.php';
}
require_once dirname(__DIR__) . '/includes/auth_middleware.php';
require_once MODEL_PATH . 'musers.php';
require_once MODEL_PATH . 'mlogs.php';

class cusers
{
    private musers $model;
    private mlogs  $log;

    public function __construct()
    {
        $this->model = new musers();
        $this->log   = new mlogs();
    }

    // ────────────────────────────────────────────────────────────
    // READ - Listar todos los usuarios
    // GET ?action=list
    // ────────────────────────────────────────────────────────────
    public function list(): void
    {
        $user = verificarAcceso(['admin']);

        $usuarios = $this->model->getAll();

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'LECTURA_USUARIOS', 'Listado completo de usuarios consultado');

        echo json_encode(['success' => true, 'data' => $usuarios, 'total' => count($usuarios)]);
    }

    // ────────────────────────────────────────────────────────────
    // READ - Ver un usuario por ID
    // GET ?action=get&id=X
    // ────────────────────────────────────────────────────────────
    public function get(): void
    {
        $user = verificarAcceso(['admin']);
        $id   = (int)($_GET['id'] ?? 0);

        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID de usuario requerido']);
            return;
        }

        $usuario = $this->model->getById($id);

        if (!$usuario) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Usuario no encontrado']);
            return;
        }

        echo json_encode(['success' => true, 'data' => $usuario]);
    }

    // ────────────────────────────────────────────────────────────
    // READ - Ver propio perfil (cualquier rol)
    // GET ?action=profile
    // ────────────────────────────────────────────────────────────
    public function profile(): void
    {
        $user    = verificarAcceso(['admin', 'mecanico', 'cliente']);
        $usuario = $this->model->getById($user['id']);

        if (!$usuario) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Perfil no encontrado']);
            return;
        }

        echo json_encode(['success' => true, 'data' => $usuario]);
    }

    // ────────────────────────────────────────────────────────────
    // READ - Buscar usuarios por nombre y rol (admin)
    // GET ?action=search&q=texto&rol=mecanico
    // ────────────────────────────────────────────────────────────
    public function search(): void
    {
        verificarAcceso(['admin']);
        $q   = trim($_GET['q']   ?? '');
        $rol = trim($_GET['rol'] ?? '');

        if (strlen($q) < 2) {
            echo json_encode(['success' => true, 'data' => []]);
            return;
        }

        $resultados = $this->model->search($q, $rol ?: null);
        echo json_encode(['success' => true, 'data' => $resultados]);
    }

    // ────────────────────────────────────────────────────────────
    // READ - Listar mecánicos activos (para selectores)
    // GET ?action=mecanicos
    // ────────────────────────────────────────────────────────────
    public function mecanicos(): void
    {
        verificarAcceso(['admin']);
        $mecanicos = $this->model->getMecanicos();
        echo json_encode(['success' => true, 'data' => $mecanicos]);
    }

    // ────────────────────────────────────────────────────────────
    // CREATE - Crear nuevo usuario
    // POST ?action=create
    // ────────────────────────────────────────────────────────────
    public function create(): void
    {
        $user = verificarAcceso(['admin']);
        verificarMetodo('POST');

        $nombre   = htmlspecialchars(trim($_POST['nombre']   ?? ''), ENT_QUOTES, 'UTF-8');
        $email    = trim($_POST['email']    ?? '');
        $password = trim($_POST['password'] ?? '');
        $rol      = trim($_POST['rol']      ?? 'cliente');
        $estado   = trim($_POST['estado']   ?? 'activo');
        $telefono = trim($_POST['telefono'] ?? '');

        // Validaciones
        if (empty($nombre) || empty($email) || empty($password)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Nombre, email y contraseña son obligatorios']);
            return;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Email inválido']);
            return;
        }
        if (strlen($password) < PASSWORD_MIN_LENGTH) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'La contraseña debe tener al menos ' . PASSWORD_MIN_LENGTH . ' caracteres']);
            return;
        }
        if (!in_array($rol, ['admin', 'mecanico', 'cliente'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Rol inválido']);
            return;
        }
        if ($this->model->emailExists($email)) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'El email ya está registrado']);
            return;
        }

        $newId = $this->model->create([
            'nombre'   => $nombre,
            'email'    => $email,
            'password' => $password,
            'rol'      => $rol,
            'estado'   => $estado,
            'telefono' => $telefono,
        ]);

        if (!$newId) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al crear el usuario']);
            return;
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'CREAR_USUARIO', "Usuario creado: $email (rol: $rol, id: $newId)");

        echo json_encode(['success' => true, 'message' => 'Usuario creado exitosamente', 'id' => $newId]);
    }

    // ────────────────────────────────────────────────────────────
    // UPDATE - Actualizar usuario (admin)
    // POST ?action=update&id=X
    // ────────────────────────────────────────────────────────────
    public function update(): void
    {
        $user = verificarAcceso(['admin']);
        verificarMetodo('POST');

        $id     = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $nombre = htmlspecialchars(trim($_POST['nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
        $email  = trim($_POST['email']  ?? '');
        $rol    = trim($_POST['rol']    ?? '');
        $estado = trim($_POST['estado'] ?? '');

        if (!$id || empty($nombre) || empty($email) || empty($rol) || empty($estado)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Todos los campos son obligatorios']);
            return;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Email inválido']);
            return;
        }
        if ($this->model->emailExists($email, $id)) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'El email ya está en uso']);
            return;
        }

        $ok = $this->model->update($id, [
            'nombre'   => $nombre,
            'email'    => $email,
            'rol'      => $rol,
            'estado'   => $estado,
            'telefono' => trim($_POST['telefono'] ?? ''),
        ]);

        if (!$ok) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al actualizar el usuario']);
            return;
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'ACTUALIZAR_USUARIO', "Usuario id=$id actualizado (rol: $rol, estado: $estado)");

        echo json_encode(['success' => true, 'message' => 'Usuario actualizado exitosamente']);
    }

    // ────────────────────────────────────────────────────────────
    // UPDATE - Actualizar propio perfil (cualquier rol)
    // POST ?action=updateProfile
    // ────────────────────────────────────────────────────────────
    public function updateProfile(): void
    {
        $user = verificarAcceso(['admin', 'mecanico', 'cliente']);
        verificarMetodo('POST');

        $nombre   = htmlspecialchars(trim($_POST['nombre']   ?? ''), ENT_QUOTES, 'UTF-8');
        $telefono = trim($_POST['telefono'] ?? '');

        if (empty($nombre)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'El nombre es obligatorio']);
            return;
        }

        $ok = $this->model->updateOwnProfile($user['id'], ['nombre' => $nombre, 'telefono' => $telefono]);

        if (!$ok) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al actualizar el perfil']);
            return;
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'ACTUALIZAR_PERFIL', 'Usuario actualizó su propio perfil');

        echo json_encode(['success' => true, 'message' => 'Perfil actualizado exitosamente']);
    }

    // ────────────────────────────────────────────────────────────
    // UPDATE - Cambiar contraseña propia (cualquier rol)
    // POST ?action=changePassword
    // ────────────────────────────────────────────────────────────
    public function changePassword(): void
    {
        $user    = verificarAcceso(['admin', 'mecanico', 'cliente']);
        verificarMetodo('POST');

        $nueva   = trim($_POST['password_nueva']    ?? '');
        $confirma= trim($_POST['password_confirma'] ?? '');

        if (strlen($nueva) < PASSWORD_MIN_LENGTH) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'La contraseña debe tener al menos ' . PASSWORD_MIN_LENGTH . ' caracteres']);
            return;
        }
        if ($nueva !== $confirma) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Las contraseñas no coinciden']);
            return;
        }

        $ok = $this->model->updatePassword($user['id'], $nueva);

        if (!$ok) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al cambiar la contraseña']);
            return;
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'CAMBIO_PASSWORD', 'Usuario cambió su propia contraseña');

        echo json_encode(['success' => true, 'message' => 'Contraseña actualizada exitosamente']);
    }

    // ────────────────────────────────────────────────────────────
    // DELETE - Eliminar usuario (admin)
    // POST ?action=delete&id=X
    // ────────────────────────────────────────────────────────────
    public function delete(): void
    {
        $user = verificarAcceso(['admin']);
        verificarMetodo('POST');

        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID requerido']);
            return;
        }
        // Proteger: admin no puede eliminarse a sí mismo
        if ($id === (int)$user['id']) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'No puede eliminar su propia cuenta']);
            return;
        }

        $objetivo = $this->model->getById($id);
        if (!$objetivo) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Usuario no encontrado']);
            return;
        }

        $ok = $this->model->delete($id);

        if (!$ok) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al eliminar el usuario']);
            return;
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'ELIMINAR_USUARIO', "Usuario eliminado: {$objetivo['email']} (id: $id, rol: {$objetivo['rol']})");

        echo json_encode(['success' => true, 'message' => 'Usuario eliminado exitosamente']);
    }
}

// ── Enrutador ──
$controller = new cusers();
$action     = $_GET['action'] ?? '';

switch ($action) {
    case 'list':            $controller->list();            break;
    case 'get':             $controller->get();             break;
    case 'profile':         $controller->profile();         break;
    case 'search':          $controller->search();          break;
    case 'mecanicos':       $controller->mecanicos();       break;
    case 'create':          $controller->create();          break;
    case 'update':          $controller->update();          break;
    case 'updateProfile':   $controller->updateProfile();   break;
    case 'changePassword':  $controller->changePassword();  break;
    case 'delete':          $controller->delete();          break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Acción no reconocida']);
}