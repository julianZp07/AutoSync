<?php
/**
 * views/crud/recibo.php — AutoSync
 * Recibo/Factura de Orden de Trabajo
 * Acceso: admin (completo) | cliente (sus órdenes) | mecánico (sin totales)
 */

// ── Config ────────────────────────────────────────────────────────
$configPath = __DIR__;
for ($i = 0; $i < 5; $i++) {
    if (file_exists($configPath . '/config/config.php')) {
        require_once $configPath . '/config/config.php';
        break;
    }
    $configPath = dirname($configPath);
}
if (session_status() === PHP_SESSION_NONE) session_start();

// ── Auth ──────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/views/login.php');
    exit();
}
$role     = $_SESSION['user_role'] ?? '';
$userId   = (int)$_SESSION['user_id'];
$esAdmin  = ($role === 'admin');
$esCliente = ($role === 'cliente');

if (!in_array($role, ['admin', 'mecanico', 'cliente'])) {
    header('Location: ' . BASE_URL . '/views/login.php');
    exit();
}

// ── ID de orden ───────────────────────────────────────────────────
$ordenId = (int)($_GET['id'] ?? 0);
if (!$ordenId) {
    die('<p style="font-family:sans-serif;padding:40px;color:red">❌ ID de orden no especificado.</p>');
}

// ── BD ────────────────────────────────────────────────────────────
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    die('<p style="font-family:sans-serif;padding:40px;color:red">Error de conexión: ' . htmlspecialchars($e->getMessage()) . '</p>');
}

