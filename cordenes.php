<?php
/**
 * Controlador CRUD de Órdenes de Trabajo - AutoSync
 * Acceso:
 *   - list              → solo admin (todas)
 *   - listMecanico      → mecánico (solo las asignadas a él, sin totales/precios)
 *   - getOwn            → cliente (sus órdenes con totales)
 *   - get               → admin completo | mecánico solo las suyas | cliente las suyas
 *   - create            → admin siempre | mecánico (solo si es mecánico_asignado en la cita)
 *   - update            → admin completo | mecánico (estado y diagnóstico de las suyas)
 *   - delete            → solo admin
 * Rutas: /controllers/cordenes.php?action=xxx
 */

if (!defined('MODEL_PATH')) {
    require_once dirname(__DIR__) . '/config/config.php';
}
require_once dirname(__DIR__) . '/includes/auth_middleware.php';
require_once MODEL_PATH . 'mordenes.php';
require_once MODEL_PATH . 'mlogs.php';

class cordenes
{
    private mordenes $model;
    private mlogs    $log;

    public function __construct()
    {
        $this->model = new mordenes();
        $this->log   = new mlogs();
    }

    // ────────────────────────────────────────────────────────────
    // READ - Todas las órdenes (solo admin)
    // ────────────────────────────────────────────────────────────
    public function list(): void
    {
        $user    = verificarAcceso(['admin']);
        $ordenes = $this->model->getAll();

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'LECTURA_ORDENES', 'Listado completo de órdenes consultado');

