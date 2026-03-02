<?php
/**
 * controllers/crepuestos.php
 * Controlador AJAX para el módulo de Repuestos – AutoSync
 *
 * Admin    → CRUD completo + ajuste de stock + categorías + repuestos en órdenes
 * Mecánico → solo lectura (listar, ver, categorias)
 *
 * CORRECCIONES v2 (Caso 7):
 *   - Bug: sintaxis FILTER (WHERE ...) no existe en MariaDB → reemplazada por SUM(CASE WHEN ...)
 *   - Bug: ajustar_stock usaba tabla movimientos_repuesto → ahora usa movimientos_inventario
 *   - Nuevo: acción 'agregar_repuesto_orden' con validación de stock y registro de movimiento
 *   - Nuevo: acción 'eliminar_repuesto_orden' con reposición de stock
 *   - Nuevo: acción 'repuestos_por_orden' para listar repuestos de una orden
 *   - Nuevo: acción 'repuestos_activos' para select en formularios de orden
 */

// ── Cargar config ─────────────────────────────────────────────────
$configPath = __DIR__;
for ($i = 0; $i < 5; $i++) {
    if (file_exists($configPath . '/config/config.php')) {
        require_once $configPath . '/config/config.php';
        break;
    }
    $configPath = dirname($configPath);
}

if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json; charset=utf-8');

// ── Auth ───────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['ok' => false, 'msg' => 'No autenticado']);
    exit();
}

$role    = $_SESSION['user_role'] ?? '';
$userId  = (int)$_SESSION['user_id'];
$esAdmin = ($role === 'admin');

if (!in_array($role, ['admin', 'mecanico'])) {
    echo json_encode(['ok' => false, 'msg' => 'Acceso denegado']);
    exit();
}

// ── Acciones de solo escritura (admin) ────────────────────────────
$accionesAdmin = ['crear', 'editar', 'eliminar', 'ajustar_stock',
                  'crear_categoria', 'editar_categoria',
                  'agregar_repuesto_orden', 'eliminar_repuesto_orden'];
$action = $_GET['action'] ?? 'listar';

if (in_array($action, $accionesAdmin) && !$esAdmin) {
    echo json_encode(['ok' => false, 'msg' => 'Permiso denegado: solo el administrador puede realizar esta acción.']);
    exit();
}

// ── Conexión DB ───────────────────────────────────────────────────
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    echo json_encode(['ok' => false, 'msg' => 'Error de base de datos: ' . $e->getMessage()]);
    exit();
}

