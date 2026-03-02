    <?php
/**
 * views/crud/reportes.php — AutoSync
 * Vista de Reportes y Estadísticas — Solo Admin
 */

$configPath = __DIR__;
for ($i = 0; $i < 5; $i++) {
    if (file_exists($configPath . '/config/config.php')) {
        require_once $configPath . '/config/config.php';
        break;
    }
    $configPath = dirname($configPath);
}
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ' . BASE_URL . '/views/login.php');
    exit();
}

$userName = $_SESSION['user_name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reportes — AutoSync</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg-base:      #050c1a;
      --bg-sidebar:   #070e20;
      --bg-card:      #0f1d3d;
      --bg-surface:   #0c1630;
      --border:       rgba(59,130,246,0.12);
      --border-hover: rgba(59,130,246,0.28);
      --blue-600:     #2563eb;
      --blue-500:     #3b82f6;
      --blue-400:     #60a5fa;
      --blue-300:     #93c5fd;
      --text-primary: #e2e8f0;
      --text-muted:   #4b6a9a;
      --text-secondary:#94a3b8;
      --green:        #4ade80;
      --amber:        #fbbf24;
      --red:          #f87171;
      --purple:       #a78bfa;
      --transition:   all 0.22s cubic-bezier(.4,0,.2,1);
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background: var(--bg-base);
      color: var(--text-primary);
      min-height: 100vh;
      display: flex;
    }

    /* ── SIDEBAR (mismo estilo que dashboardadmin) ── */
    .sidebar {
      width: 260px;
      background: var(--bg-sidebar);
      border-right: 1px solid var(--border);
      display: flex;
      flex-direction: column;
      position: fixed;
      height: 100vh;
      top: 0; left: 0;
      z-index: 100;
    }
    .sidebar::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0;
      height: 300px;
      background: radial-gradient(ellipse 140% 60% at 50% 0%, rgba(59,130,246,0.08) 0%, transparent 70%);
      pointer-events: none;
    }
    .logo { padding: 24px 20px 20px; border-bottom: 1px solid var(--border); }
    .logo-inner { display: flex; align-items: center; gap: 12px; }
    .logo-icon {
      width: 40px; height: 40px;
      background: linear-gradient(135deg, #1d4ed8, #3b82f6);
      border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      font-weight: 800; font-size: 16px; color: #fff;
      box-shadow: 0 4px 14px rgba(37,99,235,.4);
    }
    .logo-text { font-size: 1.15rem; font-weight: 800; color: var(--text-primary); }
    .logo-text span { color: var(--blue-400); }

    .nav-menu { flex: 1; padding: 16px 0; overflow-y: auto; scrollbar-width: none; }
    .nav-section { padding: 14px 20px 6px; font-size: 9.5px; text-transform: uppercase; letter-spacing: .1em; font-weight: 700; color: var(--text-muted); }
    .nav-item {
      margin: 2px 10px; padding: 10px 12px;
      color: var(--text-muted); text-decoration: none;
      display: flex; align-items: center; gap: 10px;
      border-radius: 10px; transition: var(--transition);
      font-size: .84rem; font-weight: 500; position: relative;
    }
    .nav-item .nav-emoji { font-size: 16px; width: 22px; text-align: center; }
    .nav-item:hover { background: rgba(59,130,246,0.08); color: var(--text-secondary); }
    .nav-item.active { background: rgba(59,130,246,0.12); color: var(--blue-300); font-weight: 600; }
    .nav-item.active::before {
      content: ''; position: absolute; left: 0; top: 25%; bottom: 25%;
      width: 3px; background: var(--blue-400); border-radius: 0 3px 3px 0; margin-left: -10px;
    }
    .sidebar-footer { padding: 16px; border-top: 1px solid var(--border); }
    .user-card {
      display: flex; align-items: center; gap: 11px;
      padding: 10px 12px; border-radius: 12px;
      background: rgba(59,130,246,0.06); border: 1px solid var(--border); margin-bottom: 10px;
    }
    .user-avatar {
      width: 38px; height: 38px;
      background: linear-gradient(135deg, #1d4ed8, #60a5fa);
      border-radius: 10px; display: flex; align-items: center;
      justify-content: center; font-weight: 800; font-size: 15px; color: #fff;
    }
    .user-info h4 { font-size: .82rem; font-weight: 700; }
    .user-info p { font-size: .68rem; color: var(--text-muted); }
    .admin-pill {
      margin-left: auto; font-size: .6rem; font-weight: 700;
      text-transform: uppercase; padding: 2px 7px; border-radius: 20px;
      background: rgba(167,139,250,0.15); color: #a78bfa;
      border: 1px solid rgba(167,139,250,0.2);
    }
    .btn-logout {
      width: 100%; padding: 9px;
      background: rgba(248,113,113,0.08); border: 1px solid rgba(248,113,113,0.18);
      color: var(--red); border-radius: 10px; cursor: pointer;
      font-size: .8rem; font-weight: 700; font-family: inherit; transition: var(--transition);
    }
    .btn-logout:hover { background: rgba(248,113,113,0.16); }

    /* ── MAIN ── */
    .main {
      flex: 1; margin-left: 260px;
      display: flex; flex-direction: column; min-height: 100vh;
      background-image:
        radial-gradient(ellipse 80% 40% at 60% -10%, rgba(59,130,246,0.06) 0%, transparent 60%),
        linear-gradient(rgba(59,130,246,0.018) 1px, transparent 1px),
        linear-gradient(90deg, rgba(59,130,246,0.018) 1px, transparent 1px);
      background-size: auto, 48px 48px, 48px 48px;
    }
    .topbar {
      position: sticky; top: 0; z-index: 50;
      padding: 0 32px; height: 64px;
      background: rgba(5,12,26,0.85); backdrop-filter: blur(20px);
      border-bottom: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between;
    }
    .topbar h1 { font-size: 1.1rem; font-weight: 800; }
    .topbar-right { display: flex; align-items: center; gap: 10px; }
    .admin-badge {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 5px 14px;
      background: linear-gradient(135deg, rgba(37,99,235,0.2), rgba(59,130,246,0.1));
      color: var(--blue-300); border: 1px solid rgba(59,130,246,0.25);
      border-radius: 20px; font-size: .75rem; font-weight: 700;
    }

    .content { padding: 28px 32px 60px; }

    /* ── PAGE HEADER ── */
    .page-header {
      display: flex; justify-content: space-between; align-items: center;
      margin-bottom: 28px;
    }
    .page-header h2 { font-size: 1.6rem; font-weight: 800; letter-spacing: -.4px; }
    .page-header p { color: var(--text-muted); font-size: .85rem; margin-top: 4px; }
    .header-actions { display: flex; gap: 10px; }

    /* ── BUTTONS ── */
    .btn {
      padding: 9px 20px; border-radius: 10px; font-size: .82rem;
      font-weight: 700; font-family: inherit; cursor: pointer;
      transition: var(--transition); border: none; display: inline-flex;
      align-items: center; gap: 7px; text-decoration: none;
    }
    .btn-primary { background: var(--blue-600); color: #fff; }
    .btn-primary:hover { background: #1d4ed8; transform: translateY(-1px); }
    .btn-outline {
      background: transparent; color: var(--blue-400);
      border: 1px solid rgba(59,130,246,0.3);
    }
    .btn-outline:hover { background: rgba(59,130,246,0.08); border-color: var(--blue-400); }
    .btn-success { background: rgba(74,222,128,0.12); color: var(--green); border: 1px solid rgba(74,222,128,0.25); }
    .btn-success:hover { background: rgba(74,222,128,0.2); }

    /* ── FILTROS ── */
    .filters-bar {
      display: flex; gap: 12px; align-items: center;
      background: var(--bg-card); border: 1px solid var(--border);
      border-radius: 14px; padding: 16px 20px; margin-bottom: 24px;
      flex-wrap: wrap;
    }
    .filter-group { display: flex; flex-direction: column; gap: 4px; }
    .filter-group label { font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: var(--text-muted); }
    .filter-group select,
    .filter-group input {
      padding: 8px 12px; border-radius: 8px;
      background: var(--bg-surface); border: 1px solid var(--border);
      color: var(--text-primary); font-size: .82rem; font-family: inherit;
      min-width: 140px;
    }
    .filter-group select:focus,
    .filter-group input:focus { outline: none; border-color: var(--blue-400); }

    /* ── KPI CARDS ── */
    .kpi-grid {
      display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 16px; margin-bottom: 28px;
    }
    .kpi-card {
      background: #132044; border: 1px solid rgba(59,130,246,0.2);
      border-radius: 18px; padding: 22px;
      display: flex; justify-content: space-between; align-items: flex-start;
      transition: var(--transition); position: relative; overflow: hidden;
      box-shadow: 0 4px 20px rgba(0,0,0,0.25);
    }
    .kpi-card::before {
      content: ''; position: absolute; top: 0; left: 0; right: 0;
      height: 3px; border-radius: 18px 18px 0 0;
    }
    .kpi-card.blue::before   { background: linear-gradient(90deg, #3b82f6, #60a5fa); }
    .kpi-card.green::before  { background: linear-gradient(90deg, #22c55e, #4ade80); }
    .kpi-card.amber::before  { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
    .kpi-card.purple::before { background: linear-gradient(90deg, #8b5cf6, #a78bfa); }
    .kpi-card.red::before    { background: linear-gradient(90deg, #ef4444, #f87171); }
    .kpi-card:hover { transform: translateY(-3px); box-shadow: 0 12px 32px rgba(37,99,235,0.2); }
    .kpi-left { display: flex; flex-direction: column; gap: 8px; }
    .kpi-label { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: #7daee8; }
    .kpi-value { font-size: 2rem; font-weight: 800; letter-spacing: -.5px; line-height: 1; }
    .kpi-sub { font-size: .72rem; color: var(--text-muted); }
    .kpi-icon {
      width: 46px; height: 46px; border-radius: 12px;
      display: flex; align-items: center; justify-content: center;
      font-size: 20px; background: rgba(59,130,246,0.12);
      border: 1px solid rgba(59,130,246,0.2);
    }

    /* ── SECCIÓN TÍTULO ── */
    .section-title {
      font-size: .7rem; font-weight: 700; text-transform: uppercase;
      letter-spacing: .12em; color: var(--blue-400);
      margin-bottom: 14px; display: flex; align-items: center; gap: 10px;
    }
    .section-title::after { content: ''; flex: 1; height: 1px; background: rgba(59,130,246,0.18); }

    /* ── TABLA ── */
    .table-wrap {
      background: var(--bg-card); border: 1px solid var(--border);
      border-radius: 14px; overflow: hidden; margin-bottom: 28px;
    }
    .table-toolbar {
      display: flex; justify-content: space-between; align-items: center;
      padding: 16px 20px; border-bottom: 1px solid var(--border);
    }
    .table-toolbar h3 { font-size: .9rem; font-weight: 700; }
    table { width: 100%; border-collapse: collapse; font-size: .83rem; }
    thead th {
      padding: 11px 16px; text-align: left;
      background: rgba(59,130,246,0.05);
      color: var(--text-muted); font-weight: 600;
      font-size: .72rem; text-transform: uppercase; letter-spacing: .05em;
      border-bottom: 1px solid var(--border);
    }
    thead th.right { text-align: right; }
    tbody td { padding: 12px 16px; border-bottom: 1px solid rgba(59,130,246,0.05); color: var(--text-secondary); }
    tbody tr:last-child td { border-bottom: none; }
    tbody tr:hover { background: rgba(59,130,246,0.04); }
    td.right { text-align: right; }
    td strong { color: var(--text-primary); }
    .mono { font-family: monospace; color: var(--blue-300); }

    /* badges */
    .badge {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 3px 10px; border-radius: 20px;
      font-size: .72rem; font-weight: 700;
    }
    .badge-green  { background: rgba(74,222,128,0.12);  color: #4ade80; }
    .badge-amber  { background: rgba(251,191,36,0.12);  color: #fbbf24; }
    .badge-blue   { background: rgba(96,165,250,0.12);  color: #60a5fa; }
    .badge-purple { background: rgba(167,139,250,0.12); color: #a78bfa; }
    .badge-red    { background: rgba(248,113,113,0.12); color: #f87171; }
    .badge-gray   { background: rgba(148,163,184,0.12); color: #94a3b8; }

    /* ── LOADING / EMPTY ── */
    .loading-row td, .empty-row td {
      text-align: center; padding: 32px;
      color: var(--text-muted); font-style: italic;
    }

    /* ── GRÁFICA BARRAS simple CSS ── */
    .chart-section {
      background: var(--bg-card); border: 1px solid var(--border);
      border-radius: 14px; padding: 22px 24px; margin-bottom: 28px;
    }
    .chart-section h3 { font-size: .9rem; font-weight: 700; margin-bottom: 20px; }
    .bar-chart { display: flex; align-items: flex-end; gap: 8px; height: 140px; }
    .bar-col { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 6px; }
    .bar-fill {
      width: 100%; border-radius: 6px 6px 0 0;
      background: linear-gradient(180deg, #3b82f6, #1d4ed8);
      transition: height .5s ease; min-height: 4px;
    }
    .bar-fill.green { background: linear-gradient(180deg, #4ade80, #16a34a); }
    .bar-label { font-size: .65rem; color: var(--text-muted); font-weight: 600; text-align: center; }
    .bar-val { font-size: .68rem; font-weight: 700; color: var(--blue-300); }

    /* ── 2 COL GRID ── */
    .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 28px; }
    @media (max-width: 900px) { .two-col { grid-template-columns: 1fr; } }

    /* ── SPINNER ── */
    @keyframes spin { to { transform: rotate(360deg); } }
    .spinner {
      width: 20px; height: 20px; border: 2px solid var(--border);
      border-top-color: var(--blue-400); border-radius: 50%;
      animation: spin .7s linear infinite; display: inline-block;
    }

    @media (max-width: 768px) {
      .sidebar { width: 64px; }
      .sidebar .logo-text, .sidebar .nav-item span:last-child,
      .sidebar .nav-section, .sidebar .user-info,
      .sidebar .admin-pill, .sidebar .btn-logout { display: none; }
      .sidebar .logo-inner { justify-content: center; }
      .sidebar .nav-item { justify-content: center; padding: 12px; }
      .main { margin-left: 64px; }
      .content { padding: 16px; }
      .two-col { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
  <div class="logo">
    <div class="logo-inner">
      <div class="logo-icon">AS</div>
      <div class="logo-text">Auto<span>Sync</span></div>
    </div>
  </div>
  <nav class="nav-menu">
    <div class="nav-section">Principal</div>
    <a href="<?= BASE_URL ?>/views/dashboardadmin.php" class="nav-item">
      <span class="nav-emoji">📊</span><span>Dashboard</span>
    </a>
    <div class="nav-section">Gestión</div>
    <a href="<?= BASE_URL ?>/views/crud/usuarios.php" class="nav-item">
      <span class="nav-emoji">👥</span><span>Usuarios</span>
    </a>
    <a href="<?= BASE_URL ?>/views/crud/vehiculos.php" class="nav-item">
      <span class="nav-emoji">🚗</span><span>Vehículos</span>
    </a>
    <a href="<?= BASE_URL ?>/views/crud/citas.php" class="nav-item">
      <span class="nav-emoji">📅</span><span>Citas</span>
    </a>
    <a href="<?= BASE_URL ?>/views/crud/ordenes.php" class="nav-item">
      <span class="nav-emoji">🔧</span><span>Órdenes de Trabajo</span>
    </a>
    <div class="nav-section">Operaciones</div>
    <a href="<?= BASE_URL ?>/views/crud/clientes.php" class="nav-item">
      <span class="nav-emoji">👤</span><span>Clientes</span>
    </a>
    <a href="<?= BASE_URL ?>/views/crud/repuestos.php" class="nav-item">
      <span class="nav-emoji">🔩</span><span>Repuestos</span>
    </a>
    <a href="<?= BASE_URL ?>/views/crud/logs.php" class="nav-item">
      <span class="nav-emoji">📋</span><span>Logs de Auditoría</span>
    </a>
    <div class="nav-section">Sistema</div>
    <a href="<?= BASE_URL ?>/views/crud/reportes.php" class="nav-item active">
      <span class="nav-emoji">📈</span><span>Reportes</span>
    </a>
    <a href="<?= BASE_URL ?>/views/configuracion.php" class="nav-item">
      <span class="nav-emoji">⚙️</span><span>Configuración</span>
    </a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar"><?= strtoupper(substr($userName, 0, 1)) ?></div>
      <div class="user-info">
        <h4><?= htmlspecialchars($userName) ?></h4>
        <p><?= htmlspecialchars($_SESSION['user_email'] ?? '') ?></p>
      </div>
      <span class="admin-pill">Admin</span>
    </div>
    <button class="btn-logout" onclick="window.location.href='<?= BASE_URL ?>/controllers/cauth.php?action=logout'">← Cerrar Sesión</button>
  </div>
</aside>

<!-- MAIN -->
<main class="main">
  <header class="topbar">
    <h1>📈 Reportes y Estadísticas</h1>
    <div class="topbar-right">
      <span class="admin-badge">👑 Administrador</span>
    </div>
  </header>

  <div class="content">

    <!-- Header -->
    <div class="page-header">
      <div>
        <h2>Reportes del Taller</h2>
        <p>Datos en tiempo real desde la base de datos</p>
      </div>
      <div class="header-actions">
        <button class="btn btn-outline" onclick="cargarTodo()">🔄 Actualizar</button>
        <button class="btn btn-success" onclick="exportarCSV()">⬇ Exportar CSV</button>
        <button class="btn btn-primary" onclick="window.print()">🖨 Imprimir</button>
      </div>
    </div>

    <!-- Filtros -->
    <div class="filters-bar">
      <div class="filter-group">
        <label>Período</label>
        <select id="filtroPeriodo" onchange="cargarTodo()">
          <option value="mes">Este mes</option>
          <option value="trimestre">Últimos 3 meses</option>
          <option value="semestre">Últimos 6 meses</option>
          <option value="anio">Este año</option>
          <option value="todo">Todo el historial</option>
        </select>
      </div>
      <div class="filter-group">
        <label>Estado órdenes</label>
        <select id="filtroEstado" onchange="cargarTodo()">
          <option value="">Todos</option>
          <option value="pendiente">Pendiente</option>
          <option value="en_proceso">En Proceso</option>
          <option value="completada">Completada</option>
          <option value="entregada">Entregada</option>
          <option value="cancelada">Cancelada</option>
        </select>
      </div>
      <div class="filter-group">
        <label>Desde</label>
        <input type="date" id="filtroDesde">
      </div>
      <div class="filter-group">
        <label>Hasta</label>
        <input type="date" id="filtroHasta">
      </div>
      <div style="display:flex;align-items:flex-end">
        <button class="btn btn-primary" onclick="cargarTodo()" style="padding:8px 16px">
          <span id="spinnerFiltro" style="display:none" class="spinner"></span>
          Aplicar
        </button>
      </div>
    </div>

    <!-- KPIs -->
    <p class="section-title">Indicadores Clave</p>
    <div class="kpi-grid">
      <div class="kpi-card blue">
        <div class="kpi-left">
          <span class="kpi-label">Total Órdenes</span>
          <span class="kpi-value" id="kTotalOrdenes">—</span>
          <span class="kpi-sub" id="kSubOrdenes">Cargando...</span>
        </div>
        <div class="kpi-icon">📋</div>
      </div>
      <div class="kpi-card green">
        <div class="kpi-left">
          <span class="kpi-label">Facturación Total</span>
          <span class="kpi-value" id="kFacturacion">—</span>
          <span class="kpi-sub" id="kSubFact">Ingresos del período</span>
        </div>
        <div class="kpi-icon">💰</div>
      </div>
      <div class="kpi-card amber">
        <div class="kpi-left">
          <span class="kpi-label">Órdenes Activas</span>
          <span class="kpi-value" id="kActivas">—</span>
          <span class="kpi-sub">En proceso ahora</span>
        </div>
        <div class="kpi-icon">🔧</div>
      </div>
      <div class="kpi-card purple">
        <div class="kpi-left">
          <span class="kpi-label">Clientes Atendidos</span>
          <span class="kpi-value" id="kClientes">—</span>
          <span class="kpi-sub" id="kSubClientes">En el período</span>
        </div>
        <div class="kpi-icon">👥</div>
      </div>
      <div class="kpi-card red">
        <div class="kpi-left">
          <span class="kpi-label">Stock Bajo</span>
          <span class="kpi-value" id="kStockBajo">—</span>
          <span class="kpi-sub">Repuestos bajo mínimo</span>
        </div>
        <div class="kpi-icon">⚠️</div>
      </div>
    </div>

    <!-- Gráficas -->
    <div class="two-col">
      <!-- Órdenes por estado -->
      <div class="chart-section">
        <h3>📊 Órdenes por Estado</h3>
        <div class="bar-chart" id="chartEstados">
          <div style="color:var(--text-muted);font-size:.8rem;margin:auto">Cargando...</div>
        </div>
      </div>
      <!-- Facturación por mes -->
      <div class="chart-section">
        <h3>💵 Facturación Mensual</h3>
        <div class="bar-chart" id="chartFacturacion">
          <div style="color:var(--text-muted);font-size:.8rem;margin:auto">Cargando...</div>
        </div>
      </div>
    </div>

    <!-- Tabla órdenes -->
    <p class="section-title">Detalle de Órdenes</p>
    <div class="table-wrap">
      <div class="table-toolbar">
        <h3>Listado de Órdenes de Trabajo</h3>
        <span id="contadorOrdenes" style="font-size:.78rem;color:var(--text-muted)">—</span>
      </div>
      <table>
        <thead>
          <tr>
            <th>N° Orden</th>
            <th>Cliente</th>
            <th>Vehículo</th>
            <th>Fecha Ingreso</th>
            <th>Trabajos</th>
            <th>Estado</th>
            <th class="right">Total</th>
            <th>Mecánico</th>
          </tr>
        </thead>
        <tbody id="tablaOrdenes">
          <tr class="loading-row"><td colspan="8">⏳ Cargando datos...</td></tr>
        </tbody>
      </table>
    </div>

    <!-- Tabla repuestos con stock bajo -->
    <p class="section-title">Alertas de Inventario</p>
    <div class="table-wrap">
      <div class="table-toolbar">
        <h3>🔩 Repuestos con Stock Bajo</h3>
        <span style="font-size:.72rem;color:var(--amber)">⚠ Requieren reposición</span>
      </div>
      <table>
        <thead>
          <tr>
            <th>Código</th>
            <th>Repuesto</th>
            <th>Categoría</th>
            <th class="right">Stock Actual</th>
            <th class="right">Stock Mínimo</th>
            <th class="right">Diferencia</th>
          </tr>
        </thead>
        <tbody id="tablaStockBajo">
          <tr class="loading-row"><td colspan="6">⏳ Cargando...</td></tr>
        </tbody>
      </table>
    </div>

  </div><!-- /content -->
</main>

<script>
const BASE_URL = '<?= BASE_URL ?>';

function fCurrency(n) {
  return '$ ' + Number(n || 0).toLocaleString('es-CO', { minimumFractionDigits: 0 });
}
function fDate(d) {
  if (!d) return '—';
  try { return new Date(d.replace(' ','T')).toLocaleDateString('es-CO', { day:'2-digit', month:'2-digit', year:'numeric' }); }
  catch(_) { return d; }
}

const estadoBadge = e => {
  const cfg = {
    pendiente:           ['badge-amber',  '⏳ Pendiente'],
    en_proceso:          ['badge-purple', '🔧 En Proceso'],
    esperando_repuestos: ['badge-blue',   '📦 Esp. Repuestos'],
    completada:          ['badge-green',  '✅ Completada'],
    entregada:           ['badge-green',  '✔ Entregada'],
    cancelada:           ['badge-red',    '✕ Cancelada'],
  };
  const [cls, lbl] = cfg[e] ?? ['badge-gray', e];
  return `<span class="badge ${cls}">${lbl}</span>`;
};

// ── Cargar datos de reportes ──────────────────────────────────────
async function cargarTodo() {
  const periodo = document.getElementById('filtroPeriodo').value;
  const estado  = document.getElementById('filtroEstado').value;
  const desde   = document.getElementById('filtroDesde').value;
  const hasta   = document.getElementById('filtroHasta').value;

  document.getElementById('spinnerFiltro').style.display = 'inline-block';

  const params = new URLSearchParams({ action: 'reporte', periodo, estado });
  if (desde) params.set('desde', desde);
  if (hasta) params.set('hasta', hasta);

  try {
    const t0  = performance.now();
    const res = await fetch(`${BASE_URL}/controllers/cstats.php?${params}`, { credentials: 'include' });
    const d   = await res.json();
    const ms  = Math.round(performance.now() - t0);
    console.log(`⏱ Reporte cargado en ${ms}ms`);

    if (!d.success) { alert('Error: ' + d.message); return; }

    renderKPIs(d.data);
    renderTablaOrdenes(d.data.ordenes);
    renderChartEstados(d.data.por_estado);
    renderChartFacturacion(d.data.por_mes);
    renderStockBajo(d.data.stock_bajo);

    // Mostrar tiempo de respuesta
    document.getElementById('contadorOrdenes').textContent =
      `${d.data.ordenes.length} registros — cargado en ${ms}ms`;

  } catch(e) {
    console.error(e);
    alert('Error de conexión al cargar el reporte');
  } finally {
    document.getElementById('spinnerFiltro').style.display = 'none';
  }
}

function renderKPIs(d) {
  document.getElementById('kTotalOrdenes').textContent = d.total_ordenes;
  document.getElementById('kSubOrdenes').textContent   = `${d.completadas} completadas, ${d.canceladas} canceladas`;
  document.getElementById('kFacturacion').textContent  = fCurrency(d.facturacion_total);
  document.getElementById('kActivas').textContent      = d.activas;
  document.getElementById('kClientes').textContent     = d.clientes_unicos;
  document.getElementById('kStockBajo').textContent    = d.stock_bajo.length;
}

function renderTablaOrdenes(ordenes) {
  const tbody = document.getElementById('tablaOrdenes');
  if (!ordenes.length) {
    tbody.innerHTML = `<tr class="empty-row"><td colspan="8">Sin órdenes en el período seleccionado</td></tr>`;
    return;
  }
  tbody.innerHTML = ordenes.map(o => `
    <tr>
      <td><span class="mono">${o.numero_orden}</span></td>
      <td><strong>${o.cliente_nombre}</strong></td>
      <td><span class="mono">${o.placa}</span> <span style="font-size:.75rem;color:var(--text-muted)">${o.vehiculo_desc}</span></td>
      <td style="color:var(--text-muted)">${fDate(o.fecha_ingreso)}</td>
      <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${o.trabajos_realizar}</td>
      <td>${estadoBadge(o.estado)}</td>
      <td class="right"><strong style="color:var(--green)">${fCurrency(o.total)}</strong></td>
      <td style="color:var(--text-muted)">${o.mecanico_nombre || '—'}</td>
    </tr>`).join('');
}

function renderChartEstados(porEstado) {
  const contenedor = document.getElementById('chartEstados');
  if (!porEstado || !porEstado.length) {
    contenedor.innerHTML = `<div style="color:var(--text-muted);font-size:.8rem;margin:auto">Sin datos</div>`;
    return;
  }
  const max = Math.max(...porEstado.map(e => e.total), 1);
  const colores = {
    pendiente: '', en_proceso: '', esperando_repuestos: '',
    completada: 'green', entregada: 'green', cancelada: ''
  };
  contenedor.innerHTML = porEstado.map(e => `
    <div class="bar-col">
      <span class="bar-val">${e.total}</span>
      <div class="bar-fill ${colores[e.estado] || ''}" style="height:${Math.max((e.total/max)*120, 4)}px"></div>
      <span class="bar-label">${e.estado.replace('_',' ')}</span>
    </div>`).join('');
}

function renderChartFacturacion(porMes) {
  const contenedor = document.getElementById('chartFacturacion');
  if (!porMes || !porMes.length) {
    contenedor.innerHTML = `<div style="color:var(--text-muted);font-size:.8rem;margin:auto">Sin datos</div>`;
    return;
  }
  const max = Math.max(...porMes.map(m => m.total), 1);
  const meses = ['','Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
  contenedor.innerHTML = porMes.map(m => `
    <div class="bar-col">
      <span class="bar-val" style="font-size:.6rem">$${Number(m.total/1000).toFixed(0)}K</span>
      <div class="bar-fill green" style="height:${Math.max((m.total/max)*120, 4)}px"></div>
      <span class="bar-label">${meses[parseInt(m.mes)] || m.mes}</span>
    </div>`).join('');
}

function renderStockBajo(items) {
  const tbody = document.getElementById('tablaStockBajo');
  if (!items.length) {
    tbody.innerHTML = `<tr class="empty-row"><td colspan="6">✅ Todos los repuestos tienen stock suficiente</td></tr>`;
    return;
  }
  tbody.innerHTML = items.map(r => `
    <tr>
      <td><span class="mono">${r.codigo}</span></td>
      <td><strong>${r.nombre}</strong></td>
      <td>${r.categoria}</td>
      <td class="right"><span style="color:var(--red);font-weight:700">${r.stock_actual}</span></td>
      <td class="right">${r.stock_minimo}</td>
      <td class="right"><span style="color:var(--amber);font-weight:700">−${r.stock_minimo - r.stock_actual}</span></td>
    </tr>`).join('');
}

// ── Exportar CSV ──────────────────────────────────────────────────
function exportarCSV() {
  const filas = document.querySelectorAll('#tablaOrdenes tr');
  if (!filas.length || filas[0].classList.contains('loading-row')) {
    alert('Primero carga los datos'); return;
  }
  let csv = 'N° Orden,Cliente,Placa,Fecha Ingreso,Estado,Total,Mecánico\n';
  filas.forEach(tr => {
    const tds = tr.querySelectorAll('td');
    if (tds.length < 7) return;
    const fila = [
      tds[0].textContent.trim(),
      tds[1].textContent.trim(),
      tds[2].textContent.trim().split(' ')[0],
      tds[3].textContent.trim(),
      tds[4].textContent.trim(),
      tds[5].textContent.trim(),
      tds[6].textContent.trim(),
      tds[7].textContent.trim(),
    ].map(v => `"${v.replace(/"/g,'""')}"`).join(',');
    csv += fila + '\n';
  });
  const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
  const url  = URL.createObjectURL(blob);
  const a    = document.createElement('a');
  a.href = url; a.download = `reporte_autosync_${new Date().toISOString().slice(0,10)}.csv`;
  a.click(); URL.revokeObjectURL(url);
}

// Cargar al iniciar
cargarTodo();
</script>

</body>
</html>