<?php
/**
 * Controlador CRUD de Clientes - AutoSync
 * Acceso:
 *   - list / get / create / update → admin, mecanico
 *   - getOwn / updateOwn          → cliente (sus propios datos)
 *   - delete                      → solo admin
 * Rutas: /controllers/cclientes.php?action=xxx
 */

if (!defined('MODEL_PATH')) {
    require_once dirname(__DIR__) . '/config/config.php';
}
require_once dirname(__DIR__) . '/includes/auth_middleware.php';
require_once MODEL_PATH . 'mclientes.php';
require_once MODEL_PATH . 'mlogs.php';

class cclientes
{
    private mclientes $model;
    private mlogs     $log;

    public function __construct()
    {
        $this->model = new mclientes();
        $this->log   = new mlogs();
    }

    // ────────────────────────────────────────────────────────────
    // READ - Listar todos (admin, mecánico)
    // ────────────────────────────────────────────────────────────
    public function list(): void
    {
        $user     = verificarAcceso(['admin', 'mecanico']);
        $clientes = $this->model->getAll();

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'LECTURA_CLIENTES', 'Listado completo de clientes consultado');

        echo json_encode(['success' => true, 'data' => $clientes, 'total' => count($clientes)]);
    }

    // ────────────────────────────────────────────────────────────
    // READ - Ver un cliente por ID (admin, mecánico)
    // ────────────────────────────────────────────────────────────
    public function get(): void
    {
        $user = verificarAcceso(['admin', 'mecanico']);
        $id   = (int)($_GET['id'] ?? 0);

        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID requerido']);
            return;
        }

        $cliente = $this->model->getById($id);

        if (!$cliente) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Cliente no encontrado']);
            return;
        }

        echo json_encode(['success' => true, 'data' => $cliente]);
    }

    // ────────────────────────────────────────────────────────────
    // READ - El cliente ve sus propios datos
    // GET ?action=getOwn
    // ────────────────────────────────────────────────────────────
    public function getOwn(): void
    {
        $user = verificarAcceso(['admin', 'mecanico', 'cliente']);

        // Para cliente: busca por email en tabla clientes
        $cliente = $this->model->getByDocumento(
            trim($_GET['documento'] ?? '')
        );

        // Si no pasan documento, buscamos todos los que le pertenecen por email
        if (!$cliente) {
            // Buscar por email del usuario logueado
            $cliente = $this->_findClienteByUserEmail($user['email']);
        }

        if (!$cliente) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'No se encontró su registro de cliente']);
            return;
        }

        // Si es cliente, verificar que el email coincide
        if ($user['rol'] === 'cliente' && $cliente['email'] !== $user['email']) {
            _logAccesoDenegado($user);
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
            return;
        }

        echo json_encode(['success' => true, 'data' => $cliente]);
    }

    private function _findClienteByUserEmail(string $email): array|false
    {
        if (empty($email)) return false;
        return $this->model->getByEmail($email) ?: false;
    }

    // ────────────────────────────────────────────────────────────
    // READ - Buscar clientes por nombre o documento (autocomplete)
    // GET ?action=search&q=texto
    // ────────────────────────────────────────────────────────────
    public function search(): void
    {
        verificarAcceso(['admin', 'mecanico']);
        $q = trim($_GET['q'] ?? '');
        if (strlen($q) < 2) {
            echo json_encode(['success' => true, 'data' => []]);
            return;
        }
        $resultados = $this->model->search($q);
        echo json_encode(['success' => true, 'data' => $resultados]);
    }

    // ────────────────────────────────────────────────────────────
    // CREATE - Crear cliente (admin, mecánico)
    // POST ?action=create
    // ────────────────────────────────────────────────────────────
    public function create(): void
    {
        $user = verificarAcceso(['admin', 'mecanico']);
        verificarMetodo('POST');

        $nombre           = htmlspecialchars(trim($_POST['nombre']           ?? ''), ENT_QUOTES, 'UTF-8');
        $apellido         = htmlspecialchars(trim($_POST['apellido']         ?? ''), ENT_QUOTES, 'UTF-8');
        $email            = trim($_POST['email']            ?? '');
        $telefono         = trim($_POST['telefono']         ?? '');
        $numero_documento = trim($_POST['numero_documento'] ?? '');
        $tipo_documento   = trim($_POST['tipo_documento']   ?? 'CC');
        $direccion        = htmlspecialchars(trim($_POST['direccion']        ?? ''), ENT_QUOTES, 'UTF-8');
        $ciudad           = htmlspecialchars(trim($_POST['ciudad']           ?? ''), ENT_QUOTES, 'UTF-8');

        if (empty($nombre) || empty($apellido) || empty($telefono) || empty($numero_documento)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Nombre, apellido, teléfono y número de documento son obligatorios']);
            return;
        }
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Email inválido']);
            return;
        }
        if ($this->model->documentoExists($numero_documento)) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Ya existe un cliente con ese número de documento']);
            return;
        }
        if (!empty($email) && $this->model->emailExists($email)) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Ya existe un cliente con ese email']);
            return;
        }

        $newId = $this->model->create([
            'nombre'           => $nombre,
            'apellido'         => $apellido,
            'email'            => $email ?: null,
            'telefono'         => $telefono,
            'numero_documento' => $numero_documento,
            'tipo_documento'   => $tipo_documento,
            'direccion'        => $direccion ?: null,
            'ciudad'           => $ciudad    ?: null,
        ]);

        if (!$newId) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al crear el cliente']);
            return;
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'CREAR_CLIENTE', "Cliente creado: $nombre $apellido, doc: $numero_documento (id: $newId)");

        echo json_encode(['success' => true, 'message' => 'Cliente registrado exitosamente', 'id' => $newId]);
    }

    // ────────────────────────────────────────────────────────────
    // UPDATE - Actualizar cliente (admin, mecánico)
    // POST ?action=update&id=X
    // ────────────────────────────────────────────────────────────
    public function update(): void
    {
        $user = verificarAcceso(['admin', 'mecanico']);
        verificarMetodo('POST');

        $id               = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $nombre           = htmlspecialchars(trim($_POST['nombre']           ?? ''), ENT_QUOTES, 'UTF-8');
        $apellido         = htmlspecialchars(trim($_POST['apellido']         ?? ''), ENT_QUOTES, 'UTF-8');
        $email            = trim($_POST['email']            ?? '');
        $telefono         = trim($_POST['telefono']         ?? '');
        $numero_documento = trim($_POST['numero_documento'] ?? '');
        $tipo_documento   = trim($_POST['tipo_documento']   ?? 'CC');

        if (!$id || empty($nombre) || empty($apellido) || empty($telefono)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
            return;
        }

        // Mecánico no puede cambiar estado del cliente
        $data = [
            'nombre'           => $nombre,
            'apellido'         => $apellido,
            'email'            => $email ?: null,
            'telefono'         => $telefono,
            'numero_documento' => $numero_documento,
            'tipo_documento'   => $tipo_documento,
            'direccion'        => htmlspecialchars(trim($_POST['direccion'] ?? ''), ENT_QUOTES, 'UTF-8') ?: null,
            'ciudad'           => htmlspecialchars(trim($_POST['ciudad']    ?? ''), ENT_QUOTES, 'UTF-8') ?: null,
            'estado'           => $user['rol'] === 'admin' ? trim($_POST['estado'] ?? 'activo') : 'activo',
        ];

        if ($this->model->documentoExists($numero_documento, $id)) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'El número de documento ya pertenece a otro cliente']);
            return;
        }

        $ok = $this->model->update($id, $data);

        if (!$ok) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al actualizar el cliente']);
            return;
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'ACTUALIZAR_CLIENTE', "Cliente id=$id actualizado por {$user['rol']}");

        echo json_encode(['success' => true, 'message' => 'Cliente actualizado exitosamente']);
    }

    // ────────────────────────────────────────────────────────────
    // DELETE - Eliminar cliente (solo admin)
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

        $cliente = $this->model->getById($id);
        if (!$cliente) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Cliente no encontrado']);
            return;
        }

        $ok = $this->model->delete($id);

        if (!$ok) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al eliminar el cliente']);
            return;
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'ELIMINAR_CLIENTE', "Cliente eliminado: {$cliente['nombre']} {$cliente['apellido']} (id: $id)");

        echo json_encode(['success' => true, 'message' => 'Cliente eliminado exitosamente']);
    }
}

// ── Enrutador ──
$controller = new cclientes();
$action     = $_GET['action'] ?? '';

switch ($action) {
    case 'list':     $controller->list();     break;
    case 'get':      $controller->get();      break;
    case 'getOwn':   $controller->getOwn();   break;
    case 'search':   $controller->search();   break;
    case 'create':   $controller->create();   break;
    case 'update':   $controller->update();   break;
    case 'delete':   $controller->delete();   break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Acción no reconocida']);
}
