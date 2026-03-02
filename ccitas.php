<?php
/**
 * Controlador CRUD de Citas - AutoSync
 * Acceso:
 *   - list                  → admin, mecanico (todas / asignadas)
 *   - getOwn                → cliente (sus citas)
 *   - get                   → admin, mecanico, cliente (con verificación)
 *   - create                → admin, mecanico, cliente
 *   - update                → admin, mecanico
 *   - cancel (estado)       → admin, mecanico, cliente (solo propias y pendientes)
 *   - asignar               → solo admin
 *   - delete                → solo admin
 * Rutas: /controllers/ccitas.php?action=xxx
 */

if (!defined('MODEL_PATH')) {
    require_once dirname(__DIR__) . '/config/config.php';
}
require_once dirname(__DIR__) . '/includes/auth_middleware.php';
require_once MODEL_PATH . 'mcitas.php';
require_once MODEL_PATH . 'mlogs.php';

class ccitas
{
    private mcitas $model;
    private mlogs  $log;

    public function __construct()
    {
        $this->model = new mcitas();
        $this->log   = new mlogs();
    }

    // ────────────────────────────────────────────────────────────
    // READ - Listar todas las citas
    // Admin: todas | Mecánico: solo las asignadas a él
    // ────────────────────────────────────────────────────────────
    public function list(): void
    {
        $user = verificarAcceso(['admin', 'mecanico']);

        if ($user['rol'] === 'admin') {
            $citas = $this->model->getAll();
        } else {
            // Mecánico solo ve sus citas asignadas
            $citas = $this->model->getByMecanico($user['id']);
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'LECTURA_CITAS', 'Listado de citas consultado');

        echo json_encode(['success' => true, 'data' => $citas, 'total' => count($citas)]);
    }