        echo json_encode(['success' => true, 'data' => $ordenes, 'total' => count($ordenes)]);
    }

    // ────────────────────────────────────────────────────────────
    // READ - Órdenes asignadas al mecánico (sin totales/precios)
    // GET ?action=listMecanico
    // ────────────────────────────────────────────────────────────
    public function listMecanico(): void
    {
        $user    = verificarAcceso(['mecanico']);
        $ordenes = $this->model->getByMecanico($user['id']);

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'LECTURA_ORDENES', "Mecánico consultó sus órdenes asignadas: " . count($ordenes) . " encontradas");

        echo json_encode(['success' => true, 'data' => $ordenes, 'total' => count($ordenes)]);
    }

    // ────────────────────────────────────────────────────────────
    // READ - Órdenes del cliente (con totales)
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

        $ordenes = $this->model->getByCliente($clienteId);

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'LECTURA_ORDENES', "Órdenes del cliente_id=$clienteId consultadas");

        echo json_encode(['success' => true, 'data' => $ordenes]);
    }

    // ────────────────────────────────────────────────────────────
    // READ - Una orden por ID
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

        if ($user['rol'] === 'admin') {
            $orden = $this->model->getById($id);
        } elseif ($user['rol'] === 'mecanico') {
            // Mecánico solo puede ver órdenes asignadas a él, sin totales
            $orden = $this->model->getByIdForMecanico($id, $user['id']);
            if (!$orden) {
                _logAccesoDenegado($user);
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Acceso denegado. Esta orden no está asignada a usted.']);
                return;
            }
        } else {
            // Cliente: verifica que la orden le pertenece
            $orden = $this->model->getById($id);
            if ($orden) {
                $clienteId = (int)($_GET['cliente_id'] ?? 0);
                if ($clienteId && (int)$orden['cliente_id'] !== $clienteId) {
                    _logAccesoDenegado($user);
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'Acceso denegado. Esta orden no le pertenece.']);
                    return;
                }
                // Eliminar campos financieros internos si no se deben mostrar al cliente
                // (el cliente sí ve totales según la matriz)
            }
        }

        if (!$orden) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Orden no encontrada']);
            return;
        }

        echo json_encode(['success' => true, 'data' => $orden]);
    }

    // ────────────────────────────────────────────────────────────
    // CREATE - Crear orden de trabajo
    // Admin: siempre | Mecánico: solo si es el mecánico_asignado
    // POST ?action=create
    // ────────────────────────────────────────────────────────────
    public function create(): void
    {
        $user = verificarAcceso(['admin', 'mecanico']);
        verificarMetodo('POST');

        $cliente_id         = (int)($_POST['cliente_id']         ?? 0);
        $vehiculo_id        = (int)($_POST['vehiculo_id']        ?? 0);
        $cita_id            = (int)($_POST['cita_id']            ?? 0) ?: null;
        $fecha_ingreso      = trim($_POST['fecha_ingreso']       ?? date('Y-m-d H:i:s'));
        $trabajos_realizar  = htmlspecialchars(trim($_POST['trabajos_realizar'] ?? ''), ENT_QUOTES, 'UTF-8');
        $diagnostico        = htmlspecialchars(trim($_POST['diagnostico']       ?? ''), ENT_QUOTES, 'UTF-8');
        $mecanico_asignado  = $user['rol'] === 'admin'
            ? ((int)($_POST['mecanico_asignado'] ?? 0) ?: null)
            : $user['id']; // Mecánico se asigna a sí mismo
        $estado             = trim($_POST['estado'] ?? 'pendiente');
        $subtotal           = (float)($_POST['subtotal']   ?? 0);
        $descuento          = (float)($_POST['descuento']  ?? 0);
        $impuestos          = (float)($_POST['impuestos']  ?? 0);
        $total              = (float)($_POST['total']      ?? ($subtotal - $descuento + $impuestos));

        if (!$cliente_id || !$vehiculo_id || empty($trabajos_realizar)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'cliente_id, vehiculo_id y trabajos_realizar son obligatorios']);
            return;
        }

        // Mecánico no puede modificar precios/totales
        if ($user['rol'] === 'mecanico') {
            $subtotal  = 0;
            $descuento = 0;
            $impuestos = 0;
            $total     = 0;
        }

        $newId = $this->model->create([
            'cita_id'               => $cita_id,
            'cliente_id'            => $cliente_id,
            'vehiculo_id'           => $vehiculo_id,
            'fecha_ingreso'         => $fecha_ingreso,
            'fecha_estimada_salida' => trim($_POST['fecha_estimada_salida'] ?? '') ?: null,
            'kilometraje_ingreso'   => (int)($_POST['kilometraje_ingreso']  ?? 0) ?: null,
            'diagnostico'           => $diagnostico   ?: null,
            'trabajos_realizar'     => $trabajos_realizar,
            'mecanico_asignado'     => $mecanico_asignado,
            'estado'                => $estado,
            'subtotal'              => $subtotal,
            'descuento'             => $descuento,
            'impuestos'             => $impuestos,
            'total'                 => $total,
        ]);

        if (!$newId) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al crear la orden de trabajo']);
            return;
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'CREAR_ORDEN', "Orden creada: cliente_id=$cliente_id, vehiculo_id=$vehiculo_id (id: $newId)");

        echo json_encode(['success' => true, 'message' => 'Orden de trabajo creada exitosamente', 'id' => $newId]);
    }

    // ────────────────────────────────────────────────────────────
    // UPDATE - Admin: actualización completa
    // POST ?action=update&id=X
    // ────────────────────────────────────────────────────────────
    public function update(): void
    {
        $user = verificarAcceso(['admin', 'mecanico']);
        verificarMetodo('POST');

        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID requerido']);
            return;
        }

        if ($user['rol'] === 'mecanico') {
            // Mecánico: solo puede actualizar estado y diagnóstico de sus órdenes
            $estado      = trim($_POST['estado']      ?? '');
            $diagnostico = htmlspecialchars(trim($_POST['diagnostico'] ?? ''), ENT_QUOTES, 'UTF-8');

            if (empty($estado)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Estado es obligatorio']);
                return;
            }

            $ok = $this->model->updateByMecanico($id, $user['id'], [
                'estado'      => $estado,
                'diagnostico' => $diagnostico ?: null,
            ]);

            if (!$ok) {
                // Puede ser que la orden no le pertenezca
                _logAccesoDenegado($user);
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'No puede actualizar esta orden. Verifique que esté asignada a usted.']);
                return;
            }

            $this->log->registrar($user['id'], $user['email'], $user['rol'],
                'ACTUALIZAR_ESTADO_ORDEN', "Orden id=$id actualizada por mecánico. Nuevo estado: $estado");

        } else {
            // Admin: actualización completa
            $cliente_id    = (int)($_POST['cliente_id']    ?? 0);
            $vehiculo_id   = (int)($_POST['vehiculo_id']   ?? 0);
            $trabajos      = htmlspecialchars(trim($_POST['trabajos_realizar'] ?? ''), ENT_QUOTES, 'UTF-8');
            $estado        = trim($_POST['estado'] ?? '');

            if (!$cliente_id || !$vehiculo_id || empty($trabajos) || empty($estado)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
                return;
            }

            $subtotal  = (float)($_POST['subtotal']  ?? 0);
            $descuento = (float)($_POST['descuento'] ?? 0);
            $impuestos = (float)($_POST['impuestos'] ?? 0);
            $total     = (float)($_POST['total']     ?? ($subtotal - $descuento + $impuestos));

            $ok = $this->model->update($id, [
                'cita_id'               => (int)($_POST['cita_id'] ?? 0) ?: null,
                'cliente_id'            => $cliente_id,
                'vehiculo_id'           => $vehiculo_id,
                'fecha_ingreso'         => trim($_POST['fecha_ingreso']         ?? date('Y-m-d H:i:s')),
                'fecha_estimada_salida' => trim($_POST['fecha_estimada_salida'] ?? '') ?: null,
                'fecha_salida'          => trim($_POST['fecha_salida']          ?? '') ?: null,
                'kilometraje_ingreso'   => (int)($_POST['kilometraje_ingreso']  ?? 0) ?: null,
                'diagnostico'           => htmlspecialchars(trim($_POST['diagnostico'] ?? ''), ENT_QUOTES, 'UTF-8') ?: null,
                'trabajos_realizar'     => $trabajos,
                'mecanico_asignado'     => (int)($_POST['mecanico_asignado'] ?? 0) ?: null,
                'estado'                => $estado,
                'subtotal'              => $subtotal,
                'descuento'             => $descuento,
                'impuestos'             => $impuestos,
                'total'                 => $total,
            ]);

            if (!$ok) {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Error al actualizar la orden']);
                return;
            }

            $this->log->registrar($user['id'], $user['email'], $user['rol'],
                'ACTUALIZAR_ORDEN', "Orden id=$id actualizada por admin. Estado: $estado, Total: $total");
        }

        echo json_encode(['success' => true, 'message' => 'Orden de trabajo actualizada exitosamente']);
    }

    // ────────────────────────────────────────────────────────────
    // DELETE - Eliminar orden (solo admin)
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

        $orden = $this->model->getById($id);
        if (!$orden) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Orden no encontrada']);
            return;
        }

        $ok = $this->model->delete($id);

        if (!$ok) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al eliminar la orden']);
            return;
        }

        $this->log->registrar($user['id'], $user['email'], $user['rol'],
            'ELIMINAR_ORDEN', "Orden eliminada: {$orden['numero_orden']} (id: $id, cliente: {$orden['cliente_nombre']})");

        echo json_encode(['success' => true, 'message' => 'Orden eliminada exitosamente']);
    }
}

// ── Enrutador ──
$controller = new cordenes();
$action     = $_GET['action'] ?? '';

switch ($action) {
    case 'list':         $controller->list();         break;
    case 'listMecanico': $controller->listMecanico(); break;
    case 'getOwn':       $controller->getOwn();       break;
    case 'get':          $controller->get();          break;
    case 'create':       $controller->create();       break;
    case 'update':       $controller->update();       break;
    case 'delete':       $controller->delete();       break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Acción no reconocida']);
}
