<?php
/**
 * Dashboard Administrador — AutoSync
 */

// Cargar config subiendo niveles (igual que crud_header.php)
$configPath = __DIR__;
for ($i = 0; $i < 5; $i++) {
    if (file_exists($configPath . '/config/config.php')) {
        require_once $configPath . '/config/config.php';
        break;
    }
    $configPath = dirname($configPath);
}

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: /proyectoautosync/views/login.php');
    exit();
}

if ($_SESSION['user_role'] !== 'admin') {
    if (function_exists('registrarAcceso'))
        registrarAcceso($_SESSION['user_id'], $_SESSION['user_role'], $_SERVER['REQUEST_URI'], 'DENEGADO');
    header('Location: /proyectoautosync/views/login.php');
    exit();
}

if (function_exists('registrarAcceso'))
    registrarAcceso($_SESSION['user_id'], $_SESSION['user_role'], $_SERVER['REQUEST_URI'], 'acceso correcto a admin');

$userName  = $_SESSION['user_name']  ?? $_SESSION['nombre'] ?? 'Administrador';
$userEmail = $_SESSION['user_email'] ?? $_SESSION['email']  ?? '';
$userInit  = strtoupper(substr($userName, 0, 1));
?>
<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Administrador — AutoSync</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-base:       #050c1a;
            --bg-sidebar:    #070e20;
            --bg-surface:    #0c1630;
            --bg-card:       #0f1d3d;
            --bg-card-hover: #142248;
            --border:        rgba(59,130,246,0.12);
            --border-hover:  rgba(59,130,246,0.28);
            --blue-600:      #2563eb;
            --blue-500:      #3b82f6;
            --blue-400:      #60a5fa;
            --blue-300:      #93c5fd;
            --cyan:          #38bdf8;
            --text-primary:  #e2e8f0;
            --text-secondary:#94a3b8;
            --text-muted:    #4b6a9a;
            --red:           #f87171;
            --green:         #4ade80;
            --amber:         #fbbf24;
            --transition:    all 0.22s cubic-bezier(.4,0,.2,1);
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif;
            background: var(--bg-base);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
        }

        /* ===========================
           SIDEBAR
           =========================== */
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
            overflow: hidden;
        }
        /* subtle inner glow on sidebar */
        .sidebar::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 300px;
            background: radial-gradient(ellipse 140% 60% at 50% 0%, rgba(59,130,246,0.08) 0%, transparent 70%);
            pointer-events: none;
        }

        .logo {
            padding: 24px 20px 20px;
            border-bottom: 1px solid var(--border);
            position: relative;
        }
        .logo-inner {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .logo-icon {
            width: 40px; height: 40px;
            background: linear-gradient(135deg, #1d4ed8, #3b82f6);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 16px;
            color: #fff;
            letter-spacing: -.5px;
            box-shadow: 0 4px 14px rgba(37,99,235,.4);
            flex-shrink: 0;
        }
        .logo-text {
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: -.4px;
            color: var(--text-primary);
        }
        .logo-text span { color: var(--blue-400); }

        .nav-menu {
            flex: 1;
            padding: 16px 0;
            overflow-y: auto;
            scrollbar-width: none;
        }
        .nav-menu::-webkit-scrollbar { display: none; }

        .nav-section {
            padding: 14px 20px 6px;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: .1em;
            font-weight: 700;
            color: var(--text-muted);
        }

        .nav-item {
            margin: 2px 10px;
            padding: 10px 12px;
            color: var(--text-muted);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            border-radius: 10px;
            transition: var(--transition);
            font-size: .84rem;
            font-weight: 500;
            cursor: pointer;
            position: relative;
        }
        .nav-item .nav-emoji { font-size: 16px; width: 22px; text-align: center; flex-shrink: 0; }
        .nav-item:hover {
            background: rgba(59,130,246,0.08);
            color: var(--text-secondary);
        }
        .nav-item.active {
            background: rgba(59,130,246,0.12);
            color: var(--blue-300);
            font-weight: 600;
        }
        .nav-item.active::before {
            content: '';
            position: absolute;
            left: 0; top: 25%; bottom: 25%;
            width: 3px;
            background: var(--blue-400);
            border-radius: 0 3px 3px 0;
            margin-left: -10px;
        }

        /* User card at bottom */
        .sidebar-footer {
            padding: 16px;
            border-top: 1px solid var(--border);
            position: relative;
        }
        .user-card {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 10px 12px;
            border-radius: 12px;
            background: rgba(59,130,246,0.06);
            border: 1px solid var(--border);
            margin-bottom: 10px;
        }
        .user-avatar {
            width: 38px; height: 38px;
            background: linear-gradient(135deg, #1d4ed8, #60a5fa);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 15px;
            color: #fff;
            flex-shrink: 0;
        }
        .user-info h4 {
            font-size: .82rem;
            font-weight: 700;
            color: var(--text-primary);
            line-height: 1.2;
        }
        .user-info p {
            font-size: .68rem;
            color: var(--text-muted);
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 140px;
        }
        .admin-pill {
            margin-left: auto;
            font-size: .6rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            padding: 2px 7px;
            border-radius: 20px;
            background: rgba(167,139,250,0.15);
            color: #a78bfa;
            border: 1px solid rgba(167,139,250,0.2);
            flex-shrink: 0;
        }
        .btn-logout {
            width: 100%;
            padding: 9px;
            background: rgba(248,113,113,0.08);
            border: 1px solid rgba(248,113,113,0.18);
            color: var(--red);
            border-radius: 10px;
            cursor: pointer;
            font-size: .8rem;
            font-weight: 700;
            font-family: inherit;
            transition: var(--transition);
            letter-spacing: .01em;
        }
        .btn-logout:hover { background: rgba(248,113,113,0.16); border-color: rgba(248,113,113,0.3); }

        /* ===========================
           MAIN CONTENT
           =========================== */
        .main {
            flex: 1;
            margin-left: 260px;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            background-image:
                radial-gradient(ellipse 80% 40% at 60% -10%, rgba(59,130,246,0.06) 0%, transparent 60%),
                linear-gradient(rgba(59,130,246,0.018) 1px, transparent 1px),
                linear-gradient(90deg, rgba(59,130,246,0.018) 1px, transparent 1px);
            background-size: auto, 48px 48px, 48px 48px;
        }

        /* Top header bar */
        .topbar {
            position: sticky;
            top: 0;
            z-index: 50;
            padding: 0 32px;
            height: 64px;
            background: rgba(5,12,26,0.8);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .topbar h1 {
            font-size: 1.1rem;
            font-weight: 800;
            color: var(--text-primary);
            letter-spacing: -.3px;
        }
        .topbar-right { display: flex; align-items: center; gap: 10px; }
        .time-badge {
            font-size: .72rem;
            font-weight: 600;
            color: var(--text-muted);
            padding: 5px 12px;
            border: 1px solid var(--border);
            border-radius: 20px;
            background: rgba(59,130,246,0.04);
            font-variant-numeric: tabular-nums;
        }
        .admin-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 14px;
            background: linear-gradient(135deg, rgba(37,99,235,0.2), rgba(59,130,246,0.1));
            color: var(--blue-300);
            border: 1px solid rgba(59,130,246,0.25);
            border-radius: 20px;
            font-size: .75rem;
            font-weight: 700;
            letter-spacing: .02em;
        }

        /* Content area */
        .content {
            padding: 28px 32px 60px;
        }

        /* Welcome banner */
        .welcome-banner {
            position: relative;
            overflow: hidden;
            background: linear-gradient(120deg, #0d1f4a 0%, #0f2a5e 50%, #0a1a3a 100%);
            border: 1px solid rgba(59,130,246,0.2);
            border-radius: 20px;
            padding: 32px 36px;
            margin-bottom: 28px;
        }
        .welcome-banner::before {
            content: '';
            position: absolute;
            right: -60px; top: -60px;
            width: 300px; height: 300px;
            background: radial-gradient(circle, rgba(59,130,246,0.18) 0%, transparent 70%);
            pointer-events: none;
        }
        .welcome-banner::after {
            content: '';
            position: absolute;
            right: 40px; bottom: -30px;
            width: 180px; height: 180px;
            background: radial-gradient(circle, rgba(56,189,248,0.1) 0%, transparent 70%);
            pointer-events: none;
        }
        .welcome-banner h2 {
            font-size: 1.7rem;
            font-weight: 800;
            letter-spacing: -.5px;
            margin-bottom: 6px;
            position: relative;
        }
        .welcome-banner h2 span { color: var(--blue-400); }
        .welcome-banner p {
            font-size: .9rem;
            color: var(--text-muted);
            position: relative;
            max-width: 500px;
            line-height: 1.5;
        }
        .welcome-dots {
            position: absolute;
            right: 200px; top: 50%;
            transform: translateY(-50%);
            opacity: 0.07;
            font-size: 120px;
            line-height: 1;
            pointer-events: none;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }
        .stat-card {
            background: #132044;
            border: 1px solid rgba(59,130,246,0.2);
            border-radius: 18px;
            padding: 22px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.25);
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: linear-gradient(90deg, #3b82f6, #60a5fa);
            border-radius: 18px 18px 0 0;
        }
        .stat-card:hover {
            transform: translateY(-4px);
            border-color: rgba(96,165,250,0.4);
            box-shadow: 0 12px 32px rgba(37,99,235,0.2);
        }
        .stat-left { display: flex; flex-direction: column; gap: 8px; }
        .stat-label {
            font-size: .7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: #7daee8;
        }
        .stat-value {
            font-size: 2.1rem;
            font-weight: 800;
            letter-spacing: -.5px;
            color: #e2e8f0;
            line-height: 1;
        }
        .stat-trend {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: .72rem;
            font-weight: 700;
            color: #4ade80;
        }
        .stat-trend.down { color: #f87171; }
        .stat-icon-box {
            width: 50px; height: 50px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
            border: 1px solid rgba(59,130,246,0.25);
            background: rgba(59,130,246,0.12);
        }

        /* Section title */
        .section-title {
            font-size: .7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .12em;
            color: #60a5fa;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .section-title::after {
            content: '';
            flex: 1;
            height: 1px;
            background: rgba(59,130,246,0.18);
        }

        /* Quick Actions */
        .actions-section {
            background: #132044;
            border: 1px solid rgba(59,130,246,0.2);
            border-radius: 18px;
            padding: 22px 24px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.25);
        }
        .actions-section h3 {
            font-size: 1rem;
            font-weight: 800;
            color: #e2e8f0;
            margin-bottom: 18px;
            letter-spacing: -.2px;
        }
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
        }
        .action-btn {
            padding: 16px 14px;
            background: rgba(59,130,246,0.1);
            border: 1px solid rgba(59,130,246,0.2);
            color: #93c5fd;
            border-radius: 14px;
            cursor: pointer;
            font-size: .82rem;
            font-weight: 600;
            font-family: inherit;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 11px;
            text-decoration: none;
        }
        .action-btn .a-icon { font-size: 20px; flex-shrink: 0; }
        .action-btn:hover {
            background: rgba(59,130,246,0.2);
            border-color: rgba(96,165,250,0.4);
            color: #e2e8f0;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(37,99,235,0.2);
        }

        /* ── LIGHT MODE ── */
        [data-theme="light"] {
            --bg-base:       #f0f4ff;
            --bg-sidebar:    #1e3a6e;
            --bg-card:       #132044;
            --bg-card-hover: #1a2d55;
            --border:        rgba(59,130,246,0.2);
            --border-hover:  rgba(59,130,246,0.4);
            --text-primary:  #e2e8f0;
            --text-secondary:#94a3b8;
            --text-muted:    #7daee8;
            --topbar-bg:     rgba(240,244,255,0.92);
        }
        [data-theme="light"] .main {
            background: #f0f4ff;
            background-image:
                radial-gradient(ellipse 80% 40% at 60% -10%, rgba(37,99,235,0.07) 0%, transparent 60%),
                linear-gradient(rgba(37,99,235,0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(37,99,235,0.03) 1px, transparent 1px);
            background-size: auto, 48px 48px, 48px 48px;
        }
        [data-theme="light"] .topbar { background: rgba(240,244,255,0.92); }
        [data-theme="light"] .topbar h1 { color: #1e3a6e; }
        [data-theme="light"] .welcome-banner { background: linear-gradient(120deg, #1e3a6e 0%, #2563eb 50%, #1e40af 100%); }
        [data-theme="light"] .section-title { color: #2563eb; }

        /* Theme toggle button */
        .theme-toggle {
            display: flex; align-items: center; gap: 6px;
            padding: 6px 13px;
            background: rgba(59,130,246,0.08);
            border: 1px solid var(--border);
            border-radius: 20px;
            cursor: pointer;
            color: var(--text-secondary);
            font-size: .75rem; font-weight: 700;
            font-family: inherit;
            transition: var(--transition);
        }
        .theme-toggle:hover { border-color: var(--border-hover); color: var(--blue-300); }

        /* ===========================
           RESPONSIVE
           =========================== */
        @media (max-width: 1024px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 768px) {
            .sidebar { width: 64px; }
            .sidebar .logo-text,
            .sidebar .nav-item span:last-child,
            .sidebar .nav-section,
            .sidebar .user-info,
            .sidebar .admin-pill,
            .sidebar .btn-logout { display: none; }
            .sidebar .logo-inner { justify-content: center; }
            .sidebar .nav-item { justify-content: center; padding: 12px; margin: 2px 6px; }
            .sidebar .user-card { padding: 8px; justify-content: center; }
            .sidebar .sidebar-footer { padding: 10px; }
            .main { margin-left: 64px; }
            .content { padding: 16px 16px 40px; }
            .topbar { padding: 0 16px; }
            .welcome-banner { padding: 22px 24px; }
            .welcome-banner h2 { font-size: 1.3rem; }
            .stats-grid { grid-template-columns: 1fr 1fr; gap: 12px; }
            .welcome-dots { display: none; }
        }
        @media (max-width: 520px) {
            .stats-grid { grid-template-columns: 1fr; }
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
            <a href="<?php echo '/proyectoautosync/views/dashboardadmin.php'; ?>" class="nav-item active">
                <span class="nav-emoji">📊</span>
                <span>Dashboard</span>
            </a>

            <div class="nav-section">Gestión</div>
            <a href="<?php echo '/proyectoautosync/views/crud/usuarios.php'; ?>" class="nav-item">
                <span class="nav-emoji">👥</span>
                <span>Usuarios</span>
            </a>
            <a href="/proyectoautosync/views/crud/vehiculos.php" class="nav-item">
                <span class="nav-emoji">🚗</span>
                <span>Vehículos</span>
            </a>
            <a href="/proyectoautosync/views/crud/citas.php" class="nav-item">
                <span class="nav-emoji">📅</span>
                <span>Citas</span>
            </a>
            <a href="/proyectoautosync/views/crud/ordenes.php" class="nav-item">
                <span class="nav-emoji">🔧</span>
                <span>Órdenes de Trabajo</span>
            </a>

            <div class="nav-section">Operaciones</div>
            <a href="/proyectoautosync/views/crud/clientes.php" class="nav-item">
                <span class="nav-emoji">👤</span>
                <span>Clientes</span>
            </a>
            
            <a href="/proyectoautosync/views/crud/repuestos.php" class="nav-item">
                <span class="nav-emoji">🔩</span>
                <span>Repuestos</span>
            </a>

            <a href="/proyectoautosync/views/crud/logs.php" class="nav-item">
                <span class="nav-emoji">📋</span>
                <span>Logs de Auditoría</span>
            </a>

            <div class="nav-section">Sistema</div>
            <a href="<?php echo '/proyectoautosync/views/configuracion.php'; ?>" class="nav-item">
                <span class="nav-emoji">⚙️</span>
                <span>Configuración</span>
            </a>
            <a href="/proyectoautosync/admin/reportes" class="nav-item">
                <span class="nav-emoji">📈</span>
                <span>Reportes</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="user-card">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($userName, 0, 1)); ?>
                </div>
                <div class="user-info">
                    <h4><?php echo htmlspecialchars($userName); ?></h4>
                    <p><?php echo htmlspecialchars($userEmail); ?></p>
                </div>
                <span class="admin-pill">Admin</span>
            </div>
            <button class="btn-logout" onclick="logout()">← Cerrar Sesión</button>
        </div>
    </aside>

    <!-- MAIN -->
    <main class="main">

        <!-- Topbar -->
        <header class="topbar">
            <h1>Panel de Administración</h1>
            <div class="topbar-right">
                <span class="time-badge" id="clock">--:--</span>
                <button class="theme-toggle" id="themeToggle" onclick="toggleTheme()">
                    <span id="themeIcon">🌙</span>
                    <span id="themeLabel">Oscuro</span>
                </button>
                <span class="admin-badge">👑 Administrador</span>
            </div>
        </header>

        <!-- Content -->
        <div class="content">

            <!-- Welcome Banner -->
            <div class="welcome-banner">
                <div class="welcome-dots">⚙</div>
                <h2>¡Bienvenido, <span><?php echo htmlspecialchars($userName); ?></span>!</h2>
                <p>Gestiona todas las operaciones de tu taller automotriz desde este panel de control.</p>
            </div>

            <!-- Stats -->
            <p class="section-title">Resumen del día</p>
            <div class="stats-grid">

                <div class="stat-card">
                    <div class="stat-left">
                        <span class="stat-label">Citas Hoy</span>
                        <span class="stat-value" id="sCitasHoy">—</span>
                        <span class="stat-trend" id="sTrendCitas">Cargando...</span>
                    </div>
                    <div class="stat-icon-box">📅</div>
                </div>

                <div class="stat-card">
                    <div class="stat-left">
                        <span class="stat-label">Órdenes Activas</span>
                        <span class="stat-value" id="sOrdenes">—</span>
                        <span class="stat-trend" id="sTrendOrdenes">Cargando...</span>
                    </div>
                    <div class="stat-icon-box">🔧</div>
                </div>

                <div class="stat-card">
                    <div class="stat-left">
                        <span class="stat-label">Total Clientes</span>
                        <span class="stat-value" id="sClientes">—</span>
                        <span class="stat-trend" id="sTrendClientes">Cargando...</span>
                    </div>
                    <div class="stat-icon-box">👥</div>
                </div>

                <div class="stat-card">
                    <div class="stat-left">
                        <span class="stat-label">Citas Pendientes Hoy</span>
                        <span class="stat-value" id="sCitasPend">—</span>
                        <span class="stat-trend" id="sTrendPend">por atender</span>
                    </div>
                    <div class="stat-icon-box">⏳</div>
                </div>

                <div class="stat-card">
                    <div class="stat-left">
                        <span class="stat-label">Vehículos Registrados</span>
                        <span class="stat-value" id="sVehiculos">—</span>
                        <span class="stat-trend" id="sTrendVehiculos">Cargando...</span>
                    </div>
                    <div class="stat-icon-box">🚗</div>
                </div>

                <div class="stat-card">
                    <div class="stat-left">
                        <span class="stat-label">Personal Activo</span>
                        <span class="stat-value" id="sPersonal">—</span>
                        <span class="stat-trend">mecánicos disponibles</span>
                    </div>
                    <div class="stat-icon-box">👨‍🔧</div>
                </div>

            </div>

            <!-- Quick Actions -->
            <p class="section-title">Acciones Rápidas</p>
            <div class="actions-section">
                <div class="actions-grid">
                    <a href="/proyectoautosync/admin/citas" class="action-btn">
                        <span class="a-icon">📅</span>
                        <span>Nueva Cita</span>
                    </a>
                    <a href="/proyectoautosync/admin/ordenes" class="action-btn">
                        <span class="a-icon">🔧</span>
                        <span>Nueva Orden</span>
                    </a>
                    <a href="/proyectoautosync/admin/clientes" class="action-btn">
                        <span class="a-icon">👤</span>
                        <span>Agregar Cliente</span>
                    </a>
                    <a href="/proyectoautosync/admin/vehiculos" class="action-btn">
                        <span class="a-icon">🚗</span>
                        <span>Registrar Vehículo</span>
                    </a>
                    <a href="/proyectoautosync/admin/usuarios" class="action-btn">
                        <span class="a-icon">👥</span>
                        <span>Gestionar Usuarios</span>
                    </a>
                    <a href="/proyectoautosync/admin/logs" class="action-btn">
                        <span class="a-icon">📋</span>
                        <span>Ver Logs</span>
                    </a>
                    <a href="/proyectoautosync/admin/reportes" class="action-btn">
                        <span class="a-icon">📈</span>
                        <span>Ver Reportes</span>
                    </a>
                </div>
            </div>

            <!-- Citas del día -->
            <p class="section-title">Citas de hoy</p>
            <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:14px;overflow:hidden;margin-bottom:32px">
                <table style="width:100%;border-collapse:collapse;font-size:.84rem">
                    <thead>
                        <tr style="border-bottom:1px solid var(--border)">
                            <th style="padding:12px 18px;text-align:left;color:var(--text-muted);font-weight:600;font-size:.75rem;text-transform:uppercase;letter-spacing:.05em">Hora</th>
                            <th style="padding:12px 18px;text-align:left;color:var(--text-muted);font-weight:600;font-size:.75rem;text-transform:uppercase;letter-spacing:.05em">Cliente</th>
                            <th style="padding:12px 18px;text-align:left;color:var(--text-muted);font-weight:600;font-size:.75rem;text-transform:uppercase;letter-spacing:.05em">Vehículo</th>
                            <th style="padding:12px 18px;text-align:left;color:var(--text-muted);font-weight:600;font-size:.75rem;text-transform:uppercase;letter-spacing:.05em">Servicio</th>
                            <th style="padding:12px 18px;text-align:left;color:var(--text-muted);font-weight:600;font-size:.75rem;text-transform:uppercase;letter-spacing:.05em">Estado</th>
                        </tr>
                    </thead>
                    <tbody id="tablaCitasHoy">
                        <tr><td colspan="5" style="padding:24px;text-align:center;color:var(--text-muted)">Cargando...</td></tr>
                    </tbody>
                </table>
            </div>

        </div><!-- /content -->
    </main>

    <script>
        // ── Datos reales del dashboard ──
        const BASE = '/proyectoautosync';

        const estadoBadge = estado => {
            const cfg = {
                pendiente:  ['#fbbf24','#78350f','⏳'],
                confirmada: ['#60a5fa','#1e3a5f','✓'],
                en_proceso: ['#a78bfa','#2e1065','🔧'],
                completada: ['#4ade80','#14532d','✅'],
                cancelada:  ['#f87171','#450a0a','✗'],
            };
            const [color, bg, icon] = cfg[estado] ?? ['#94a3b8','#1e293b','·'];
            return `<span style="background:${bg};color:${color};padding:3px 10px;border-radius:20px;font-size:.75rem;font-weight:600">${icon} ${estado}</span>`;
        };

        async function cargarStats() {
            try {
                const res  = await fetch(`${BASE}/controllers/cstats.php?action=dashboard`, { credentials: 'include' });
                const json = await res.json();
                if (!json.success) return;
                const d = json.data;

                // Tarjetas
                document.getElementById('sCitasHoy').textContent   = d.citas_hoy;
                document.getElementById('sOrdenes').textContent     = d.ordenes_activas;
                document.getElementById('sClientes').textContent    = d.total_clientes;
                document.getElementById('sCitasPend').textContent   = d.citas_pendientes_hoy;
                document.getElementById('sVehiculos').textContent   = d.total_vehiculos;
                document.getElementById('sPersonal').textContent    = d.personal_activo;

                // Trends
                const t = d.trend_citas;
                document.getElementById('sTrendCitas').textContent =
                    t > 0 ? `↑ +${t}% vs ayer` : t < 0 ? `↓ ${t}% vs ayer` : '= igual que ayer';
                document.getElementById('sTrendCitas').style.color =
                    t > 0 ? 'var(--green)' : t < 0 ? 'var(--red)' : 'var(--text-muted)';

                const to = d.trend_ordenes;
                document.getElementById('sTrendOrdenes').textContent =
                    to > 0 ? `↑ +${to}% esta semana` : to < 0 ? `↓ ${to}% esta semana` : '= sin cambio';

                document.getElementById('sTrendClientes').textContent =
                    `↑ +${d.clientes_nuevos_mes} este mes`;

                document.getElementById('sTrendVehiculos').textContent =
                    `↑ +${d.vehiculos_nuevos_mes} este mes`;

                document.getElementById('sTrendPend').style.color =
                    d.citas_pendientes_hoy > 0 ? 'var(--amber)' : 'var(--green)';

                // Tabla citas del día
                const tbody = document.getElementById('tablaCitasHoy');
                if (!d.citas_del_dia.length) {
                    tbody.innerHTML = `<tr><td colspan="5" style="padding:24px;text-align:center;color:var(--text-muted)">No hay citas programadas para hoy</td></tr>`;
                    return;
                }
                tbody.innerHTML = d.citas_del_dia.map(c => `
                    <tr style="border-bottom:1px solid var(--border);transition:background .15s"
                        onmouseover="this.style.background='var(--bg-card-hover)'"
                        onmouseout="this.style.background=''">
                        <td style="padding:12px 18px;font-family:monospace;color:var(--blue-300);font-weight:600">${c.hora_cita.slice(0,5)}</td>
                        <td style="padding:12px 18px;color:var(--text-primary);font-weight:500">${c.cliente_nombre}</td>
                        <td style="padding:12px 18px;color:var(--text-secondary)">${c.placa} — ${c.marca} ${c.modelo}</td>
                        <td style="padding:12px 18px;color:var(--text-secondary)">${c.tipo_servicio}</td>
                        <td style="padding:12px 18px">${estadoBadge(c.estado)}</td>
                    </tr>`).join('');

            } catch(e) { console.error('Error cargando stats:', e); }
        }

        cargarStats();
        // Auto-refrescar cada 2 minutos
        setInterval(cargarStats, 120000);

        // Theme
        function applyTheme(theme) {
            document.documentElement.setAttribute('data-theme', theme);
            localStorage.setItem('as_theme', theme);
            const icon  = document.getElementById('themeIcon');
            const label = document.getElementById('themeLabel');
            if (theme === 'light') { icon.textContent = '☀️'; label.textContent = 'Claro'; }
            else                   { icon.textContent = '🌙'; label.textContent = 'Oscuro'; }
        }
        function toggleTheme() {
            const current = document.documentElement.getAttribute('data-theme') || 'dark';
            applyTheme(current === 'dark' ? 'light' : 'dark');
        }
        applyTheme(localStorage.getItem('as_theme') || 'dark');

        // Clock
        function updateClock() {
            const now = new Date();
            document.getElementById('clock').textContent =
                now.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
        }
        updateClock();
        setInterval(updateClock, 1000);

        // Logout
        function logout() {
            window.location.href = '<?php echo "/proyectoautosync/controllers/cauth.php?action=logout"; ?>';
        }

        // Active nav
        const currentPath = window.location.pathname;
        document.querySelectorAll('.nav-item').forEach(item => {
            item.classList.remove('active');
            const href = item.getAttribute('href');
            if (href && currentPath.includes(href.split('/').pop().replace('.php', ''))) {
                item.classList.add('active');
            }
        });

        // Session check every 5 min
        setInterval(async () => {
            try {
                const res = await fetch('<?php echo "/proyectoautosync/controllers/cauth.php?action=check"; ?>');
                const data = await res.json();
                if (!data.success) {
                    alert('Tu sesión ha expirado. Serás redirigido al login.');
                    window.location.href = '<?php echo "/proyectoautosync/views/login.php"; ?>';
                }
            } catch (e) { console.error('Session check error:', e); }
        }, 300000);

        // Staggered card entrance
        document.querySelectorAll('.stat-card, .action-btn').forEach((el, i) => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(16px)';
            setTimeout(() => {
                el.style.transition = 'opacity .4s ease, transform .4s ease';
                el.style.opacity = '1';
                el.style.transform = 'none';
            }, 80 + i * 55);
        });
    </script>
</body>
</html>