// ═══════════════════════════════════════════════════════════════════
//  ACCIONES
// ═══════════════════════════════════════════════════════════════════
switch ($action) {

    // ── LISTAR ──────────────────────────────────────────────────────
    case 'listar':
        $sql = "
            SELECT r.*,
                   c.nombre AS categoria
            FROM repuestos r
            LEFT JOIN categorias_repuesto c ON c.id_categoria = r.id_categoria
            ORDER BY r.nombre ASC";
        $repuestos = $pdo->query($sql)->fetchAll();

        // ✅ FIX: sintaxis CASE WHEN compatible con MariaDB 10.4
        //    (FILTER clause solo existe en PostgreSQL)
        $stats = $pdo->query("
            SELECT
                SUM(CASE WHEN estado = 1 THEN 1 ELSE 0 END)                              AS total_repuestos,
                SUM(CASE WHEN estado = 1 THEN precio_costo * stock_actual ELSE 0 END)    AS valor_inventario,
                SUM(CASE WHEN stock_actual <= stock_minimo AND estado = 1 THEN 1 ELSE 0 END) AS stock_bajo,
                (SELECT COUNT(*) FROM categorias_repuesto WHERE estado = 1)              AS total_categorias
            FROM repuestos")->fetch();

        // Repuestos con stock bajo para la alerta visual
        $stockBajo = $pdo->query("
            SELECT nombre FROM repuestos
            WHERE stock_actual <= stock_minimo AND estado = 1
            ORDER BY nombre ASC")->fetchAll();

        echo json_encode([
            'ok'        => true,
            'data'      => $repuestos,
            'stats'     => $stats,
            'stockBajo' => $stockBajo,
        ]);
        break;

    // ── VER ─────────────────────────────────────────────────────────
    case 'ver':
        $id = intval($_GET['id'] ?? 0);
        if (!$id) { echo json_encode(['ok' => false, 'msg' => 'ID inválido']); break; }

        $stmt = $pdo->prepare("
            SELECT r.*, c.nombre AS categoria
            FROM repuestos r
            LEFT JOIN categorias_repuesto c ON c.id_categoria = r.id_categoria
            WHERE r.id_repuesto = ?");
        $stmt->execute([$id]);
        $r = $stmt->fetch();

        echo json_encode($r
            ? ['ok' => true, 'data' => $r]
            : ['ok' => false, 'msg' => 'Repuesto no encontrado']);
        break;

    // ── REPUESTOS ACTIVOS (para selects en órdenes) ─────────────────
    case 'repuestos_activos':
        $stmt = $pdo->query("
            SELECT r.id_repuesto, r.codigo, r.nombre, r.precio_venta,
                   r.stock_actual, r.unidad_medida, c.nombre AS categoria
            FROM repuestos r
            LEFT JOIN categorias_repuesto c ON c.id_categoria = r.id_categoria
            WHERE r.estado = 1
            ORDER BY c.nombre, r.nombre ASC");
        echo json_encode(['ok' => true, 'data' => $stmt->fetchAll()]);
        break;

    // ── CREAR ────────────────────────────────────────────────────────
    case 'crear':
        $campos = ['codigo','nombre','id_categoria','marca','descripcion',
                   'unidad_medida','precio_costo','precio_venta','stock_minimo','estado'];
        $data   = [];
        foreach ($campos as $c) $data[$c] = $_POST[$c] ?? null;

        // Validaciones básicas
        if (empty($data['codigo']) || empty($data['nombre']) || empty($data['id_categoria'])) {
            echo json_encode(['ok' => false, 'msg' => 'Faltan campos obligatorios (código, nombre, categoría)']); break;
        }

        // Verificar código único
        $dup = $pdo->prepare("SELECT id_repuesto FROM repuestos WHERE codigo = ?");
        $dup->execute([$data['codigo']]);
        if ($dup->fetch()) { echo json_encode(['ok' => false, 'msg' => 'El código ya existe']); break; }

        $stockInicial = intval($_POST['stock_actual'] ?? 0);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                INSERT INTO repuestos
                    (codigo, nombre, id_categoria, marca, descripcion, unidad_medida,
                     precio_costo, precio_venta, stock_actual, stock_minimo, estado, fecha_creacion)
                VALUES
                    (:codigo, :nombre, :id_categoria, :marca, :descripcion, :unidad_medida,
                     :precio_costo, :precio_venta, :stock_actual, :stock_minimo, :estado, NOW())");
            $stmt->execute([
                ':codigo'        => $data['codigo'],
                ':nombre'        => $data['nombre'],
                ':id_categoria'  => $data['id_categoria'],
                ':marca'         => $data['marca'] ?: null,
                ':descripcion'   => $data['descripcion'] ?: null,
                ':unidad_medida' => $data['unidad_medida'] ?: 'pieza',
                ':precio_costo'  => floatval($data['precio_costo']),
                ':precio_venta'  => floatval($data['precio_venta']),
                ':stock_actual'  => $stockInicial,
                ':stock_minimo'  => intval($data['stock_minimo'] ?? 5),
                ':estado'        => intval($data['estado'] ?? 1),
            ]);
            $nuevoId = (int)$pdo->lastInsertId();

            // Registrar movimiento de stock inicial si > 0
            if ($stockInicial > 0) {
                _registrarMovimiento($pdo, $nuevoId, 'entrada', $stockInicial, 0, $stockInicial,
                    null, 'Stock inicial al crear repuesto', $userId);
            }

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['ok' => false, 'msg' => 'Error al crear repuesto: ' . $e->getMessage()]);
            break;
        }

        if (function_exists('registrarAcceso'))
            registrarAcceso($userId, $role, $_SERVER['REQUEST_URI'], "Creó repuesto: {$data['nombre']}");

        echo json_encode(['ok' => true, 'msg' => 'Repuesto creado correctamente', 'id' => $nuevoId]);
        break;

    // ── EDITAR ───────────────────────────────────────────────────────
    case 'editar':
        $id = intval($_POST['id_repuesto'] ?? 0);
        if (!$id) { echo json_encode(['ok' => false, 'msg' => 'ID inválido']); break; }

        // Verificar código único excluyendo el propio registro
        $dup = $pdo->prepare("SELECT id_repuesto FROM repuestos WHERE codigo = ? AND id_repuesto != ?");
        $dup->execute([$_POST['codigo'] ?? '', $id]);
        if ($dup->fetch()) { echo json_encode(['ok' => false, 'msg' => 'El código ya existe en otro repuesto']); break; }

        $stmt = $pdo->prepare("
            UPDATE repuestos SET
                codigo         = :codigo,
                nombre         = :nombre,
                id_categoria   = :id_categoria,
                marca          = :marca,
                descripcion    = :descripcion,
                unidad_medida  = :unidad_medida,
                precio_costo   = :precio_costo,
                precio_venta   = :precio_venta,
                stock_minimo   = :stock_minimo,
                estado         = :estado,
                fecha_actualizacion = NOW()
            WHERE id_repuesto = :id");
        $stmt->execute([
            ':codigo'        => $_POST['codigo'],
            ':nombre'        => $_POST['nombre'],
            ':id_categoria'  => $_POST['id_categoria'],
            ':marca'         => $_POST['marca'] ?: null,
            ':descripcion'   => $_POST['descripcion'] ?: null,
            ':unidad_medida' => $_POST['unidad_medida'] ?: 'pieza',
            ':precio_costo'  => floatval($_POST['precio_costo']),
            ':precio_venta'  => floatval($_POST['precio_venta']),
            ':stock_minimo'  => intval($_POST['stock_minimo'] ?? 5),
            ':estado'        => intval($_POST['estado'] ?? 1),
            ':id'            => $id,
        ]);

        if (function_exists('registrarAcceso'))
            registrarAcceso($userId, $role, $_SERVER['REQUEST_URI'], "Editó repuesto ID: $id");

        echo json_encode(['ok' => true, 'msg' => 'Repuesto actualizado correctamente']);
        break;

    // ── ELIMINAR (desactivar) ────────────────────────────────────────
    case 'eliminar':
        $id = intval($_POST['id_repuesto'] ?? 0);
        if (!$id) { echo json_encode(['ok' => false, 'msg' => 'ID inválido']); break; }

        $stmt = $pdo->prepare("UPDATE repuestos SET estado = 0, fecha_actualizacion = NOW() WHERE id_repuesto = ?");
        $stmt->execute([$id]);

        if (function_exists('registrarAcceso'))
            registrarAcceso($userId, $role, $_SERVER['REQUEST_URI'], "Desactivó repuesto ID: $id");

        echo json_encode(['ok' => true, 'msg' => 'Repuesto desactivado correctamente']);
        break;

    // ── AJUSTAR STOCK (manual) ───────────────────────────────────────
    // ✅ FIX: ahora escribe en movimientos_inventario (no en movimientos_repuesto)
    case 'ajustar_stock':
        $id       = intval($_POST['id_repuesto'] ?? 0);
        $tipo     = $_POST['tipo_movimiento'] ?? 'ajuste';
        $cantidad = intval($_POST['cantidad'] ?? 0);
        $notas    = trim($_POST['notas'] ?? '');

        if (!$id || $cantidad <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'Datos inválidos: ID y cantidad son obligatorios']); break;
        }
        if (!in_array($tipo, ['entrada', 'salida', 'ajuste'])) {
            echo json_encode(['ok' => false, 'msg' => 'Tipo de movimiento inválido']); break;
        }

        // Obtener stock actual
        $stmtAct = $pdo->prepare("SELECT stock_actual FROM repuestos WHERE id_repuesto = ?");
        $stmtAct->execute([$id]);
        $row = $stmtAct->fetch();
        if (!$row) { echo json_encode(['ok' => false, 'msg' => 'Repuesto no encontrado']); break; }

        $stockAnterior = (int)$row['stock_actual'];
        $nuevoStock = match($tipo) {
            'entrada' => $stockAnterior + $cantidad,
            'salida'  => max(0, $stockAnterior - $cantidad),
            'ajuste'  => $cantidad,       // ajuste directo al valor indicado
        };

        if ($tipo === 'salida' && $stockAnterior < $cantidad) {
            echo json_encode(['ok' => false, 'msg' => "Stock insuficiente. Disponible: $stockAnterior"]); break;
        }

        $pdo->beginTransaction();
        try {
            // Actualizar stock
            $pdo->prepare("UPDATE repuestos SET stock_actual = ?, fecha_actualizacion = NOW() WHERE id_repuesto = ?")
                ->execute([$nuevoStock, $id]);

            // ✅ Registrar en movimientos_inventario
            _registrarMovimiento($pdo, $id, $tipo, $cantidad, $stockAnterior, $nuevoStock,
                null, $notas ?: 'Ajuste manual de stock', $userId);

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['ok' => false, 'msg' => 'Error al ajustar stock: ' . $e->getMessage()]);
            break;
        }

        if (function_exists('registrarAcceso'))
            registrarAcceso($userId, $role, $_SERVER['REQUEST_URI'], "Ajustó stock repuesto ID: $id → $nuevoStock");

        echo json_encode([
            'ok'          => true,
            'msg'         => "Stock actualizado correctamente. Nuevo stock: $nuevoStock",
            'nuevo_stock' => $nuevoStock,
        ]);
        break;

    // ── HISTORIAL DE MOVIMIENTOS ─────────────────────────────────────
    case 'movimientos':
        $idRepuesto = intval($_GET['id_repuesto'] ?? 0);
        $limite     = intval($_GET['limite'] ?? 200);

        $sql    = "SELECT m.*,
                          r.nombre AS repuesto, r.codigo,
                          u.nombre AS usuario
                   FROM movimientos_inventario m
                   INNER JOIN repuestos r ON m.id_repuesto = r.id_repuesto
                   LEFT JOIN usuarios u ON m.id_usuario = u.id";
        $params = [];
        if ($idRepuesto) {
            $sql .= " WHERE m.id_repuesto = ?";
            $params[] = $idRepuesto;
        }
        $sql .= " ORDER BY m.created_at DESC LIMIT ?";
        $params[] = $limite;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['ok' => true, 'data' => $stmt->fetchAll()]);
        break;

    // ── REPUESTOS DE UNA ORDEN ───────────────────────────────────────
    case 'repuestos_por_orden':
        $idOrden = intval($_GET['id_orden'] ?? 0);
        if (!$idOrden) { echo json_encode(['ok' => false, 'msg' => 'ID de orden inválido']); break; }

        $stmt = $pdo->prepare("
            SELECT orep.*,
                   r.nombre AS repuesto, r.codigo, r.unidad_medida, r.stock_actual
            FROM orden_repuestos orep
            INNER JOIN repuestos r ON orep.id_repuesto = r.id_repuesto
            WHERE orep.id_orden = ?
            ORDER BY orep.created_at ASC");
        $stmt->execute([$idOrden]);
        $items = $stmt->fetchAll();

        // Calcular total
        $total = array_sum(array_column($items, 'subtotal'));

        echo json_encode(['ok' => true, 'data' => $items, 'total_repuestos' => $total]);
        break;

    // ── AGREGAR REPUESTO A ORDEN (descuenta stock automáticamente) ───
    // ✅ El descuento de stock lo hace el trigger trg_stock_salida en la BD
    //    Este action valida stock disponible antes de insertar
    case 'agregar_repuesto_orden':
        $idOrden       = intval($_POST['id_orden'] ?? 0);
        $idRepuesto    = intval($_POST['id_repuesto'] ?? 0);
        $cantidad      = intval($_POST['cantidad'] ?? 0);
        $precioUnitario = floatval($_POST['precio_unitario'] ?? 0);

        if (!$idOrden || !$idRepuesto || $cantidad <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'Datos inválidos']); break;
        }

        // Verificar que el repuesto existe y tiene stock suficiente
        $stmtRep = $pdo->prepare("SELECT nombre, stock_actual, precio_venta FROM repuestos WHERE id_repuesto = ? AND estado = 1");
        $stmtRep->execute([$idRepuesto]);
        $rep = $stmtRep->fetch();

        if (!$rep) {
            echo json_encode(['ok' => false, 'msg' => 'Repuesto no encontrado o inactivo']); break;
        }
        if ($rep['stock_actual'] < $cantidad) {
            echo json_encode([
                'ok'  => false,
                'msg' => "Stock insuficiente para \"{$rep['nombre']}\". Disponible: {$rep['stock_actual']} unidades",
            ]); break;
        }

        // Usar precio de venta actual si no se especificó
        if ($precioUnitario <= 0) $precioUnitario = floatval($rep['precio_venta']);

        // Insertar en orden_repuestos (el trigger descuenta stock y registra movimiento)
        $pdo->beginTransaction();
        try {
            $stmtIns = $pdo->prepare("
                INSERT INTO orden_repuestos (id_orden, id_repuesto, cantidad, precio_unitario)
                VALUES (?, ?, ?, ?)");
            $stmtIns->execute([$idOrden, $idRepuesto, $cantidad, $precioUnitario]);
            $nuevoIdRep = (int)$pdo->lastInsertId();

            // Actualizar total de la orden
            _actualizarTotalOrden($pdo, $idOrden);

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['ok' => false, 'msg' => 'Error al agregar repuesto: ' . $e->getMessage()]);
            break;
        }

        echo json_encode([
            'ok'  => true,
            'msg' => "Repuesto \"{$rep['nombre']}\" agregado. Stock descontado automáticamente.",
            'id_orden_repuesto' => $nuevoIdRep,
        ]);
        break;

    // ── ELIMINAR REPUESTO DE ORDEN (repone stock automáticamente) ────
    // ✅ La reposición de stock la hace el trigger trg_stock_reposicion en la BD
    case 'eliminar_repuesto_orden':
        $idOrdenRepuesto = intval($_POST['id_orden_repuesto'] ?? 0);
        if (!$idOrdenRepuesto) { echo json_encode(['ok' => false, 'msg' => 'ID inválido']); break; }

        // Recuperar datos antes de eliminar
        $stmtChk = $pdo->prepare("SELECT * FROM orden_repuestos WHERE id_orden_repuesto = ?");
        $stmtChk->execute([$idOrdenRepuesto]);
        $item = $stmtChk->fetch();
        if (!$item) { echo json_encode(['ok' => false, 'msg' => 'Registro no encontrado']); break; }

        $pdo->beginTransaction();
        try {
            // Eliminar (el trigger repone el stock y registra movimiento)
            $pdo->prepare("DELETE FROM orden_repuestos WHERE id_orden_repuesto = ?")
                ->execute([$idOrdenRepuesto]);

            // Actualizar total de la orden
            _actualizarTotalOrden($pdo, $item['id_orden']);

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['ok' => false, 'msg' => 'Error al eliminar repuesto: ' . $e->getMessage()]);
            break;
        }

        echo json_encode([
            'ok'  => true,
            'msg' => 'Repuesto eliminado de la orden. Stock repuesto correctamente.',
        ]);
        break;

    // ── LISTAR REPUESTOS DE UNA ORDEN ───────────────────────────────
    case 'get_repuestos_orden':
        $idOrden = intval($_GET['id_orden'] ?? 0);
        if (!$idOrden) { echo json_encode(['ok' => false, 'msg' => 'ID de orden inválido']); break; }

        $stmt = $pdo->prepare("
            SELECT or2.id_orden_repuesto, or2.cantidad, or2.precio_unitario, or2.subtotal,
                   r.codigo, r.nombre AS repuesto, r.unidad_medida
            FROM orden_repuestos or2
            JOIN repuestos r ON r.id_repuesto = or2.id_repuesto
            WHERE or2.id_orden = ?
            ORDER BY or2.created_at ASC
        ");
        $stmt->execute([$idOrden]);
        $items = $stmt->fetchAll();
        $total = array_sum(array_column($items, 'subtotal'));
        echo json_encode(['ok' => true, 'items' => $items, 'total' => $total]);
        break;

    // ── LISTAR CATEGORÍAS ────────────────────────────────────────────
    case 'categorias':
        $cats = $pdo->query("SELECT * FROM categorias_repuesto WHERE estado = 1 ORDER BY nombre ASC")->fetchAll();
        echo json_encode(['ok' => true, 'data' => $cats]);
        break;

    // ── CREAR CATEGORÍA ──────────────────────────────────────────────
    case 'crear_categoria':
        $nombre = trim($_POST['nombre'] ?? '');
        $desc   = trim($_POST['descripcion'] ?? '');

        if (!$nombre) { echo json_encode(['ok' => false, 'msg' => 'El nombre es obligatorio']); break; }

        $dup = $pdo->prepare("SELECT id_categoria FROM categorias_repuesto WHERE nombre = ?");
        $dup->execute([$nombre]);
        if ($dup->fetch()) { echo json_encode(['ok' => false, 'msg' => 'Ya existe una categoría con ese nombre']); break; }

        $pdo->prepare("INSERT INTO categorias_repuesto (nombre, descripcion) VALUES (?, ?)")
            ->execute([$nombre, $desc ?: null]);

        echo json_encode(['ok' => true, 'msg' => 'Categoría creada correctamente', 'id' => $pdo->lastInsertId()]);
        break;

    // ── EDITAR CATEGORÍA ─────────────────────────────────────────────
    case 'editar_categoria':
        $id     = intval($_POST['id_categoria'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $desc   = trim($_POST['descripcion'] ?? '');

        if (!$id || !$nombre) { echo json_encode(['ok' => false, 'msg' => 'Datos inválidos']); break; }

        $dup = $pdo->prepare("SELECT id_categoria FROM categorias_repuesto WHERE nombre = ? AND id_categoria != ?");
        $dup->execute([$nombre, $id]);
        if ($dup->fetch()) { echo json_encode(['ok' => false, 'msg' => 'Nombre duplicado en otra categoría']); break; }

        $pdo->prepare("UPDATE categorias_repuesto SET nombre = ?, descripcion = ? WHERE id_categoria = ?")
            ->execute([$nombre, $desc ?: null, $id]);

        echo json_encode(['ok' => true, 'msg' => 'Categoría actualizada correctamente']);
        break;

    // ── DEFAULT ──────────────────────────────────────────────────────
    default:
        echo json_encode(['ok' => false, 'msg' => "Acción desconocida: $action"]);
}

// ═══════════════════════════════════════════════════════════════════
//  HELPERS PRIVADOS
// ═══════════════════════════════════════════════════════════════════

/**
 * Registra un movimiento en movimientos_inventario.
 * Se usa para stock inicial al crear y para ajustes manuales.
 * (El stock de órdenes lo manejan los triggers de BD.)
 */
function _registrarMovimiento(PDO $pdo, int $idRepuesto, string $tipo, int $cantidad,
                               int $anterior, int $nuevo,
                               ?string $referencia = null, ?string $motivo = null,
                               ?int $idUsuario = null): void
{
    $pdo->prepare("
        INSERT INTO movimientos_inventario
            (id_repuesto, tipo, cantidad, stock_anterior, stock_nuevo, referencia, motivo, id_usuario)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$idRepuesto, $tipo, $cantidad, $anterior, $nuevo, $referencia, $motivo, $idUsuario]);
}

/**
 * Recalcula subtotal + impuestos + total de una orden a partir de sus repuestos.
 * El campo subtotal de ordenes_trabajo representa la mano de obra;
 * aquí sólo actualizamos el total sumando repuestos.
 */
function _actualizarTotalOrden(PDO $pdo, int $idOrden): void
{
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(subtotal), 0) AS total_rep
        FROM orden_repuestos WHERE id_orden = ?");
    $stmt->execute([$idOrden]);
    $totalRepuestos = (float)$stmt->fetchColumn();

    // Obtener subtotal (mano de obra) y descuento actuales
    $stmtOrden = $pdo->prepare("SELECT subtotal, descuento FROM ordenes_trabajo WHERE id = ?");
    $stmtOrden->execute([$idOrden]);
    $orden = $stmtOrden->fetch();

    if (!$orden) return;

    $subtotalManoObra = (float)$orden['subtotal'];
    $descuento        = (float)$orden['descuento'];
    $baseImponible    = ($subtotalManoObra + $totalRepuestos) - $descuento;
    $impuestos        = round($baseImponible * 0.19, 2);   // IVA 19%
    $total            = round($baseImponible + $impuestos, 2);

    $pdo->prepare("
        UPDATE ordenes_trabajo
        SET impuestos = ?, total = ?, updated_at = NOW()
        WHERE id = ?")
        ->execute([$impuestos, $total, $idOrden]);
}