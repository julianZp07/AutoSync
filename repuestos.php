<?php
// views/crud/repuestos.php — AutoSync
// Autónomo: carga sus propios datos, no necesita controlador externo.

// ── Buscar config.php ─────────────────────────────────────────────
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
$role    = $_SESSION['user_role'] ?? '';
$esAdmin = ($role === 'admin');

if (!in_array($role, ['admin', 'mecanico'])) {
    header('Location: ' . BASE_URL . '/views/login.php');
    exit();
}

// ── BD ────────────────────────────────────────────────────────────
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    die('<p style="color:red;font-family:sans-serif;padding:20px">Error de conexión: ' . htmlspecialchars($e->getMessage()) . '</p>');
}

// ── Cargar datos ──────────────────────────────────────────────────
$tablaExiste = $pdo->query("SHOW TABLES LIKE 'repuestos'")->rowCount() > 0;

if (!$tablaExiste) {
    $repuestos  = [];
    $categorias = [];
    $stockBajo  = [];
    $stats      = ['total_repuestos' => 0, 'valor_inventario' => 0, 'stock_bajo' => 0, 'total_categorias' => 0];
    $avisoTabla = true;
} else {
    $avisoTabla = false;

    $repuestos = $pdo->query("
        SELECT r.*, c.nombre AS categoria
        FROM repuestos r
        LEFT JOIN categorias_repuesto c ON c.id_categoria = r.id_categoria
        ORDER BY r.nombre ASC
    ")->fetchAll();

    $categorias = $pdo->query("
        SELECT * FROM categorias_repuesto WHERE estado = 1 ORDER BY nombre ASC
    ")->fetchAll();

    $stats = $pdo->query("
        SELECT
            SUM(CASE WHEN estado = 1 THEN 1 ELSE 0 END)                                    AS total_repuestos,
            SUM(CASE WHEN estado = 1 THEN precio_costo * stock_actual ELSE 0 END)           AS valor_inventario,
            SUM(CASE WHEN stock_actual <= stock_minimo AND estado = 1 THEN 1 ELSE 0 END)    AS stock_bajo,
            (SELECT COUNT(*) FROM categorias_repuesto WHERE estado = 1)                     AS total_categorias
        FROM repuestos
    ")->fetch();

    $stockBajo = $pdo->query("
        SELECT nombre FROM repuestos
        WHERE stock_actual <= stock_minimo AND estado = 1
        ORDER BY nombre ASC
    ")->fetchAll();
}

// Variables requeridas por crud_header.php
$pageTitle    = 'Inventario de Repuestos';
$pageIcon     = '🔩';
$iconBg       = 'rgba(99,102,241,0.15)';
$iconColor    = '#818cf8';
$allowedRoles = ['admin', 'mecanico'];
?>
<?php include __DIR__ . '/crud_header.php'; ?>

<!-- Bootstrap inyectado aquí — garantiza que cargue sin importar el estado del header -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<style>
  /* Tema oscuro para Bootstrap dentro del layout de AutoSync */
  body { background-color: #0d1117 !important; color: #e2e8f0 !important; }
  .card { background-color: #0f1d3d !important; border-color: rgba(59,130,246,0.2) !important; color: #e2e8f0 !important; }
  .table { color: #e2e8f0 !important; }
  .table-dark { background-color: #070e20 !important; }
  .table-hover tbody tr:hover { background-color: rgba(59,130,246,0.08) !important; color: #e2e8f0 !important; }
  .form-control, .form-select { background-color: #0c1630 !important; border-color: rgba(59,130,246,0.25) !important; color: #e2e8f0 !important; }
  .form-control::placeholder { color: #4b6a9a !important; }
  .modal-content { background-color: #0f1d3d !important; color: #e2e8f0 !important; border-color: rgba(59,130,246,0.3) !important; }
  .modal-header { border-bottom-color: rgba(59,130,246,0.2) !important; }
  .modal-footer { border-top-color: rgba(59,130,246,0.2) !important; }
  .text-muted { color: #94a3b8 !important; }
  code { color: #60a5fa; background: rgba(59,130,246,0.1); padding: 2px 6px; border-radius: 4px; }
</style>

<?php if (!empty($avisoTabla)): ?>
<div class="container-fluid px-4 mt-4">
  <div class="alert alert-warning">
    <strong>⚠️ Las tablas de repuestos no existen aún.</strong>
    Ejecuta <code>autosync_caso7_patch.sql</code> en tu base de datos para crearlas.
  </div>
</div>
<?php endif; ?>

<div class="container-fluid px-4">

  <!-- ENCABEZADO -->
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h2 class="mb-0"><i class="bi bi-box-seam me-2"></i>Inventario de Repuestos</h2>
      <small class="text-muted">Gestión de piezas y materiales del taller</small>
    </div>
    <?php if ($esAdmin): ?>
    <div class="d-flex gap-2">
      <button class="btn btn-outline-secondary" onclick="abrirModalCategoria()">
        <i class="bi bi-tags me-1"></i>Categorías
      </button>
      <button class="btn btn-outline-info" onclick="abrirModalStock()">
        <i class="bi bi-arrow-left-right me-1"></i>Ajustar Stock
      </button>
      <button class="btn btn-primary" onclick="abrirModalRepuesto()">
        <i class="bi bi-plus-circle me-1"></i>Nuevo Repuesto
      </button>
    </div>
    <?php endif; ?>
  </div>

  <!-- ESTADÍSTICAS -->
  <div class="row g-3 mb-4">
    <div class="col-md-3">
      <div class="card border-0 shadow-sm">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="bg-primary bg-opacity-10 rounded-3 p-3">
            <i class="bi bi-box-seam fs-4 text-primary"></i>
          </div>
          <div>
            <div class="fs-4 fw-bold"><?= $stats['total_repuestos'] ?? 0 ?></div>
            <div class="text-muted small">Repuestos activos</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card border-0 shadow-sm">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="bg-success bg-opacity-10 rounded-3 p-3">
            <i class="bi bi-currency-dollar fs-4 text-success"></i>
          </div>
          <div>
            <div class="fs-4 fw-bold">$<?= number_format($stats['valor_inventario'] ?? 0, 2) ?></div>
            <div class="text-muted small">Valor en inventario</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card border-0 shadow-sm <?= ($stats['stock_bajo'] ?? 0) > 0 ? 'border-warning' : '' ?>">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="bg-warning bg-opacity-10 rounded-3 p-3">
            <i class="bi bi-exclamation-triangle fs-4 text-warning"></i>
          </div>
          <div>
            <div class="fs-4 fw-bold text-warning"><?= $stats['stock_bajo'] ?? 0 ?></div>
            <div class="text-muted small">Stock bajo</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card border-0 shadow-sm">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="bg-info bg-opacity-10 rounded-3 p-3">
            <i class="bi bi-tags fs-4 text-info"></i>
          </div>
          <div>
            <div class="fs-4 fw-bold"><?= $stats['total_categorias'] ?? 0 ?></div>
            <div class="text-muted small">Categorías</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ALERTA STOCK BAJO -->
  <?php if (!empty($stockBajo)): ?>
  <div class="alert alert-warning alert-dismissible fade show d-flex align-items-start gap-2" role="alert">
    <i class="bi bi-exclamation-triangle-fill fs-5 mt-1"></i>
    <div>
      <strong>Stock bajo en <?= count($stockBajo) ?> repuesto(s):</strong>
      <?= implode(', ', array_column($stockBajo, 'nombre')) ?>.
      <?php if ($esAdmin): ?>
        <a href="#" onclick="filtrarStockBajo()" class="alert-link ms-1">Ver afectados</a>
      <?php endif; ?>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php endif; ?>

  <!-- FILTROS -->
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2">
      <div class="row g-2 align-items-center">
        <div class="col-md-4">
          <input type="text" id="buscarRepuesto" class="form-control form-control-sm"
                 placeholder="Buscar por nombre, código o marca...">
        </div>
        <div class="col-md-3">
          <select id="filtroCat" class="form-select form-select-sm">
            <option value="">Todas las categorías</option>
            <?php foreach ($categorias as $cat): ?>
            <option value="<?= $cat['id_categoria'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <select id="filtroEstado" class="form-select form-select-sm">
            <option value="">Todos</option>
            <option value="1">Activos</option>
            <option value="0">Inactivos</option>
            <option value="bajo">Stock bajo</option>
          </select>
        </div>
        <div class="col-md-3 text-end">
          <?php if ($esAdmin): ?>
          <a href="<?= BASE_URL ?>/views/crud/movimientos_inventario.php" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-clock-history me-1"></i>Historial
          </a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- TABLA -->
  <div class="card border-0 shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="tablaRepuestos">
          <thead class="table-dark">
            <tr>
              <th>Código</th>
              <th>Nombre</th>
              <th>Categoría</th>
              <th>Marca</th>
              <th class="text-center">Stock</th>
              <th class="text-center">Mín.</th>
              <?php if ($esAdmin): ?><th class="text-end">Costo</th><?php endif; ?>
              <th class="text-end">P. Venta</th>
              <th class="text-center">Estado</th>
              <th class="text-center">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($repuestos)): ?>
            <tr>
              <td colspan="<?= $esAdmin ? 10 : 9 ?>" class="text-center text-muted py-5">
                <i class="bi bi-inbox fs-1 d-block mb-2 opacity-25"></i>
                No hay repuestos registrados.
                <?php if ($esAdmin): ?>
                <br><a href="#" onclick="abrirModalRepuesto()">Agregar el primero</a>
                <?php endif; ?>
              </td>
            </tr>
            <?php endif; ?>
            <?php foreach ($repuestos as $r): ?>
            <?php $stockAlerta = $r['stock_actual'] <= $r['stock_minimo']; ?>
            <tr data-categoria="<?= $r['id_categoria'] ?>"
                data-estado="<?= $r['estado'] ?>"
                data-stockbajo="<?= $stockAlerta ? '1' : '0' ?>">
              <td><code><?= htmlspecialchars($r['codigo']) ?></code></td>
              <td>
                <div class="fw-semibold"><?= htmlspecialchars($r['nombre']) ?></div>
                <?php if ($r['descripcion']): ?>
                <small class="text-muted"><?= htmlspecialchars(substr($r['descripcion'], 0, 60)) ?><?= strlen($r['descripcion']) > 60 ? '...' : '' ?></small>
                <?php endif; ?>
              </td>
              <td><span class="badge bg-secondary"><?= htmlspecialchars($r['categoria'] ?? '-') ?></span></td>
              <td><?= htmlspecialchars($r['marca'] ?? '-') ?></td>
              <td class="text-center">
                <span class="badge <?= $stockAlerta ? 'bg-danger' : 'bg-success' ?> fs-6">
                  <?= $r['stock_actual'] ?> <?= htmlspecialchars($r['unidad_medida']) ?>
                </span>
              </td>
              <td class="text-center text-muted"><?= $r['stock_minimo'] ?></td>
              <?php if ($esAdmin): ?>
              <td class="text-end">$<?= number_format($r['precio_costo'], 2) ?></td>
              <?php endif; ?>
              <td class="text-end fw-semibold">$<?= number_format($r['precio_venta'], 2) ?></td>
              <td class="text-center">
                <span class="badge <?= $r['estado'] ? 'bg-success' : 'bg-danger' ?>">
                  <?= $r['estado'] ? 'Activo' : 'Inactivo' ?>
                </span>
              </td>
              <td class="text-center">
                <div class="d-flex justify-content-center gap-1">
                  <?php if ($esAdmin): ?>
                  <button class="btn btn-sm btn-outline-primary" title="Editar"
                          onclick="editarRepuesto(<?= $r['id_repuesto'] ?>)">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <button class="btn btn-sm btn-outline-success" title="Ajustar stock"
                          onclick="ajustarStockRepuesto(<?= $r['id_repuesto'] ?>, '<?= htmlspecialchars(addslashes($r['nombre'])) ?>', <?= $r['stock_actual'] ?>)">
                    <i class="bi bi-arrow-left-right"></i>
                  </button>
                  <button class="btn btn-sm btn-outline-danger" title="Desactivar"
                          onclick="eliminarRepuesto(<?= $r['id_repuesto'] ?>, '<?= htmlspecialchars(addslashes($r['nombre'])) ?>')">
                    <i class="bi bi-trash"></i>
                  </button>
                  <?php else: ?>
                  <button class="btn btn-sm btn-outline-secondary" title="Ver detalles"
                          onclick="editarRepuesto(<?= $r['id_repuesto'] ?>)">
                    <i class="bi bi-eye"></i>
                  </button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div><!-- /container -->

<?php include __DIR__ . '/modals_repuestos.php'; ?>

<script>
// FILTROS
const filas = document.querySelectorAll('#tablaRepuestos tbody tr');
function aplicarFiltros() {
  const buscar  = document.getElementById('buscarRepuesto').value.toLowerCase();
  const catFilt = document.getElementById('filtroCat').value;
  const estadoF = document.getElementById('filtroEstado').value;
  filas.forEach(tr => {
    let visible = true;
    if (buscar  && !tr.innerText.toLowerCase().includes(buscar)) visible = false;
    if (catFilt && tr.dataset.categoria !== catFilt)             visible = false;
    if (estadoF === '1'    && tr.dataset.estado !== '1')         visible = false;
    if (estadoF === '0'    && tr.dataset.estado !== '0')         visible = false;
    if (estadoF === 'bajo' && tr.dataset.stockbajo !== '1')      visible = false;
    tr.style.display = visible ? '' : 'none';
  });
}
document.getElementById('buscarRepuesto').addEventListener('input',  aplicarFiltros);
document.getElementById('filtroCat').addEventListener('change',      aplicarFiltros);
document.getElementById('filtroEstado').addEventListener('change',   aplicarFiltros);
function filtrarStockBajo() {
  document.getElementById('filtroEstado').value = 'bajo';
  aplicarFiltros();
}

// CRUD
function abrirModalRepuesto() {
  document.getElementById('formRepuesto').reset();
  document.getElementById('repuestoId').value = '';
  document.getElementById('modalRepuestoLabel').textContent = 'Nuevo Repuesto';
  new bootstrap.Modal(document.getElementById('modalRepuesto')).show();
}

function editarRepuesto(id) {
  fetch(`<?= BASE_URL ?>/controllers/crepuestos.php?action=ver&id=${id}`, { credentials: 'include' })
    .then(r => r.json())
    .then(res => {
      if (!res.ok) { mostrarToast(res.msg || 'Error', 'danger'); return; }
      const d = res.data;
      document.getElementById('repuestoId').value   = d.id_repuesto;
      document.getElementById('rCodigo').value      = d.codigo;
      document.getElementById('rNombre').value      = d.nombre;
      document.getElementById('rCategoria').value   = d.id_categoria;
      document.getElementById('rMarca').value       = d.marca ?? '';
      document.getElementById('rDescripcion').value = d.descripcion ?? '';
      document.getElementById('rUnidad').value      = d.unidad_medida;
      document.getElementById('rPrecioCosto').value = d.precio_costo;
      document.getElementById('rPrecioVenta').value = d.precio_venta;
      document.getElementById('rStockMin').value    = d.stock_minimo;
      document.getElementById('rEstado').value      = d.estado;
      document.getElementById('modalRepuestoLabel').textContent = <?= $esAdmin ? "'Editar Repuesto'" : "'Detalle de Repuesto'" ?>;
      <?php if (!$esAdmin): ?>
      document.querySelectorAll('#formRepuesto input,#formRepuesto select,#formRepuesto textarea')
        .forEach(el => el.setAttribute('disabled', true));
      document.getElementById('btnGuardarRepuesto').style.display = 'none';
      <?php endif; ?>
      new bootstrap.Modal(document.getElementById('modalRepuesto')).show();
    });
}

document.getElementById('formRepuesto').addEventListener('submit', function(e) {
  e.preventDefault();
  const id = document.getElementById('repuestoId').value;
  fetch(`<?= BASE_URL ?>/controllers/crepuestos.php?action=${id ? 'editar' : 'crear'}`, {
    method: 'POST', body: new FormData(this), credentials: 'include'
  }).then(r => r.json()).then(d => {
    mostrarToast(d.msg, d.ok ? 'success' : 'danger');
    if (d.ok) setTimeout(() => location.reload(), 1000);
  });
});

function eliminarRepuesto(id, nombre) {
  if (!confirm(`¿Desactivar "${nombre}"?`)) return;
  const fd = new FormData(); fd.append('id_repuesto', id);
  fetch('<?= BASE_URL ?>/controllers/crepuestos.php?action=eliminar', { method: 'POST', body: fd, credentials: 'include' })
    .then(r => r.json()).then(d => {
      mostrarToast(d.msg, d.ok ? 'success' : 'danger');
      if (d.ok) setTimeout(() => location.reload(), 1000);
    });
}

// AJUSTE STOCK
function abrirModalStock() {
  document.getElementById('formStock').reset();
  document.getElementById('stockNombreRepuesto').textContent = 'Seleccione un repuesto';
  document.getElementById('stockActualInfo').textContent = '';
  new bootstrap.Modal(document.getElementById('modalStock')).show();
}
function ajustarStockRepuesto(id, nombre, stockActual) {
  document.getElementById('stockRepuestoId').value = id;
  document.getElementById('stockNombreRepuesto').textContent = nombre;
  document.getElementById('stockActualInfo').textContent = `Stock actual: ${stockActual}`;
  new bootstrap.Modal(document.getElementById('modalStock')).show();
}
document.getElementById('formStock').addEventListener('submit', function(e) {
  e.preventDefault();
  fetch('<?= BASE_URL ?>/controllers/crepuestos.php?action=ajustar_stock', {
    method: 'POST', body: new FormData(this), credentials: 'include'
  }).then(r => r.json()).then(d => {
    mostrarToast(d.msg, d.ok ? 'success' : 'danger');
    if (d.ok) setTimeout(() => location.reload(), 1000);
  });
});

// CATEGORÍAS
function abrirModalCategoria() {
  new bootstrap.Modal(document.getElementById('modalCategorias')).show();
}
function guardarCategoria() {
  const id = document.getElementById('catId').value;
  const fd = new FormData(document.getElementById('formCategoria'));
  fetch(`<?= BASE_URL ?>/controllers/crepuestos.php?action=${id ? 'editar_categoria' : 'crear_categoria'}`, {
    method: 'POST', body: fd, credentials: 'include'
  }).then(r => r.json()).then(d => {
    mostrarToast(d.msg, d.ok ? 'success' : 'danger');
    if (d.ok) setTimeout(() => location.reload(), 1000);
  });
}

// TOAST
function mostrarToast(msg, tipo = 'success') {
  const t = document.getElementById('toastMsg');
  t.querySelector('.toast-body').textContent = msg;
  t.className = `toast align-items-center text-white bg-${tipo} border-0`;
  new bootstrap.Toast(t, { delay: 3000 }).show();
}
</script>

<!-- Toast container -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index:1100">
  <div id="toastMsg" class="toast align-items-center text-white bg-success border-0" role="alert">
    <div class="d-flex">
      <div class="toast-body"></div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>
  </div>
</div>

<?php include __DIR__ . '/crud_footer.php'; ?>