// ── Cargar orden ──────────────────────────────────────────────────
$stmtOrden = $pdo->prepare("
    SELECT o.*,
           CONCAT(c.nombre, ' ', c.apellido)         AS cliente_nombre,
           c.email                                   AS cliente_email,
           c.telefono                                AS cliente_telefono,
           c.numero_documento                        AS cliente_documento,
           c.tipo_documento                          AS cliente_tipo_doc,
           CONCAT(v.marca,' ',v.modelo,' ',v.anio)   AS vehiculo_desc,
           v.placa,
           v.color,
           u.nombre                                  AS mecanico_nombre
    FROM ordenes_trabajo o
    JOIN clientes c  ON o.cliente_id  = c.id
    JOIN vehiculos v ON o.vehiculo_id = v.id
    LEFT JOIN usuarios u ON o.mecanico_asignado = u.id
    WHERE o.id = ?
    LIMIT 1
");
$stmtOrden->execute([$ordenId]);
$orden = $stmtOrden->fetch();

if (!$orden) {
    die('<p style="font-family:sans-serif;padding:40px;color:red">❌ Orden no encontrada.</p>');
}

// Verificar permisos de acceso a esta orden
if ($esCliente) {
    // Buscar el cliente vinculado al usuario actual
    $stmtCli = $pdo->prepare("SELECT id FROM clientes WHERE email = (SELECT email FROM usuarios WHERE id = ?) LIMIT 1");
    $stmtCli->execute([$userId]);
    $clienteRow = $stmtCli->fetch();
    if (!$clienteRow || (int)$orden['cliente_id'] !== (int)$clienteRow['id']) {
        die('<p style="font-family:sans-serif;padding:40px;color:red">❌ Acceso denegado.</p>');
    }
}

// ── Cargar repuestos de la orden ──────────────────────────────────
$stmtRep = $pdo->prepare("
    SELECT or2.*, r.codigo, r.nombre AS repuesto, r.unidad_medida
    FROM orden_repuestos or2
    JOIN repuestos r ON r.id_repuesto = or2.id_repuesto
    WHERE or2.id_orden = ?
    ORDER BY or2.created_at ASC
");
$stmtRep->execute([$ordenId]);
$repuestos = $stmtRep->fetchAll();

// ── Calcular totales correctamente ────────────────────────────────
// subtotal = mano de obra (guardado en ordenes_trabajo.subtotal)
// total_repuestos = suma de orden_repuestos.subtotal
// base = subtotal_mano_obra + total_repuestos - descuento
// impuestos = base * 19%
// total = base + impuestos

$subtotalManoObra  = (float)$orden['subtotal'];
$descuento         = (float)$orden['descuento'];
$totalRepuestos    = array_sum(array_column($repuestos, 'subtotal'));
$baseImponible     = ($subtotalManoObra + $totalRepuestos) - $descuento;
$impuestos         = round($baseImponible * 0.19, 2);
$total             = round($baseImponible + $impuestos, 2);

// Si el total en BD ya está guardado y difiere, usamos el recalculado (más confiable)
// Solo confiar en BD si mano de obra > 0, de lo contrario usar cálculo en tiempo real

$fechaEmision = date('d/m/Y H:i');

function fmt(float $n): string {
    return '$ ' . number_format($n, 0, ',', '.');
}
function fDate(?string $d): string {
    if (!$d) return '—';
    try {
        $dt = new DateTime($d);
        return $dt->format('d/m/Y H:i');
    } catch (Exception) { return $d; }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recibo #<?= htmlspecialchars($orden['numero_orden']) ?> — AutoSync</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: 'Segoe UI', Arial, sans-serif;
      background: #f0f4f8;
      color: #1a202c;
      font-size: 13px;
      line-height: 1.5;
    }

    /* ── Barra de acciones (no imprimible) ── */
    .toolbar-print {
      background: #1e3a5f;
      color: #fff;
      padding: 12px 32px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
    }
    .toolbar-print h1 { font-size: 1rem; font-weight: 600; }
    .toolbar-print .actions { display: flex; gap: 10px; }
    .btn-print {
      background: #3b82f6;
      color: #fff;
      border: none;
      padding: 8px 20px;
      border-radius: 6px;
      cursor: pointer;
      font-size: .85rem;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 6px;
      text-decoration: none;
      transition: background .2s;
    }
    .btn-print:hover { background: #2563eb; }
    .btn-back {
      background: rgba(255,255,255,0.12);
      color: #fff;
      border: 1px solid rgba(255,255,255,0.25);
      padding: 8px 16px;
      border-radius: 6px;
      cursor: pointer;
      font-size: .85rem;
      text-decoration: none;
      transition: background .2s;
    }
    .btn-back:hover { background: rgba(255,255,255,0.22); }

    /* ── Contenedor del recibo ── */
    .page {
      max-width: 820px;
      margin: 28px auto;
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 4px 24px rgba(0,0,0,0.10);
      overflow: hidden;
    }

    /* ── Cabecera ── */
    .recibo-header {
      background: linear-gradient(135deg, #0f2d5e 0%, #1e4d8c 100%);
      color: #fff;
      padding: 32px 40px 24px;
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 24px;
    }
    .empresa-info .logo {
      font-size: 1.6rem;
      font-weight: 800;
      letter-spacing: -0.5px;
      margin-bottom: 4px;
    }
    .empresa-info .logo span { color: #60a5fa; }
    .empresa-info p { font-size: .78rem; opacity: .75; margin-top: 2px; }

    .recibo-meta { text-align: right; }
    .recibo-meta .numero {
      font-size: 1.3rem;
      font-weight: 700;
      letter-spacing: 0.5px;
      color: #93c5fd;
    }
    .recibo-meta .tipo-doc {
      font-size: .72rem;
      text-transform: uppercase;
      letter-spacing: 1px;
      opacity: .6;
      margin-bottom: 4px;
    }
    .recibo-meta .fecha { font-size: .78rem; opacity: .75; margin-top: 6px; }

    /* ── Estado badge ── */
    .estado-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 4px 14px;
      border-radius: 20px;
      font-size: .75rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .5px;
      margin-top: 8px;
    }
    .estado-pendiente           { background: rgba(245,158,11,.18);  color: #f59e0b; }
    .estado-en_proceso          { background: rgba(139,92,246,.18);  color: #a78bfa; }
    .estado-esperando_repuestos { background: rgba(59,130,246,.18);  color: #60a5fa; }
    .estado-completada          { background: rgba(34,197,94,.18);   color: #22c55e; }
    .estado-entregada           { background: rgba(34,197,94,.18);   color: #22c55e; }
    .estado-cancelada           { background: rgba(239,68,68,.18);   color: #ef4444; }

    /* ── Secciones info ── */
    .info-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 0;
      border-bottom: 1px solid #e2e8f0;
    }
    .info-box {
      padding: 22px 40px;
      border-right: 1px solid #e2e8f0;
    }
    .info-box:last-child { border-right: none; }
    .info-box h3 {
      font-size: .68rem;
      text-transform: uppercase;
      letter-spacing: 1px;
      color: #64748b;
      margin-bottom: 10px;
      font-weight: 600;
    }
    .info-box p { font-size: .83rem; color: #374151; margin-bottom: 4px; }
    .info-box strong { color: #1e293b; font-weight: 600; }

    /* ── Detalles del trabajo ── */
    .trabajo-section {
      padding: 20px 40px;
      border-bottom: 1px solid #e2e8f0;
      background: #fafbff;
    }
    .trabajo-section h3 {
      font-size: .68rem;
      text-transform: uppercase;
      letter-spacing: 1px;
      color: #64748b;
      margin-bottom: 8px;
      font-weight: 600;
    }
    .trabajo-section p {
      font-size: .85rem;
      color: #374151;
      white-space: pre-wrap;
    }
    .trabajo-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
    }

    /* ── Tabla de repuestos ── */
    .tabla-section { padding: 24px 40px; border-bottom: 1px solid #e2e8f0; }
    .tabla-section h3 {
      font-size: .68rem;
      text-transform: uppercase;
      letter-spacing: 1px;
      color: #64748b;
      margin-bottom: 12px;
      font-weight: 600;
    }
    table.items {
      width: 100%;
      border-collapse: collapse;
      font-size: .82rem;
    }
    table.items thead th {
      background: #f1f5f9;
      color: #475569;
      font-weight: 600;
      font-size: .72rem;
      text-transform: uppercase;
      letter-spacing: .5px;
      padding: 9px 12px;
      border-bottom: 2px solid #e2e8f0;
      text-align: left;
    }
    table.items thead th.right { text-align: right; }
    table.items tbody td {
      padding: 10px 12px;
      border-bottom: 1px solid #f1f5f9;
      color: #374151;
    }
    table.items tbody tr:last-child td { border-bottom: none; }
    table.items tbody tr:hover { background: #fafbff; }
    table.items td.right { text-align: right; }
    table.items td.center { text-align: center; }
    .cod { font-family: monospace; font-size: .78rem; color: #64748b; }
    .empty-rep {
      text-align: center;
      color: #94a3b8;
      padding: 24px;
      font-style: italic;
    }

    /* ── Totales ── */
    .totales-section {
      padding: 20px 40px 28px;
      display: flex;
      justify-content: flex-end;
    }
    .totales-box { width: 300px; }
    .totales-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 6px 0;
      font-size: .85rem;
      color: #374151;
      border-bottom: 1px solid #f1f5f9;
    }
    .totales-row:last-child { border-bottom: none; }
    .totales-row.subtotal-mo { color: #64748b; }
    .totales-row.descuento { color: #ef4444; }
    .totales-row.impuestos { color: #64748b; }
    .totales-row.total-final {
      background: #0f2d5e;
      color: #fff;
      padding: 10px 14px;
      border-radius: 8px;
      font-size: 1rem;
      font-weight: 700;
      margin-top: 8px;
      border-bottom: none;
    }
    .totales-row span:last-child { font-weight: 600; }

    /* ── Pie ── */
    .recibo-footer {
      background: #f8fafc;
      border-top: 1px solid #e2e8f0;
      padding: 16px 40px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: .75rem;
      color: #94a3b8;
    }
    .recibo-footer .watermark {
      font-weight: 700;
      color: #cbd5e1;
      font-size: .85rem;
      letter-spacing: 1px;
    }

    /* ── Print ── */
    @media print {
      body { background: #fff; font-size: 12px; }
      .toolbar-print { display: none !important; }
      .page {
        max-width: 100%;
        margin: 0;
        box-shadow: none;
        border-radius: 0;
      }
      table.items tbody tr:hover { background: transparent; }
      .totales-row.total-final { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      .recibo-header { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
  </style>
</head>
<body>

<!-- Barra de acciones (no imprime) -->
<div class="toolbar-print">
  <h1>📄 Recibo de Orden de Trabajo</h1>
  <div class="actions">
    <a href="javascript:history.back()" class="btn-back">← Volver</a>
    <button class="btn-print" onclick="window.print()">🖨 Imprimir / Guardar PDF</button>
  </div>
</div>

<!-- Recibo -->
<div class="page">

  <!-- Cabecera -->
  <div class="recibo-header">
    <div class="empresa-info">
      <div class="logo">Auto<span>Sync</span></div>
      <p>Taller de Servicio Automotriz</p>
      <p>NIT: 900.000.000-0</p>
      <p>Tel: +57 300 000 0000</p>
      <div class="estado-badge estado-<?= htmlspecialchars($orden['estado']) ?>">
        <?php
        $estadoLabels = [
            'pendiente'           => '⏳ Pendiente',
            'en_proceso'          => '🔧 En Proceso',
            'esperando_repuestos' => '📦 Esp. Repuestos',
            'completada'          => '✅ Completada',
            'entregada'           => '✔ Entregada',
            'cancelada'           => '✕ Cancelada',
        ];
        echo $estadoLabels[$orden['estado']] ?? htmlspecialchars($orden['estado']);
        ?>
      </div>
    </div>
    <div class="recibo-meta">
      <div class="tipo-doc">Orden de Trabajo</div>
      <div class="numero"><?= htmlspecialchars($orden['numero_orden']) ?></div>
      <div class="fecha">Emitido: <?= $fechaEmision ?></div>
      <?php if ($orden['fecha_ingreso']): ?>
      <div class="fecha">Ingreso: <?= fDate($orden['fecha_ingreso']) ?></div>
      <?php endif; ?>
      <?php if ($orden['fecha_salida']): ?>
      <div class="fecha">Salida: <?= fDate($orden['fecha_salida']) ?></div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Info cliente + vehículo -->
  <div class="info-grid">
    <div class="info-box">
      <h3>👤 Cliente</h3>
      <p><strong><?= htmlspecialchars($orden['cliente_nombre']) ?></strong></p>
      <p><?= htmlspecialchars($orden['cliente_tipo_doc']) ?>: <?= htmlspecialchars($orden['cliente_documento']) ?></p>
      <?php if ($orden['cliente_email']): ?>
      <p><?= htmlspecialchars($orden['cliente_email']) ?></p>
      <?php endif; ?>
      <?php if ($orden['cliente_telefono']): ?>
      <p>📞 <?= htmlspecialchars($orden['cliente_telefono']) ?></p>
      <?php endif; ?>
    </div>
    <div class="info-box">
      <h3>🚗 Vehículo</h3>
      <p><strong><?= htmlspecialchars($orden['placa']) ?></strong> — <?= htmlspecialchars($orden['vehiculo_desc']) ?></p>
      <?php if ($orden['color']): ?>
      <p>Color: <?= htmlspecialchars($orden['color']) ?></p>
      <?php endif; ?>
      <?php if ($orden['kilometraje_ingreso']): ?>
      <p>Kilometraje: <?= number_format($orden['kilometraje_ingreso']) ?> km</p>
      <?php endif; ?>
      <?php if ($orden['mecanico_nombre']): ?>
      <p>Mecánico: <?= htmlspecialchars($orden['mecanico_nombre']) ?></p>
      <?php endif; ?>
      <?php if ($orden['fecha_estimada_salida']): ?>
      <p>Est. salida: <?= fDate($orden['fecha_estimada_salida']) ?></p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Trabajos y diagnóstico -->
  <div class="trabajo-section">
    <div class="trabajo-grid">
      <div>
        <h3>🔧 Trabajos a Realizar</h3>
        <p><?= nl2br(htmlspecialchars($orden['trabajos_realizar'])) ?></p>
      </div>
      <?php if ($orden['diagnostico']): ?>
      <div>
        <h3>🔍 Diagnóstico</h3>
        <p><?= nl2br(htmlspecialchars($orden['diagnostico'])) ?></p>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Tabla de repuestos -->
  <div class="tabla-section">
    <h3>🔩 Repuestos Utilizados</h3>
    <table class="items">
      <thead>
        <tr>
          <th>Código</th>
          <th>Repuesto</th>
          <th class="right">Cant.</th>
          <th class="right">P. Unitario</th>
          <th class="right">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($repuestos)): ?>
        <tr><td colspan="5" class="empty-rep">Sin repuestos registrados en esta orden</td></tr>
        <?php else: ?>
          <?php foreach ($repuestos as $rep): ?>
          <tr>
            <td><span class="cod"><?= htmlspecialchars($rep['codigo']) ?></span></td>
            <td>
              <strong><?= htmlspecialchars($rep['repuesto']) ?></strong><br>
              <span style="font-size:.72rem;color:#94a3b8"><?= htmlspecialchars($rep['unidad_medida']) ?></span>
            </td>
            <td class="right"><?= $rep['cantidad'] ?></td>
            <td class="right"><?= fmt((float)$rep['precio_unitario']) ?></td>
            <td class="right"><strong><?= fmt((float)$rep['subtotal']) ?></strong></td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Totales -->
  <?php if (!($role === 'mecanico')): ?>
  <div class="totales-section">
    <div class="totales-box">
      <?php if ($subtotalManoObra > 0): ?>
      <div class="totales-row subtotal-mo">
        <span>Mano de obra</span>
        <span><?= fmt($subtotalManoObra) ?></span>
      </div>
      <?php endif; ?>
      <?php if ($totalRepuestos > 0): ?>
      <div class="totales-row">
        <span>Total repuestos</span>
        <span><?= fmt($totalRepuestos) ?></span>
      </div>
      <?php endif; ?>
      <?php if ($descuento > 0): ?>
      <div class="totales-row descuento">
        <span>Descuento</span>
        <span>− <?= fmt($descuento) ?></span>
      </div>
      <?php endif; ?>
      <div class="totales-row impuestos">
        <span>IVA (19%)</span>
        <span><?= fmt($impuestos) ?></span>
      </div>
      <div class="totales-row total-final">
        <span>TOTAL</span>
        <span><?= fmt($total) ?></span>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Pie -->
  <div class="recibo-footer">
    <div>
      <p>Generado el <?= $fechaEmision ?> por <?= htmlspecialchars($_SESSION['user_name'] ?? 'Sistema') ?></p>
      <p>Este documento es un comprobante de servicio. No tiene validez como factura fiscal.</p>
    </div>
    <div class="watermark">AUTOSYNC</div>
  </div>

</div><!-- /page -->

</body>
</html>