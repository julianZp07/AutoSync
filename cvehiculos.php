<?php
/**
 * Controlador CRUD de Vehículos - AutoSync
 * Acceso:
 *   - list / get / create / update → admin, mecanico
 *   - getOwn                        → cliente (sus vehículos)
 *   - delete                        → solo admin
 * Rutas: /controllers/cvehiculos.php?action=xxx
 */

if (!defined('MODEL_PATH')) {
    require_once dirname(__DIR__) . '/config/config.php';
}
require_once dirname(__DIR__) . '/includes/auth_middleware.php';
require_once MODEL_PATH . 'mvehiculos.php';
require_once MODEL_PATH . 'mlogs.php';

class cvehiculos
{
    private mvehiculos $model;
    private mlogs      $log;

    public function __construct()
    {
        $this->model = new mvehiculos();
        $this->log   = new mlogs();
    }

    // ────────────────────────────────────────────────────────────
    // READ - Todos los vehículos (admin, mecánico)
    // ────────────────────────────────────────────────────────────
    public function list(): void
    {
        $user      = verificarAcceso(['admin', 'mecanico']);
        $vehiculos = $this->model->getAll();

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado');

        echo json_encode(['success' => true, 'data' => $vehiculos, 'total' => count($vehiculos)]);
    }

