<?php
/**
 * Controlador de Estadísticas - AutoSync
 * Provee datos reales para el Dashboard del Administrador
 * GET /controllers/cstats.php?action=dashboard
 */

if (!defined('MODEL_PATH')) {
    require_once dirname(__DIR__) . '/config/config.php';
}
require_once dirname(__DIR__) . '/includes/auth_middleware.php';

header('Content-Type: application/json; charset=utf-8');

function getConn(): PDO {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

function dashboard(): void {
    verificarAcceso(['admin']);
    $db = getConn();
    $hoy = date('Y-m-d');
    $mesInicio = date('Y-m-01');

    // ── Citas hoy ──
    $stmt = $db->prepare("SELECT COUNT(*) FROM citas WHERE DATE(fecha_cita) = :hoy");
    $stmt->execute(['hoy' => $hoy]);
    $citasHoy = (int)$stmt->fetchColumn();

    // ── Citas ayer (para % comparación) ──
    $stmt = $db->prepare("SELECT COUNT(*) FROM citas WHERE DATE(fecha_cita) = DATE_SUB(:hoy, INTERVAL 1 DAY)");
    $stmt->execute(['hoy' => $hoy]);
    $citasAyer = (int)$stmt->fetchColumn();

    // ── Órdenes activas (desde ordenes_trabajo) ──
    $stmt = $db->query("SELECT COUNT(*) FROM ordenes_trabajo WHERE estado IN ('pendiente','en_proceso','esperando_repuestos')");
    $ordenesActivas = (int)$stmt->fetchColumn();

    // ── Órdenes semana pasada ──
    $stmt = $db->prepare("SELECT COUNT(*) FROM ordenes_trabajo WHERE estado IN ('pendiente','en_proceso','esperando_repuestos')
                          AND created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
                          AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $stmt->execute();
    $ordenesSemPasada = (int)$stmt->fetchColumn();

    // ── Total clientes ──
    $stmt = $db->query("SELECT COUNT(*) FROM clientes WHERE estado = 'activo'");
    $totalClientes = (int)$stmt->fetchColumn();

    // ── Clientes nuevos este mes ──
    $stmt = $db->prepare("SELECT COUNT(*) FROM clientes WHERE created_at >= :inicio");
    $stmt->execute(['inicio' => $mesInicio]);
    $clientesNuevosMes = (int)$stmt->fetchColumn();

    // ── Vehículos registrados ──
    $stmt = $db->query("SELECT COUNT(*) FROM vehiculos WHERE estado = 'activo'");
    $totalVehiculos = (int)$stmt->fetchColumn();

    // ── Vehículos nuevos este mes ──
    $stmt = $db->prepare("SELECT COUNT(*) FROM vehiculos WHERE created_at >= :inicio");
    $stmt->execute(['inicio' => $mesInicio]);
    $vehiculosNuevosMes = (int)$stmt->fetchColumn();

    // ── Personal activo (mecánicos activos) ──
    $stmt = $db->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'mecanico' AND estado = 'activo'");
    $personalActivo = (int)$stmt->fetchColumn();

    // ── Citas pendientes hoy (para alerta) ──
    $stmt = $db->prepare("SELECT COUNT(*) FROM citas WHERE DATE(fecha_cita) = :hoy AND estado = 'pendiente'");
    $stmt->execute(['hoy' => $hoy]);
    $citasPendientesHoy = (int)$stmt->fetchColumn();

    // ── Últimas 5 citas del día ──
    $stmt = $db->prepare("
        SELECT c.id, c.hora_cita, c.tipo_servicio, c.estado,
               CONCAT(cl.nombre,' ',cl.apellido) AS cliente_nombre,
               v.placa, v.marca, v.modelo
        FROM citas c
        JOIN clientes cl ON c.cliente_id = cl.id
        JOIN vehiculos v  ON c.vehiculo_id = v.id
        WHERE DATE(c.fecha_cita) = :hoy
        ORDER BY c.hora_cita ASC
        LIMIT 5
    ");
    $stmt->execute(['hoy' => $hoy]);
    $citasDelDia = $stmt->fetchAll();

    // ── Calcular trends ──
    $trendCitas   = $citasAyer > 0 ? round((($citasHoy - $citasAyer) / $citasAyer) * 100) : 0;
    $trendOrdenes = $ordenesSemPasada > 0 ? round((($ordenesActivas - $ordenesSemPasada) / $ordenesSemPasada) * 100) : 0;

    echo json_encode([
        'success' => true,
        'data' => [
            'citas_hoy'            => $citasHoy,
            'citas_pendientes_hoy' => $citasPendientesHoy,
            'trend_citas'          => $trendCitas,
            'ordenes_activas'      => $ordenesActivas,
            'trend_ordenes'        => $trendOrdenes,
            'total_clientes'       => $totalClientes,
            'clientes_nuevos_mes'  => $clientesNuevosMes,
            'total_vehiculos'      => $totalVehiculos,
            'vehiculos_nuevos_mes' => $vehiculosNuevosMes,
            'personal_activo'      => $personalActivo,
            'citas_del_dia'        => $citasDelDia,
        ]
    ]);
}

function reporte(): void {
    verificarAcceso(['admin']);
    $db = getConn();

    // ── Período ──
    $periodo = $_GET['periodo'] ?? 'mes';
    $estado  = $_GET['estado']  ?? '';
    $desde   = $_GET['desde']   ?? '';
    $hasta   = $_GET['hasta']   ?? '';

    // Calcular fechas según período
    if ($desde && $hasta) {
        $fechaDesde = $desde . ' 00:00:00';
        $fechaHasta = $hasta . ' 23:59:59';
    } else {
        $fechaHasta = date('Y-m-d 23:59:59');
        switch ($periodo) {
            case 'trimestre': $fechaDesde = date('Y-m-d', strtotime('-3 months')) . ' 00:00:00'; break;
            case 'semestre':  $fechaDesde = date('Y-m-d', strtotime('-6 months')) . ' 00:00:00'; break;
            case 'anio':      $fechaDesde = date('Y-01-01 00:00:00'); break;
            case 'todo':      $fechaDesde = '2000-01-01 00:00:00'; break;
            default:          $fechaDesde = date('Y-m-01 00:00:00'); break; // mes
        }
    }

    // ── Condiciones WHERE ──
    $whereParts = ['o.created_at BETWEEN :desde AND :hasta'];
    $params     = ['desde' => $fechaDesde, 'hasta' => $fechaHasta];
    if ($estado) { $whereParts[] = 'o.estado = :estado'; $params['estado'] = $estado; }
    $where = implode(' AND ', $whereParts);

    // ── Listado de órdenes ──
    $stmt = $db->prepare("
        SELECT o.numero_orden, o.fecha_ingreso, o.trabajos_realizar, o.estado,
               o.subtotal, o.descuento, o.impuestos, o.total,
               CONCAT(c.nombre,' ',c.apellido) AS cliente_nombre,
               CONCAT(v.marca,' ',v.modelo,' ',v.anio) AS vehiculo_desc,
               v.placa,
               u.nombre AS mecanico_nombre
        FROM ordenes_trabajo o
        JOIN clientes c  ON o.cliente_id = c.id
        JOIN vehiculos v ON o.vehiculo_id = v.id
        LEFT JOIN usuarios u ON o.mecanico_asignado = u.id
        WHERE $where
        ORDER BY o.created_at DESC
    ");
    $stmt->execute($params);
    $ordenes = $stmt->fetchAll();

    // ── KPIs ──
    $totalOrdenes    = count($ordenes);
    $facturacionTotal = array_sum(array_column($ordenes, 'total'));
    $completadas     = count(array_filter($ordenes, fn($o) => in_array($o['estado'], ['completada','entregada'])));
    $canceladas      = count(array_filter($ordenes, fn($o) => $o['estado'] === 'cancelada'));
    $clientesUnicos  = count(array_unique(array_column($ordenes, 'cliente_nombre')));

    // Activas (global, sin filtro de fecha)
    $stmtAct = $db->query("SELECT COUNT(*) FROM ordenes_trabajo WHERE estado IN ('pendiente','en_proceso','esperando_repuestos')");
    $activas = (int)$stmtAct->fetchColumn();

    // ── Por estado ──
    $stmt = $db->prepare("
        SELECT estado, COUNT(*) AS total
        FROM ordenes_trabajo o
        WHERE $where
        GROUP BY estado ORDER BY total DESC
    ");
    $stmt->execute($params);
    $porEstado = $stmt->fetchAll();

    // ── Facturación por mes ──
    $stmt = $db->prepare("
        SELECT MONTH(fecha_ingreso) AS mes, SUM(total) AS total
        FROM ordenes_trabajo o
        WHERE $where
        GROUP BY MONTH(fecha_ingreso)
        ORDER BY mes ASC
    ");
    $stmt->execute($params);
    $porMes = $stmt->fetchAll();

    // ── Stock bajo ──
    $stmtStock = $db->query("
        SELECT r.codigo, r.nombre, r.stock_actual, r.stock_minimo,
               c.nombre AS categoria
        FROM repuestos r
        LEFT JOIN categorias_repuesto c ON c.id_categoria = r.id_categoria
        WHERE r.stock_actual <= r.stock_minimo AND r.estado = 1
        ORDER BY (r.stock_minimo - r.stock_actual) DESC
    ");
    $stockBajo = $stmtStock->fetchAll();

    echo json_encode([
        'success' => true,
        'data' => [
            'total_ordenes'    => $totalOrdenes,
            'facturacion_total'=> $facturacionTotal,
            'completadas'      => $completadas,
            'canceladas'       => $canceladas,
            'activas'          => $activas,
            'clientes_unicos'  => $clientesUnicos,
            'ordenes'          => $ordenes,
            'por_estado'       => $porEstado,
            'por_mes'          => $porMes,
            'stock_bajo'       => $stockBajo,
        ]
    ]);
}

$action = $_GET['action'] ?? '';
switch ($action) {
    case 'dashboard': dashboard(); break;
    case 'reporte':   reporte();   break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Acción no reconocida']);
}