    // ────────────────────────────────────────────────────────────
    // READ - Citas propias del cliente
    // GET ?action=getOwn&cliente_id=X
    // ────────────────────────────────────────────────────────────
    public function getOwn(): void
    {
        $user      = verificarAcceso(['admin', 'mecanico', 'cliente']);
        $clienteId = (int)($_GET['cliente_id'] ?? 0);

        if (!$clienteId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'cliente_id requerido']);
            return;
        }

        $citas = $this->model->getByCliente($clienteId);

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'LECTURA_CITAS', "Citas del cliente_id=$clienteId consultadas");

        echo json_encode(['success' => true, 'data' => $citas]);
    }

    // ────────────────────────────────────────────────────────────
    // READ - Una cita por ID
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

        $cita = $this->model->getById($id);

        if (!$cita) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Cita no encontrada']);
            return;
        }

        // Mecánico solo puede ver citas asignadas a él
        if ($user['rol'] === 'mecanico' && (int)$cita['usuario_asignado'] !== (int)$user['id']) {
            _logAccesoDenegado($user);
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acceso denegado. Esta cita no está asignada a usted.']);
            return;
        }

        echo json_encode(['success' => true, 'data' => $cita]);
    }

    // ────────────────────────────────────────────────────────────
    // CREATE - Crear cita (todos los roles)
    // POST ?action=create
    // ────────────────────────────────────────────────────────────
    public function create(): void
    {
        $user = verificarAcceso(['admin', 'mecanico', 'cliente']);
        verificarMetodo('POST');

        $cliente_id      = (int)($_POST['cliente_id']      ?? 0);
        $vehiculo_id     = (int)($_POST['vehiculo_id']     ?? 0);
        $fecha_cita      = trim($_POST['fecha_cita']       ?? '');
        $hora_cita       = trim($_POST['hora_cita']        ?? '');
        $tipo_servicio   = htmlspecialchars(trim($_POST['tipo_servicio'] ?? ''), ENT_QUOTES, 'UTF-8');
        $descripcion     = htmlspecialchars(trim($_POST['descripcion']   ?? ''), ENT_QUOTES, 'UTF-8');
        $notas           = htmlspecialchars(trim($_POST['notas']         ?? ''), ENT_QUOTES, 'UTF-8');
        $usuario_asignado= $user['rol'] === 'admin' ? ((int)($_POST['usuario_asignado'] ?? 0) ?: null) : null;

        if (!$cliente_id || !$vehiculo_id || empty($fecha_cita) || empty($hora_cita) || empty($tipo_servicio)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'cliente_id, vehiculo_id, fecha, hora y tipo_servicio son obligatorios']);
            return;
        }

        $newId = $this->model->create([
            'cliente_id'       => $cliente_id,
            'vehiculo_id'      => $vehiculo_id,
            'fecha_cita'       => $fecha_cita,
            'hora_cita'        => $hora_cita,
            'tipo_servicio'    => $tipo_servicio,
            'descripcion'      => $descripcion    ?: null,
            'estado'           => 'pendiente',
            'usuario_asignado' => $usuario_asignado,
            'notas'            => $notas          ?: null,
        ]);

        if (!$newId) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al crear la cita']);
            return;
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'CREAR_CITA', "Cita creada: cliente_id=$cliente_id, vehiculo_id=$vehiculo_id, fecha=$fecha_cita (id: $newId)");

        echo json_encode(['success' => true, 'message' => 'Cita creada exitosamente', 'id' => $newId]);
    }

    // ────────────────────────────────────────────────────────────
    // UPDATE - Actualizar cita completa (admin, mecánico)
    // POST ?action=update&id=X
    // ────────────────────────────────────────────────────────────
    public function update(): void
    {
        $user = verificarAcceso(['admin', 'mecanico']);
        verificarMetodo('POST');

        $id          = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $tipo_servicio= htmlspecialchars(trim($_POST['tipo_servicio'] ?? ''), ENT_QUOTES, 'UTF-8');
        $estado      = trim($_POST['estado'] ?? '');
        $notas       = htmlspecialchars(trim($_POST['notas'] ?? ''), ENT_QUOTES, 'UTF-8');

        if (!$id || empty($tipo_servicio) || empty($estado)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID, tipo_servicio y estado son obligatorios']);
            return;
        }

        $cita = $this->model->getById($id);
        if (!$cita) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Cita no encontrada']);
            return;
        }

        // Mecánico solo puede actualizar citas asignadas a él
        if ($user['rol'] === 'mecanico' && (int)$cita['usuario_asignado'] !== (int)$user['id']) {
            _logAccesoDenegado($user);
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acceso denegado. No puede modificar citas de otros mecánicos.']);
            return;
        }

        $data = [
            'cliente_id'       => (int)($_POST['cliente_id']   ?? $cita['cliente_id']),
            'vehiculo_id'      => (int)($_POST['vehiculo_id']  ?? $cita['vehiculo_id']),
            'fecha_cita'       => trim($_POST['fecha_cita']    ?? $cita['fecha_cita']),
            'hora_cita'        => trim($_POST['hora_cita']     ?? $cita['hora_cita']),
            'tipo_servicio'    => $tipo_servicio,
            'descripcion'      => htmlspecialchars(trim($_POST['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?: null,
            'estado'           => $estado,
            'usuario_asignado' => $user['rol'] === 'admin' ? ((int)($_POST['usuario_asignado'] ?? 0) ?: null) : $cita['usuario_asignado'],
            'notas'            => $notas ?: null,
        ];

        $ok = $this->model->update($id, $data);

        if (!$ok) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al actualizar la cita']);
            return;
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'ACTUALIZAR_CITA', "Cita id=$id actualizada. Nuevo estado: $estado");

        echo json_encode(['success' => true, 'message' => 'Cita actualizada exitosamente']);
    }

    // ────────────────────────────────────────────────────────────
    // UPDATE - Cancelar cita propia (cliente - solo si está pendiente)
    // POST ?action=cancel&id=X
    // ────────────────────────────────────────────────────────────
    public function cancel(): void
    {
        $user = verificarAcceso(['admin', 'mecanico', 'cliente']);
        verificarMetodo('POST');

        $id        = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $clienteId = (int)($_POST['cliente_id'] ?? 0);

        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID requerido']);
            return;
        }

        $cita = $this->model->getById($id);
        if (!$cita) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Cita no encontrada']);
            return;
        }

        // Cliente solo puede cancelar sus propias citas
        if ($user['rol'] === 'cliente') {
            if ($clienteId && (int)$cita['cliente_id'] !== $clienteId) {
                _logAccesoDenegado($user);
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Acceso denegado. No puede cancelar citas de otros clientes.']);
                return;
            }
            // Solo se puede cancelar si está pendiente
            if (!in_array($cita['estado'], ['pendiente', 'confirmada'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Solo se pueden cancelar citas en estado pendiente o confirmada']);
                return;
            }
        }

        $ok = $this->model->updateEstado($id, 'cancelada');

        if (!$ok) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al cancelar la cita']);
            return;
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'CANCELAR_CITA', "Cita id=$id cancelada por {$user['rol']}");

        echo json_encode(['success' => true, 'message' => 'Cita cancelada exitosamente']);
    }

    // ────────────────────────────────────────────────────────────
    // UPDATE - Asignar mecánico a cita (solo admin)
    // POST ?action=asignar&id=X
    // ────────────────────────────────────────────────────────────
    public function asignar(): void
    {
        $user       = verificarAcceso(['admin']);
        verificarMetodo('POST');

        $citaId     = (int)($_GET['id']          ?? $_POST['id']          ?? 0);
        $mecanicoId = (int)($_POST['mecanico_id'] ?? 0);

        if (!$citaId || !$mecanicoId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID de cita y mecanico_id son obligatorios']);
            return;
        }

        $ok = $this->model->asignarMecanico($citaId, $mecanicoId);

        if (!$ok) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al asignar el mecánico']);
            return;
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'ASIGNAR_MECANICO', "Mecánico id=$mecanicoId asignado a cita id=$citaId");

        echo json_encode(['success' => true, 'message' => 'Mecánico asignado exitosamente']);
    }

    // ────────────────────────────────────────────────────────────
    // DELETE - Eliminar cita (solo admin)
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

        $cita = $this->model->getById($id);
        if (!$cita) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Cita no encontrada']);
            return;
        }

        $ok = $this->model->delete($id);

        if (!$ok) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al eliminar la cita']);
            return;
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'ELIMINAR_CITA', "Cita eliminada: id=$id, cliente={$cita['cliente_nombre']}, fecha={$cita['fecha_cita']}");

        echo json_encode(['success' => true, 'message' => 'Cita eliminada exitosamente']);
    }
}

// ── Enrutador ──
$controller = new ccitas();
$action     = $_GET['action'] ?? '';

switch ($action) {
    case 'list':    $controller->list();    break;
    case 'getOwn':  $controller->getOwn();  break;
    case 'get':     $controller->get();     break;
    case 'create':  $controller->create();  break;
    case 'update':  $controller->update();  break;
    case 'cancel':  $controller->cancel();  break;
    case 'asignar': $controller->asignar(); break;
    case 'delete':  $controller->delete();  break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Acción no reconocida']);
}