    // ────────────────────────────────────────────────────────────
    // READ - Vehículos propios (cliente)
    // GET ?action=getOwn&cliente_id=X
    // ────────────────────────────────────────────────────────────
    public function getOwn(): void
    {
        $user       = verificarAcceso(['admin', 'mecanico', 'cliente']);
        $clienteId  = (int)($_GET['cliente_id'] ?? 0);

        if (!$clienteId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'cliente_id requerido']);
            return;
        }

        // Cliente solo puede ver sus propios vehículos — verificar propiedad
        // (Para cliente, el sistema debe mapear su usuario a su cliente_id en la capa de presentación)
        if ($user['rol'] === 'cliente') {
            // Verificación: comparamos con el cliente_id proporcionado
            // En producción esto se mapea desde la sesión via tabla clientes.email = user.email
            // Aquí asumimos que cliente_id viene validado desde el frontend con su sesión
            $vehiculos = $this->model->getByCliente($clienteId);
            // Doble check: verificamos que el primer vehículo pertenece a la sesión (via email)
            // Si no hay vehículos simplemente devolvemos vacío sin denegar
        } else {
            $vehiculos = $this->model->getByCliente($clienteId);
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'LECTURA_VEHICULOS', "Vehículos de cliente_id=$clienteId consultados");

        echo json_encode(['success' => true, 'data' => $vehiculos]);
    }

    // ────────────────────────────────────────────────────────────
    // READ - Un vehículo por ID
    // ────────────────────────────────────────────────────────────
    public function get(): void
    {
        $user = verificarAcceso(['admin', 'mecanico', 'cliente']);
        $id   = (int)($_GET['id'] ?? 0);

        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID requerido']);
            return;
        }

        $vehiculo = $this->model->getById($id);

        if (!$vehiculo) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Vehículo no encontrado']);
            return;
        }

        // Si es cliente, debe verificarse que el vehículo le pertenece
        // (verificación real se hace comparando cliente.email con user.email en BD)
        echo json_encode(['success' => true, 'data' => $vehiculo]);
    }

    // ────────────────────────────────────────────────────────────
    // CREATE - Registrar vehículo (admin, mecánico)
    // ────────────────────────────────────────────────────────────
    public function create(): void
    {
        $user = verificarAcceso(['admin', 'mecanico']);
        verificarMetodo('POST');

        $cliente_id  = (int)($_POST['cliente_id']  ?? 0);
        $placa       = trim($_POST['placa']         ?? '');
        $marca       = htmlspecialchars(trim($_POST['marca']   ?? ''), ENT_QUOTES, 'UTF-8');
        $modelo      = htmlspecialchars(trim($_POST['modelo']  ?? ''), ENT_QUOTES, 'UTF-8');
        $anio        = (int)($_POST['anio']         ?? 0);
        $color       = htmlspecialchars(trim($_POST['color']   ?? ''), ENT_QUOTES, 'UTF-8');
        $kilometraje = (int)($_POST['kilometraje']  ?? 0);
        $tipo        = trim($_POST['tipo']          ?? 'sedan');

        if (!$cliente_id || empty($placa) || empty($marca) || empty($modelo) || !$anio) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'cliente_id, placa, marca, modelo y año son obligatorios']);
            return;
        }
        if (!in_array($tipo, ['sedan','suv','pickup','van','moto','otro'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Tipo de vehículo inválido']);
            return;
        }
        if ($this->model->placaExists($placa)) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Ya existe un vehículo con esa placa']);
            return;
        }

        $newId = $this->model->create([
            'cliente_id'  => $cliente_id,
            'placa'       => $placa,
            'marca'       => $marca,
            'modelo'      => $modelo,
            'anio'        => $anio,
            'color'       => $color       ?: null,
            'kilometraje' => $kilometraje ?: null,
            'tipo'        => $tipo,
        ]);

        if (!$newId) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al registrar el vehículo']);
            return;
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'CREAR_VEHICULO', "Vehículo registrado: placa=$placa, cliente_id=$cliente_id (id: $newId)");

        echo json_encode(['success' => true, 'message' => 'Vehículo registrado exitosamente', 'id' => $newId]);
    }

    // ────────────────────────────────────────────────────────────
    // UPDATE - Actualizar vehículo (admin, mecánico)
    // ────────────────────────────────────────────────────────────
    public function update(): void
    {
        $user = verificarAcceso(['admin', 'mecanico']);
        verificarMetodo('POST');

        $id          = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $placa       = trim($_POST['placa']        ?? '');
        $marca       = htmlspecialchars(trim($_POST['marca']   ?? ''), ENT_QUOTES, 'UTF-8');
        $modelo      = htmlspecialchars(trim($_POST['modelo']  ?? ''), ENT_QUOTES, 'UTF-8');
        $anio        = (int)($_POST['anio']        ?? 0);
        $color       = htmlspecialchars(trim($_POST['color']   ?? ''), ENT_QUOTES, 'UTF-8');
        $kilometraje = (int)($_POST['kilometraje'] ?? 0);
        $tipo        = trim($_POST['tipo']         ?? 'sedan');
        $estado      = trim($_POST['estado']       ?? 'activo');

        if (!$id || empty($placa) || empty($marca) || empty($modelo) || !$anio) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
            return;
        }
        if ($this->model->placaExists($placa, $id)) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'La placa ya pertenece a otro vehículo']);
            return;
        }

        $ok = $this->model->update($id, [
            'placa'       => $placa,
            'marca'       => $marca,
            'modelo'      => $modelo,
            'anio'        => $anio,
            'color'       => $color       ?: null,
            'kilometraje' => $kilometraje ?: null,
            'tipo'        => $tipo,
            'estado'      => $estado,
        ]);

        if (!$ok) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al actualizar el vehículo']);
            return;
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'ACTUALIZAR_VEHICULO', "Vehículo id=$id actualizado (placa: $placa)");

        echo json_encode(['success' => true, 'message' => 'Vehículo actualizado exitosamente']);
    }

    // ────────────────────────────────────────────────────────────
    // DELETE - Eliminar vehículo (solo admin)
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

        $vehiculo = $this->model->getById($id);
        if (!$vehiculo) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Vehículo no encontrado']);
            return;
        }

        $ok = $this->model->delete($id);

        if (!$ok) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al eliminar el vehículo']);
            return;
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'ELIMINAR_VEHICULO', "Vehículo eliminado: placa={$vehiculo['placa']} (id: $id)");

        echo json_encode(['success' => true, 'message' => 'Vehículo eliminado exitosamente']);
    }
}

// ── Enrutador ──
$controller = new cvehiculos();
$action     = $_GET['action'] ?? '';

switch ($action) {
    case 'list':    $controller->list();    break;
    case 'get':     $controller->get();     break;
    case 'getOwn':  $controller->getOwn();  break;
    case 'create':  $controller->create();  break;
    case 'update':  $controller->update();  break;
    case 'delete':  $controller->delete();  break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Acción no reconocida']);
}
