<?php
/**
 * Configuración — AutoSync Admin
 */

// Bootstrap igual que dashboardadmin.php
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
    header('Location: /proyectoautosync/views/login.php');
    exit();
}

$userName  = $_SESSION['user_name']  ?? $_SESSION['nombre'] ?? 'Administrador';
$userEmail = $_SESSION['user_email'] ?? $_SESSION['email']  ?? '';
$userInit  = strtoupper(substr($userName, 0, 1));
?>
<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración — AutoSync</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-base:       #050c1a;
            --bg-sidebar:    #070e20;
            --bg-card:       #132044;
            --bg-input:      #0a1428;
            --border:        rgba(59,130,246,0.18);
            --border-hover:  rgba(59,130,246,0.35);
            --blue-600:      #2563eb;
            --blue-500:      #3b82f6;
            --blue-400:      #60a5fa;
            --blue-300:      #93c5fd;
            --text-primary:  #e2e8f0;
            --text-secondary:#94a3b8;
            --text-muted:    #4b6a9a;
            --red:           #f87171;
            --green:         #4ade80;
            --amber:         #fbbf24;
            --topbar-bg:     rgba(5,12,26,0.85);
            --transition:    all 0.22s cubic-bezier(.4,0,.2,1);
            --radius:        16px;
        }

        /* ── LIGHT MODE ── */
        [data-theme="light"] {
            --bg-base:       #f0f4ff;
            --bg-sidebar:    #1e3a6e;
            --bg-card:       #ffffff;
            --bg-input:      #f1f5fd;
            --border:        #dbeafe;
            --border-hover:  #93c5fd;
            --text-primary:  #0f172a;
            --text-secondary:#334155;
            --text-muted:    #64748b;
            --topbar-bg:     rgba(240,244,255,0.9);
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background: var(--bg-base);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            transition: background .3s ease, color .3s ease;
        }

        /* ── SIDEBAR ── */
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
            height: 250px;
            background: radial-gradient(ellipse 140% 60% at 50% 0%, rgba(59,130,246,0.1) 0%, transparent 70%);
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
            flex-shrink: 0;
        }
        .logo-text { font-size: 1.15rem; font-weight: 800; letter-spacing: -.4px; color: #e2e8f0; }
        .logo-text span { color: #60a5fa; }

        .nav-menu { flex: 1; padding: 16px 0; overflow-y: auto; scrollbar-width: none; }
        .nav-section {
            padding: 14px 20px 6px;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: .1em;
            font-weight: 700;
            color: rgba(255,255,255,0.35);
        }
        .nav-item {
            margin: 2px 10px;
            padding: 10px 12px;
            color: rgba(255,255,255,0.5);
            text-decoration: none;
            display: flex; align-items: center; gap: 10px;
            border-radius: 10px;
            transition: var(--transition);
            font-size: .84rem; font-weight: 500;
        }
        .nav-item .nav-emoji { font-size: 16px; width: 22px; text-align: center; flex-shrink: 0; }
        .nav-item:hover { background: rgba(59,130,246,0.1); color: rgba(255,255,255,0.8); }
        .nav-item.active {
            background: rgba(59,130,246,0.18);
            color: #93c5fd;
            font-weight: 600;
            position: relative;
        }
        .nav-item.active::before {
            content: '';
            position: absolute;
            left: 0; top: 25%; bottom: 25%;
            width: 3px;
            background: #60a5fa;
            border-radius: 0 3px 3px 0;
            margin-left: -10px;
        }
        .sidebar-footer { padding: 16px; border-top: 1px solid var(--border); }
        .user-card {
            display: flex; align-items: center; gap: 11px;
            padding: 10px 12px;
            border-radius: 12px;
            background: rgba(59,130,246,0.08);
            border: 1px solid var(--border);
            margin-bottom: 10px;
        }
        .user-avatar {
            width: 38px; height: 38px;
            background: linear-gradient(135deg, #1d4ed8, #60a5fa);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 15px; color: #fff; flex-shrink: 0;
        }
        .user-info h4 { font-size: .82rem; font-weight: 700; color: #e2e8f0; line-height: 1.2; }
        .user-info p  { font-size: .68rem; color: rgba(255,255,255,0.4); margin-top: 2px; }
        .admin-pill {
            margin-left: auto;
            font-size: .6rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: .06em;
            padding: 2px 7px; border-radius: 20px;
            background: rgba(167,139,250,0.15); color: #a78bfa;
            border: 1px solid rgba(167,139,250,0.2); flex-shrink: 0;
        }
        .btn-logout {
            width: 100%; padding: 9px;
            background: rgba(248,113,113,0.08);
            border: 1px solid rgba(248,113,113,0.18);
            color: #f87171; border-radius: 10px;
            cursor: pointer; font-size: .8rem; font-weight: 700;
            font-family: inherit; transition: var(--transition);
        }
        .btn-logout:hover { background: rgba(248,113,113,0.16); }

        /* ── MAIN ── */
        .main {
            flex: 1;
            margin-left: 260px;
            display: flex; flex-direction: column; min-height: 100vh;
        }
        .topbar {
            position: sticky; top: 0; z-index: 50;
            padding: 0 32px; height: 64px;
            background: var(--topbar-bg);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
            transition: background .3s ease;
        }
        .topbar h1 { font-size: 1.1rem; font-weight: 800; color: var(--text-primary); letter-spacing: -.3px; }
        .topbar-right { display: flex; align-items: center; gap: 10px; }

        /* Theme toggle */
        .theme-toggle {
            display: flex; align-items: center; gap: 8px;
            padding: 6px 14px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 20px;
            cursor: pointer;
            transition: var(--transition);
            font-size: .78rem; font-weight: 700;
            color: var(--text-secondary);
            font-family: inherit;
        }
        .theme-toggle:hover { border-color: var(--border-hover); color: var(--text-primary); }
        .theme-toggle .t-icon { font-size: 15px; }

        .admin-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 5px 14px;
            background: linear-gradient(135deg, rgba(37,99,235,0.2), rgba(59,130,246,0.1));
            color: var(--blue-300);
            border: 1px solid rgba(59,130,246,0.25);
            border-radius: 20px; font-size: .75rem; font-weight: 700;
        }

        /* ── CONTENT ── */
        .content { padding: 28px 32px 60px; }

        .page-title {
            display: flex; align-items: center; gap: 14px;
            margin-bottom: 28px;
        }
        .page-title .icon-box {
            width: 48px; height: 48px;
            background: rgba(59,130,246,0.1);
            border: 1px solid var(--border);
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px;
        }
        .page-title h2 { font-size: 1.4rem; font-weight: 800; color: var(--text-primary); letter-spacing: -.4px; }
        .page-title p  { font-size: .82rem; color: var(--text-muted); margin-top: 2px; }

        /* Settings layout */
        .settings-layout {
            display: grid;
            grid-template-columns: 220px 1fr;
            gap: 20px;
            align-items: start;
        }

        /* Settings nav */
        .settings-nav {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 8px;
            position: sticky;
            top: 84px;
            transition: background .3s ease, border .3s ease;
        }
        .s-nav-item {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            cursor: pointer;
            font-size: .83rem; font-weight: 600;
            color: var(--text-muted);
            transition: var(--transition);
            border: none; background: none;
            width: 100%; text-align: left;
            font-family: inherit;
        }
        .s-nav-item:hover { background: rgba(59,130,246,0.07); color: var(--text-secondary); }
        .s-nav-item.active { background: rgba(59,130,246,0.12); color: var(--blue-400); }
        .s-nav-item .s-icon { font-size: 16px; width: 20px; text-align: center; }

        /* Settings panels */
        .settings-panels { display: flex; flex-direction: column; gap: 16px; }

        .settings-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            transition: background .3s ease, border .3s ease;
        }
        .card-header {
            padding: 18px 22px 14px;
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; gap: 12px;
        }
        .card-header .ch-icon {
            width: 36px; height: 36px;
            border-radius: 10px;
            background: rgba(59,130,246,0.1);
            border: 1px solid var(--border);
            display: flex; align-items: center; justify-content: center;
            font-size: 16px; flex-shrink: 0;
        }
        .card-header h3 { font-size: .95rem; font-weight: 800; color: var(--text-primary); }
        .card-header p  { font-size: .75rem; color: var(--text-muted); margin-top: 2px; }

        .card-body { padding: 20px 22px; display: flex; flex-direction: column; gap: 18px; }

        /* Setting row */
        .setting-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding-bottom: 18px;
            border-bottom: 1px solid var(--border);
        }
        .setting-row:last-child { padding-bottom: 0; border-bottom: none; }
        .setting-label { flex: 1; }
        .setting-label strong { display: block; font-size: .86rem; font-weight: 700; color: var(--text-primary); }
        .setting-label span   { font-size: .76rem; color: var(--text-muted); margin-top: 2px; display: block; }

        /* Toggle switch */
        .toggle-wrap { display: flex; align-items: center; gap: 10px; }
        .toggle {
            position: relative;
            width: 46px; height: 26px;
            flex-shrink: 0;
        }
        .toggle input { opacity: 0; width: 0; height: 0; position: absolute; }
        .toggle-track {
            position: absolute; inset: 0;
            background: rgba(255,255,255,0.1);
            border: 1px solid var(--border);
            border-radius: 13px;
            cursor: pointer;
            transition: var(--transition);
        }
        .toggle input:checked + .toggle-track {
            background: var(--blue-600);
            border-color: var(--blue-600);
        }
        .toggle-track::after {
            content: '';
            position: absolute;
            top: 3px; left: 3px;
            width: 18px; height: 18px;
            background: #fff;
            border-radius: 50%;
            transition: var(--transition);
            box-shadow: 0 2px 6px rgba(0,0,0,0.3);
        }
        .toggle input:checked + .toggle-track::after { left: 23px; }
        .toggle-label { font-size: .75rem; font-weight: 700; color: var(--text-muted); min-width: 32px; }

        /* Theme picker */
        .theme-picker { display: flex; gap: 10px; }
        .theme-opt {
            display: flex; flex-direction: column; align-items: center; gap: 7px;
            cursor: pointer;
        }
        .theme-opt input { display: none; }
        .theme-preview {
            width: 80px; height: 52px;
            border-radius: 10px;
            border: 2px solid var(--border);
            overflow: hidden;
            position: relative;
            transition: var(--transition);
        }
        .theme-opt input:checked ~ .theme-preview {
            border-color: var(--blue-500);
            box-shadow: 0 0 0 3px rgba(59,130,246,0.25);
        }
        /* Dark preview */
        .preview-dark { background: #050c1a; }
        .preview-dark::before { content: ''; position: absolute; left: 0; top: 0; width: 24px; height: 100%; background: #070e20; }
        .preview-dark::after  { content: ''; position: absolute; right: 4px; top: 8px; left: 28px; height: 8px; background: #132044; border-radius: 4px; box-shadow: 0 12px 0 #132044, 0 24px 0 #132044; }
        /* Light preview */
        .preview-light { background: #f0f4ff; }
        .preview-light::before { content: ''; position: absolute; left: 0; top: 0; width: 24px; height: 100%; background: #1e3a6e; }
        .preview-light::after  { content: ''; position: absolute; right: 4px; top: 8px; left: 28px; height: 8px; background: #fff; border-radius: 4px; box-shadow: 0 12px 0 #fff, 0 24px 0 #fff; border: 1px solid #dbeafe; }

        .theme-opt-name { font-size: .72rem; font-weight: 700; color: var(--text-muted); }
        .theme-opt input:checked ~ .theme-opt-name { color: var(--blue-400); }

        /* Select / Input */
        .setting-select, .setting-input {
            padding: 9px 12px;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: var(--bg-input);
            color: var(--text-primary);
            font-family: inherit;
            font-size: .84rem;
            outline: none;
            transition: var(--transition);
            min-width: 160px;
        }
        .setting-select:focus, .setting-input:focus {
            border-color: var(--blue-500);
            box-shadow: 0 0 0 3px rgba(59,130,246,0.15);
        }
        .setting-select option { background: #132044; color: #e2e8f0; }

        /* Form grid */
        .form-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .form-group { display: flex; flex-direction: column; gap: 6px; }
        .form-group.full { grid-column: 1 / -1; }
        .form-group label { font-size: .72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: .04em; }
        .form-group input, .form-group select {
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: var(--bg-input);
            color: var(--text-primary);
            font-family: inherit;
            font-size: .84rem;
            outline: none;
            transition: var(--transition);
        }
        .form-group input:focus, .form-group select:focus {
            border-color: var(--blue-500);
            box-shadow: 0 0 0 3px rgba(59,130,246,0.15);
        }
        .form-group input::placeholder { color: var(--text-muted); }

        /* Divider label */
        .divider-label {
            font-size: .7rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: .1em;
            color: var(--text-muted);
            display: flex; align-items: center; gap: 10px;
            margin: 4px 0;
        }
        .divider-label::after { content: ''; flex: 1; height: 1px; background: var(--border); }

        /* Save button */
        .btn-save {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 10px 22px;
            background: var(--blue-600);
            color: #fff;
            border: none; border-radius: 11px;
            font-family: inherit; font-size: .85rem; font-weight: 700;
            cursor: pointer; transition: var(--transition);
        }
        .btn-save:hover { background: var(--blue-500); transform: translateY(-1px); box-shadow: 0 6px 18px rgba(37,99,235,.4); }

        .card-footer {
            padding: 14px 22px;
            border-top: 1px solid var(--border);
            display: flex; justify-content: flex-end; gap: 10px;
        }

        /* Danger zone */
        .danger-zone .card-header .ch-icon { background: rgba(248,113,113,0.1); }
        .danger-zone .card-header h3 { color: var(--red); }
        .btn-danger {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 9px 18px;
            background: rgba(248,113,113,0.1);
            color: var(--red);
            border: 1px solid rgba(248,113,113,0.25); border-radius: 11px;
            font-family: inherit; font-size: .82rem; font-weight: 700;
            cursor: pointer; transition: var(--transition);
        }
        .btn-danger:hover { background: rgba(248,113,113,0.2); transform: translateY(-1px); }

        /* Toast */
        #toast {
            position: fixed; bottom: 24px; right: 24px; z-index: 9999;
            padding: 12px 20px; border-radius: 12px;
            font-size: .82rem; font-weight: 700; max-width: 320px;
            opacity: 0; transform: translateX(20px) translateY(8px);
            transition: opacity .25s ease, transform .25s ease;
            background: var(--bg-card); border: 1px solid var(--border);
            color: var(--text-primary); box-shadow: 0 12px 40px rgba(0,0,0,0.4);
            pointer-events: none;
        }
        #toast.show { opacity: 1; transform: none; }
        #toast.ok  { border-color: rgba(74,222,128,0.3); color: #4ade80; background: rgba(74,222,128,0.08); }
        #toast.err { border-color: rgba(248,113,113,0.3); color: #f87171; background: rgba(248,113,113,0.08); }

        @media (max-width: 1024px) {
            .settings-layout { grid-template-columns: 1fr; }
            .settings-nav { position: static; display: flex; flex-wrap: wrap; gap: 4px; }
        }
        @media (max-width: 768px) {
            .sidebar { width: 64px; }
            .sidebar .logo-text, .sidebar .nav-item span:last-child,
            .sidebar .nav-section, .sidebar .user-info,
            .sidebar .admin-pill, .sidebar .btn-logout { display: none; }
            .sidebar .nav-item { justify-content: center; }
            .main { margin-left: 64px; }
            .content { padding: 16px 16px 40px; }
            .form-grid-2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div id="toast"></div>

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
        <a href="<?php echo '/proyectoautosync/views/dashboardadmin.php'; ?>" class="nav-item">
            <span class="nav-emoji">📊</span><span>Dashboard</span>
        </a>
        <div class="nav-section">Gestión</div>
        <a href="<?php echo '/proyectoautosync/views/crud/usuarios.php'; ?>" class="nav-item">
            <span class="nav-emoji">👥</span><span>Usuarios</span>
        </a>
        <a href="/proyectoautosync/views/crud/vehiculos.php" class="nav-item">
            <span class="nav-emoji">🚗</span><span>Vehículos</span>
        </a>
        <a href="/proyectoautosync/views/crud/citas.php" class="nav-item">
            <span class="nav-emoji">📅</span><span>Citas</span>
        </a>
        <a href="/proyectoautosync/views/crud/ordenes.php" class="nav-item">
            <span class="nav-emoji">🔧</span><span>Órdenes de Trabajo</span>
        </a>
        <div class="nav-section">Operaciones</div>
        <a href="/proyectoautosync/views/crud/clientes.php" class="nav-item">
            <span class="nav-emoji">👤</span><span>Clientes</span>
        </a>
        <a href="/proyectoautosync/views/crud/logs.php" class="nav-item">
            <span class="nav-emoji">📋</span><span>Logs de Auditoría</span>
        </a>
        <div class="nav-section">Sistema</div>
        <a href="#" class="nav-item active">
            <span class="nav-emoji">⚙️</span><span>Configuración</span>
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar"><?php echo $userInit; ?></div>
            <div class="user-info">
                <h4><?php echo htmlspecialchars($userName); ?></h4>
                <p><?php echo htmlspecialchars($userEmail); ?></p>
            </div>
            <span class="admin-pill">Admin</span>
        </div>
        <button class="btn-logout" onclick="window.location.href='<?php echo '/proyectoautosync/controllers/cauth.php?action=logout'; ?>'">← Cerrar Sesión</button>
    </div>
</aside>

<!-- MAIN -->
<main class="main">
    <header class="topbar">
        <h1>⚙️ Configuración</h1>
        <div class="topbar-right">
            <button class="theme-toggle" id="themeToggle" onclick="toggleTheme()">
                <span class="t-icon" id="themeIcon">🌙</span>
                <span id="themeLabel">Modo Oscuro</span>
            </button>
            <span class="admin-badge">👑 Administrador</span>
        </div>
    </header>

    <div class="content">

        <div class="page-title">
            <div class="icon-box">⚙️</div>
            <div>
                <h2>Configuración del Sistema</h2>
                <p>Personaliza el panel y las preferencias de AutoSync</p>
            </div>
        </div>

        <div class="settings-layout">

            <!-- Nav lateral -->
            <nav class="settings-nav">
                <button class="s-nav-item active" onclick="showSection('apariencia', this)">
                    <span class="s-icon">🎨</span> Apariencia
                </button>
                <button class="s-nav-item" onclick="showSection('taller', this)">
                    <span class="s-icon">🏪</span> Info del Taller
                </button>
                <button class="s-nav-item" onclick="showSection('perfil', this)">
                    <span class="s-icon">👤</span> Mi Perfil
                </button>
                <button class="s-nav-item" onclick="showSection('notificaciones', this)">
                    <span class="s-icon">🔔</span> Notificaciones
                </button>
                <button class="s-nav-item" onclick="showSection('seguridad', this)">
                    <span class="s-icon">🔒</span> Seguridad
                </button>
                <button class="s-nav-item" onclick="showSection('peligro', this)">
                    <span class="s-icon">⚠️</span> Zona de Riesgo
                </button>
            </nav>

            <!-- Paneles -->
            <div class="settings-panels">

                <!-- ── APARIENCIA ── -->
                <div class="settings-card" id="sec-apariencia">
                    <div class="card-header">
                        <div class="ch-icon">🎨</div>
                        <div>
                            <h3>Apariencia</h3>
                            <p>Tema visual y preferencias de la interfaz</p>
                        </div>
                    </div>
                    <div class="card-body">

                        <div class="setting-row">
                            <div class="setting-label">
                                <strong>Tema del Panel</strong>
                                <span>Elige entre modo oscuro y modo claro</span>
                            </div>
                            <div class="theme-picker">
                                <label class="theme-opt">
                                    <input type="radio" name="tema" value="dark" id="tema-dark" onchange="applyTheme('dark')" checked>
                                    <div class="theme-preview preview-dark"></div>
                                    <span class="theme-opt-name">🌙 Oscuro</span>
                                </label>
                                <label class="theme-opt">
                                    <input type="radio" name="tema" value="light" id="tema-light" onchange="applyTheme('light')">
                                    <div class="theme-preview preview-light"></div>
                                    <span class="theme-opt-name">☀️ Claro</span>
                                </label>
                            </div>
                        </div>

                        <div class="setting-row">
                            <div class="setting-label">
                                <strong>Barra lateral compacta</strong>
                                <span>Muestra solo íconos en el menú lateral</span>
                            </div>
                            <div class="toggle-wrap">
                                <label class="toggle">
                                    <input type="checkbox" id="toggle-compact" onchange="savePref('compact', this.checked)">
                                    <div class="toggle-track"></div>
                                </label>
                            </div>
                        </div>

                        <div class="setting-row">
                            <div class="setting-label">
                                <strong>Animaciones</strong>
                                <span>Efectos de transición en la interfaz</span>
                            </div>
                            <div class="toggle-wrap">
                                <label class="toggle">
                                    <input type="checkbox" id="toggle-anim" checked onchange="savePref('animations', this.checked)">
                                    <div class="toggle-track"></div>
                                </label>
                            </div>
                        </div>

                        <div class="setting-row">
                            <div class="setting-label">
                                <strong>Densidad de la tabla</strong>
                                <span>Espaciado de filas en las vistas CRUD</span>
                            </div>
                            <select class="setting-select" id="sel-density" onchange="savePref('density', this.value)">
                                <option value="comfortable">Cómoda</option>
                                <option value="compact">Compacta</option>
                                <option value="spacious">Espaciosa</option>
                            </select>
                        </div>

                    </div>
                </div>

                <!-- ── INFO TALLER ── -->
                <div class="settings-card" id="sec-taller" style="display:none">
                    <div class="card-header">
                        <div class="ch-icon">🏪</div>
                        <div>
                            <h3>Información del Taller</h3>
                            <p>Datos generales del negocio</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="form-grid-2">
                            <div class="form-group full">
                                <label>Nombre del Taller</label>
                                <input type="text" placeholder="AutoSync Taller Automotriz" value="AutoSync">
                            </div>
                            <div class="form-group">
                                <label>Teléfono</label>
                                <input type="tel" placeholder="+52 55 0000 0000">
                            </div>
                            <div class="form-group">
                                <label>Email de Contacto</label>
                                <input type="email" placeholder="contacto@autosync.com">
                            </div>
                            <div class="form-group full">
                                <label>Dirección</label>
                                <input type="text" placeholder="Calle, Colonia, Ciudad">
                            </div>
                            <div class="form-group">
                                <label>Horario Apertura</label>
                                <input type="time" value="08:00">
                            </div>
                            <div class="form-group">
                                <label>Horario Cierre</label>
                                <input type="time" value="18:00">
                            </div>
                            <div class="form-group">
                                <label>Moneda</label>
                                <select>
                                    <option value="MXN">MXN — Peso Mexicano</option>
                                    <option value="USD">USD — Dólar</option>
                                    <option value="COP">COP — Peso Colombiano</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Zona Horaria</label>
                                <select>
                                    <option>America/Mexico_City</option>
                                    <option>America/Bogota</option>
                                    <option>America/New_York</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button class="btn-save" onclick="showToast('✅ Información del taller guardada', 'ok')">💾 Guardar Cambios</button>
                    </div>
                </div>

                <!-- ── PERFIL ── -->
                <div class="settings-card" id="sec-perfil" style="display:none">
                    <div class="card-header">
                        <div class="ch-icon">👤</div>
                        <div>
                            <h3>Mi Perfil</h3>
                            <p>Actualiza tus datos personales</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="form-grid-2">
                            <div class="form-group">
                                <label>Nombre</label>
                                <input type="text" value="<?php echo htmlspecialchars($userName); ?>">
                            </div>
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" value="<?php echo htmlspecialchars($userEmail); ?>">
                            </div>
                            <div class="form-group full">
                                <label>Nueva Contraseña</label>
                                <input type="password" placeholder="Dejar vacío para no cambiar">
                            </div>
                            <div class="form-group full">
                                <label>Confirmar Contraseña</label>
                                <input type="password" placeholder="Repite la nueva contraseña">
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button class="btn-save" onclick="showToast('✅ Perfil actualizado', 'ok')">💾 Guardar Cambios</button>
                    </div>
                </div>

                <!-- ── NOTIFICACIONES ── -->
                <div class="settings-card" id="sec-notificaciones" style="display:none">
                    <div class="card-header">
                        <div class="ch-icon">🔔</div>
                        <div>
                            <h3>Notificaciones</h3>
                            <p>Configura qué alertas deseas recibir</p>
                        </div>
                    </div>
                    <div class="card-body">

                        <div class="setting-row">
                            <div class="setting-label">
                                <strong>Nuevas citas</strong>
                                <span>Alerta cuando se registre una cita nueva</span>
                            </div>
                            <label class="toggle">
                                <input type="checkbox" checked onchange="savePref('notif_citas', this.checked)">
                                <div class="toggle-track"></div>
                            </label>
                        </div>

                        <div class="setting-row">
                            <div class="setting-label">
                                <strong>Órdenes de trabajo</strong>
                                <span>Alerta al crear o completar una orden</span>
                            </div>
                            <label class="toggle">
                                <input type="checkbox" checked onchange="savePref('notif_ordenes', this.checked)">
                                <div class="toggle-track"></div>
                            </label>
                        </div>

                        <div class="setting-row">
                            <div class="setting-label">
                                <strong>Nuevos clientes</strong>
                                <span>Alerta al registrar un cliente nuevo</span>
                            </div>
                            <label class="toggle">
                                <input type="checkbox" onchange="savePref('notif_clientes', this.checked)">
                                <div class="toggle-track"></div>
                            </label>
                        </div>

                        <div class="setting-row">
                            <div class="setting-label">
                                <strong>Alertas del sistema</strong>
                                <span>Errores críticos o accesos denegados</span>
                            </div>
                            <label class="toggle">
                                <input type="checkbox" checked onchange="savePref('notif_sistema', this.checked)">
                                <div class="toggle-track"></div>
                            </label>
                        </div>

                    </div>
                    <div class="card-footer">
                        <button class="btn-save" onclick="showToast('✅ Notificaciones guardadas', 'ok')">💾 Guardar</button>
                    </div>
                </div>

                <!-- ── SEGURIDAD ── -->
                <div class="settings-card" id="sec-seguridad" style="display:none">
                    <div class="card-header">
                        <div class="ch-icon">🔒</div>
                        <div>
                            <h3>Seguridad</h3>
                            <p>Opciones de acceso y sesión</p>
                        </div>
                    </div>
                    <div class="card-body">

                        <div class="setting-row">
                            <div class="setting-label">
                                <strong>Verificación de sesión activa</strong>
                                <span>Cierra sesión automáticamente si expira</span>
                            </div>
                            <label class="toggle">
                                <input type="checkbox" checked onchange="savePref('session_check', this.checked)">
                                <div class="toggle-track"></div>
                            </label>
                        </div>

                        <div class="setting-row">
                            <div class="setting-label">
                                <strong>Tiempo de inactividad</strong>
                                <span>Minutos antes de cerrar sesión automáticamente</span>
                            </div>
                            <select class="setting-select" onchange="savePref('timeout', this.value)">
                                <option value="15">15 minutos</option>
                                <option value="30" selected>30 minutos</option>
                                <option value="60">1 hora</option>
                                <option value="0">Nunca</option>
                            </select>
                        </div>

                        <div class="setting-row">
                            <div class="setting-label">
                                <strong>Registro de auditoría</strong>
                                <span>Guardar log de todas las acciones del admin</span>
                            </div>
                            <label class="toggle">
                                <input type="checkbox" checked onchange="savePref('audit_log', this.checked)">
                                <div class="toggle-track"></div>
                            </label>
                        </div>

                    </div>
                    <div class="card-footer">
                        <button class="btn-save" onclick="showToast('✅ Configuración de seguridad guardada', 'ok')">💾 Guardar</button>
                    </div>
                </div>

                <!-- ── ZONA DE RIESGO ── -->
                <div class="settings-card danger-zone" id="sec-peligro" style="display:none">
                    <div class="card-header">
                        <div class="ch-icon">⚠️</div>
                        <div>
                            <h3>Zona de Riesgo</h3>
                            <p>Acciones irreversibles — úsalas con cuidado</p>
                        </div>
                    </div>
                    <div class="card-body">

                        <div class="setting-row">
                            <div class="setting-label">
                                <strong>Limpiar logs de auditoría</strong>
                                <span>Elimina todos los registros de actividad del sistema</span>
                            </div>
                            <button class="btn-danger" onclick="confirmAction('¿Seguro? Esto eliminará todos los logs de auditoría.', () => showToast('🗑️ Logs eliminados', 'ok'))">🗑️ Limpiar Logs</button>
                        </div>

                        <div class="setting-row">
                            <div class="setting-label">
                                <strong>Restablecer configuración</strong>
                                <span>Vuelve todos los ajustes a los valores por defecto</span>
                            </div>
                            <button class="btn-danger" onclick="confirmAction('¿Restablecer toda la configuración?', resetPrefs)">↺ Restablecer</button>
                        </div>

                        <div class="setting-row">
                            <div class="setting-label">
                                <strong>Cerrar todas las sesiones</strong>
                                <span>Desconecta a todos los usuarios activos ahora mismo</span>
                            </div>
                            <button class="btn-danger" onclick="confirmAction('¿Cerrar sesión de todos los usuarios activos?', () => showToast('⚡ Sesiones terminadas', 'ok'))">⚡ Cerrar Sesiones</button>
                        </div>

                    </div>
                </div>

            </div><!-- /settings-panels -->
        </div><!-- /settings-layout -->
    </div><!-- /content -->
</main>

<script>
    // ── THEME ──────────────────────────────────────────
    const html = document.documentElement;

    function applyTheme(theme) {
        html.setAttribute('data-theme', theme);
        localStorage.setItem('as_theme', theme);
        const icon  = document.getElementById('themeIcon');
        const label = document.getElementById('themeLabel');
        if (theme === 'light') {
            icon.textContent  = '☀️';
            label.textContent = 'Modo Claro';
            document.getElementById('tema-light').checked = true;
        } else {
            icon.textContent  = '🌙';
            label.textContent = 'Modo Oscuro';
            document.getElementById('tema-dark').checked = true;
        }
    }

    function toggleTheme() {
        const current = html.getAttribute('data-theme');
        applyTheme(current === 'dark' ? 'light' : 'dark');
    }

    // Cargar tema guardado al iniciar
    const savedTheme = localStorage.getItem('as_theme') || 'dark';
    applyTheme(savedTheme);

    // ── SECTION NAV ────────────────────────────────────
    function showSection(id, btn) {
        document.querySelectorAll('.settings-card').forEach(c => c.style.display = 'none');
        document.querySelectorAll('.s-nav-item').forEach(b => b.classList.remove('active'));
        document.getElementById('sec-' + id).style.display = 'block';
        btn.classList.add('active');
    }

    // ── PREFERENCES ────────────────────────────────────
    function savePref(key, value) {
        localStorage.setItem('as_pref_' + key, value);
        showToast('✅ Preferencia guardada', 'ok');
    }

    function resetPrefs() {
        Object.keys(localStorage).filter(k => k.startsWith('as_')).forEach(k => localStorage.removeItem(k));
        applyTheme('dark');
        showToast('↺ Configuración restablecida', 'ok');
    }

    // Cargar prefs guardadas
    const density = localStorage.getItem('as_pref_density');
    if (density) document.getElementById('sel-density').value = density;

    // ── CONFIRM ────────────────────────────────────────
    function confirmAction(msg, cb) {
        if (confirm(msg)) cb();
    }

    // ── TOAST ──────────────────────────────────────────
    function showToast(msg, type = '') {
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.className = 'show ' + type;
        clearTimeout(t._timer);
        t._timer = setTimeout(() => t.className = '', 3000);
    }

    // ── LOGOUT ─────────────────────────────────────────
    function logout() { window.location.href = '<?php echo "/proyectoautosync/controllers/cauth.php?action=logout"; ?>'; }
</script>
</body>
</html>