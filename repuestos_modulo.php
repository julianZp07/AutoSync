<?php
/**
 * Módulo Repuestos — AutoSync
 * Accesible por: admin (CRUD completo) | mecanico (solo lectura)
 */

// ── Cargar config ──────────────────────────────────────────────────
$configPath = __DIR__;
for ($i = 0; $i < 5; $i++) {
    if (file_exists($configPath . '/config/config.php')) {
        require_once $configPath . '/config/config.php';
        break;
    }
    $configPath = dirname($configPath);
}

if (session_status() === PHP_SESSION_NONE) session_start();

// ── Auth: solo admin y mecanico ────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header('Location: /proyectoautosync/views/login.php');
    exit();
}

$role = $_SESSION['user_role'] ?? '';
if (!in_array($role, ['admin', 'mecanico'])) {
    if (function_exists('registrarAcceso'))
        registrarAcceso($_SESSION['user_id'], $role, $_SERVER['REQUEST_URI'], 'DENEGADO');
    header('Location: /proyectoautosync/views/login.php');
    exit();
}

if (function_exists('registrarAcceso'))
    registrarAcceso($_SESSION['user_id'], $role, $_SERVER['REQUEST_URI'], 'acceso repuestos');

$esAdmin   = ($role === 'admin');
$userName  = $_SESSION['user_name']  ?? $_SESSION['nombre'] ?? ($esAdmin ? 'Administrador' : 'Mecánico');
$userEmail = $_SESSION['user_email'] ?? $_SESSION['email']  ?? '';
$userInit  = strtoupper(substr($userName, 0, 1));

$BASE = '/proyectoautosync';
?>
<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Repuestos — AutoSync</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ── TOKENS ─────────────────────────────────────────────── */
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
            --violet:        #a78bfa;
            --transition:    all 0.22s cubic-bezier(.4,0,.2,1);
        }
        [data-theme="light"] {
            --bg-base:       #f1f5f9;
            --bg-sidebar:    #ffffff;
            --bg-surface:    #f8fafc;
            --bg-card:       #ffffff;
            --bg-card-hover: #f1f5f9;
            --border:        rgba(0,0,0,0.09);
            --border-hover:  rgba(37,99,235,0.3);
            --text-primary:  #0f172a;
            --text-secondary:#475569;
            --text-muted:    #94a3b8;
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif;
            background: var(--bg-base);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
        }

        /* ── SIDEBAR ──────────────────────────────────────────────── */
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
            transition: width .22s ease;
        }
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
            flex-shrink: 0;
        }
        .logo-inner { display: flex; align-items: center; gap: 12px; }
        .logo-icon {
            width: 40px; height: 40px;
            background: linear-gradient(135deg, #1d4ed8, #3b82f6);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 16px; color: #fff;
            letter-spacing: -.5px;
            box-shadow: 0 4px 14px rgba(37,99,235,.4);
            flex-shrink: 0;
        }
        .logo-text { font-size: 1.15rem; font-weight: 800; letter-spacing: -.4px; color: var(--text-primary); }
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
        .nav-item:hover { background: rgba(59,130,246,0.08); color: var(--text-secondary); }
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

        .sidebar-footer {
            padding: 16px;
            border-top: 1px solid var(--border);
            flex-shrink: 0;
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
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 15px; color: #fff;
            flex-shrink: 0;
        }
        .avatar-admin    { background: linear-gradient(135deg, #1d4ed8, #60a5fa); }
        .avatar-mecanico { background: linear-gradient(135deg, #0f766e, #2dd4bf); }

        .user-info h4 { font-size: .82rem; font-weight: 700; color: var(--text-primary); line-height: 1.2; }
        .user-info p {
            font-size: .68rem; color: var(--text-muted); margin-top: 2px;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 140px;
        }
        .role-pill {
            margin-left: auto;
            font-size: .6rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: .06em;
            padding: 2px 7px; border-radius: 20px; flex-shrink: 0;
        }
        .role-pill.admin    { background: rgba(167,139,250,0.15); color: #a78bfa; border: 1px solid rgba(167,139,250,0.2); }
        .role-pill.mecanico { background: rgba(45,212,191,0.12); color: #2dd4bf; border: 1px solid rgba(45,212,191,0.2); }

        .btn-logout {
            width: 100%; padding: 9px;
            background: rgba(248,113,113,0.08);
            border: 1px solid rgba(248,113,113,0.18);
            color: var(--red);
            border-radius: 10px;
            cursor: pointer; font-size: .8rem; font-weight: 700;
            font-family: inherit; transition: var(--transition);
        }
        .btn-logout:hover { background: rgba(248,113,113,0.16); border-color: rgba(248,113,113,0.3); }

        /* ── MAIN ────────────────────────────────────────────────── */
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

        /* ── TOPBAR ──────────────────────────────────────────────── */
        .topbar {
            position: sticky; top: 0; z-index: 50;
            padding: 0 32px; height: 64px;
            background: rgba(5,12,26,0.82);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
        }
        .topbar h1 { font-size: 1.1rem; font-weight: 800; color: var(--text-primary); letter-spacing: -.3px; }
        .topbar-right { display: flex; align-items: center; gap: 10px; }
        .time-badge {
            font-size: .72rem; font-weight: 600; color: var(--text-muted);
            padding: 5px 12px; border: 1px solid var(--border);
            border-radius: 20px; background: rgba(59,130,246,0.04);
            font-variant-numeric: tabular-nums;
        }
        .role-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 5px 14px;
            border-radius: 20px; font-size: .75rem; font-weight: 700; letter-spacing: .02em;
        }
        .role-badge.admin   { background: linear-gradient(135deg,rgba(37,99,235,.2),rgba(59,130,246,.1)); color: var(--blue-300); border: 1px solid rgba(59,130,246,.25); }
        .role-badge.mecanico{ background: linear-gradient(135deg,rgba(15,118,110,.2),rgba(45,212,191,.1)); color: #2dd4bf; border: 1px solid rgba(45,212,191,.25); }

        .theme-toggle {
            display: flex; align-items: center; gap: 6px;
            padding: 6px 14px; border-radius: 20px;
            border: 1px solid var(--border);
            background: rgba(59,130,246,0.04);
            cursor: pointer; font-family: inherit;
            font-size: .75rem; font-weight: 600; color: var(--text-secondary);
            transition: var(--transition);
        }
        .theme-toggle:hover { border-color: var(--border-hover); color: var(--text-primary); }

        /* ── CONTENT ─────────────────────────────────────────────── */
        .content { padding: 28px 32px 60px; }

        .page-header {
            display: flex; align-items: flex-start; justify-content: space-between;
            margin-bottom: 24px; flex-wrap: wrap; gap: 16px;
        }
        .page-header-left h2 {
            font-size: 1.5rem; font-weight: 800; letter-spacing: -.4px;
            color: var(--text-primary);
        }
        .page-header-left p { font-size: .85rem; color: var(--text-muted); margin-top: 4px; }
        .page-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

        /* ── STAT CARDS ──────────────────────────────────────────── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 14px; margin-bottom: 24px;
        }
        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 16px; padding: 20px;
            display: flex; align-items: center; gap: 16px;
            transition: var(--transition);
            position: relative; overflow: hidden;
        }
        .stat-card:hover { border-color: var(--border-hover); transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,.25); }
        .stat-icon {
            width: 48px; height: 48px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; flex-shrink: 0;
        }
        .stat-icon.blue   { background: rgba(59,130,246,0.12); }
        .stat-icon.green  { background: rgba(74,222,128,0.12); }
        .stat-icon.amber  { background: rgba(251,191,36,0.12); }
        .stat-icon.violet { background: rgba(167,139,250,0.12); }
        .stat-num { font-size: 1.6rem; font-weight: 800; line-height: 1; }
        .stat-label { font-size: .75rem; color: var(--text-muted); margin-top: 4px; }

        /* ── ALERT STOCK BAJO ────────────────────────────────────── */
        .alert-stock {
            display: flex; align-items: flex-start; gap: 12px;
            background: rgba(251,191,36,0.08);
            border: 1px solid rgba(251,191,36,0.3);
            border-radius: 12px; padding: 14px 18px;
            margin-bottom: 20px; font-size: .85rem;
        }
        .alert-stock .alert-icon { font-size: 18px; flex-shrink: 0; padding-top: 1px; }
        .alert-stock strong { color: var(--amber); }
        .alert-stock a { color: var(--blue-400); cursor: pointer; text-decoration: underline; }
        .alert-close {
            margin-left: auto; background: none; border: none;
            color: var(--text-muted); cursor: pointer; font-size: 16px; flex-shrink: 0;
        }

        /* ── FILTER BAR ──────────────────────────────────────────── */
        .filter-bar {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 14px; padding: 14px 18px;
            display: flex; align-items: center; gap: 12px;
            flex-wrap: wrap; margin-bottom: 16px;
        }
        .filter-bar input,
        .filter-bar select {
            background: var(--bg-surface);
            border: 1px solid var(--border);
            border-radius: 9px; padding: 8px 13px;
            color: var(--text-primary);
            font-family: inherit; font-size: .82rem;
            outline: none; transition: var(--transition);
        }
        .filter-bar input { flex: 1; min-width: 180px; }
        .filter-bar select { min-width: 160px; }
        .filter-bar input:focus,
        .filter-bar select:focus { border-color: var(--blue-500); }
        .filter-bar input::placeholder { color: var(--text-muted); }

        /* ── TABLE ───────────────────────────────────────────────── */
        .table-wrap {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 16px; overflow: hidden;
        }
        table { width: 100%; border-collapse: collapse; font-size: .84rem; }
        thead tr { background: var(--bg-surface); border-bottom: 1px solid var(--border); }
        th {
            padding: 13px 16px;
            text-align: left;
            font-size: .73rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: .06em;
            color: var(--text-muted); white-space: nowrap;
        }
        th.r { text-align: right; }
        th.c { text-align: center; }
        tbody tr {
            border-bottom: 1px solid var(--border);
            transition: background .14s;
        }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:hover { background: var(--bg-card-hover); }
        td { padding: 12px 16px; color: var(--text-primary); vertical-align: middle; }
        td.r { text-align: right; }
        td.c { text-align: center; }
        td code {
            background: rgba(59,130,246,0.1);
            color: var(--blue-300);
            padding: 2px 7px; border-radius: 5px;
            font-size: .8rem;
        }
        .td-nombre .fw { font-weight: 600; }
        .td-nombre small { display: block; font-size: .73rem; color: var(--text-muted); margin-top: 1px; }

        /* badges */
        .badge {
            display: inline-flex; align-items: center;
            padding: 3px 10px; border-radius: 20px;
            font-size: .73rem; font-weight: 700; white-space: nowrap;
        }
        .badge-cat      { background: rgba(99,102,241,0.15); color: #a5b4fc; }
        .badge-active   { background: rgba(74,222,128,0.12); color: var(--green); }
        .badge-inactive { background: rgba(248,113,113,0.12); color: var(--red); }
        .badge-stock-ok  { background: rgba(74,222,128,0.12); color: var(--green); font-size: .82rem; }
        .badge-stock-low { background: rgba(248,113,113,0.12); color: var(--red); font-size: .82rem; }

        /* action buttons */
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 10px; border: 1px solid transparent; font-family: inherit; font-size: .8rem; font-weight: 600; cursor: pointer; transition: var(--transition); text-decoration: none; white-space: nowrap; }
        .btn-primary   { background: var(--blue-600); color: #fff; border-color: var(--blue-600); }
        .btn-primary:hover { background: var(--blue-500); }
        .btn-secondary { background: rgba(148,163,184,0.1); color: var(--text-secondary); border-color: var(--border); }
        .btn-secondary:hover { border-color: var(--border-hover); color: var(--text-primary); }
        .btn-outline-info  { background: transparent; color: var(--cyan); border-color: rgba(56,189,248,0.3); }
        .btn-outline-info:hover  { background: rgba(56,189,248,0.1); }
        .btn-icon { padding: 6px 9px; border-radius: 8px; }
        .btn-icon-edit   { background: rgba(59,130,246,0.1); color: var(--blue-400); border-color: rgba(59,130,246,0.2); }
        .btn-icon-edit:hover { background: rgba(59,130,246,0.2); }
        .btn-icon-stock  { background: rgba(56,189,248,0.1); color: var(--cyan); border-color: rgba(56,189,248,0.2); }
        .btn-icon-stock:hover { background: rgba(56,189,248,0.2); }
        .btn-icon-del    { background: rgba(248,113,113,0.1); color: var(--red); border-color: rgba(248,113,113,0.2); }
        .btn-icon-del:hover { background: rgba(248,113,113,0.2); }
        .btn-icon-view   { background: rgba(148,163,184,0.1); color: var(--text-secondary); border-color: var(--border); }
        .btn-icon-view:hover { border-color: var(--border-hover); color: var(--text-primary); }
        .btn-actions { display: flex; align-items: center; justify-content: center; gap: 5px; }

        /* empty state */
        .empty { padding: 40px; text-align: center; color: var(--text-muted); }
        .empty span { font-size: 40px; display: block; margin-bottom: 10px; }

        /* ── MODAL ───────────────────────────────────────────────── */
        .modal-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,.65); z-index: 200;
            align-items: center; justify-content: center;
            padding: 20px;
        }
        .modal-overlay.show { display: flex; }
        .modal-box {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 20px;
            width: 100%; max-width: 560px;
            max-height: 90vh; overflow-y: auto;
            box-shadow: 0 24px 80px rgba(0,0,0,.5);
            animation: modalIn .2s ease;
        }
        .modal-box.lg { max-width: 720px; }
        @keyframes modalIn {
            from { opacity: 0; transform: scale(.96) translateY(10px); }
            to   { opacity: 1; transform: none; }
        }
        .modal-header {
            display: flex; align-items: center; justify-content: space-between;
            padding: 20px 24px 16px;
            border-bottom: 1px solid var(--border);
        }
        .modal-header h3 { font-size: 1rem; font-weight: 700; }
        .modal-close {
            background: none; border: none; color: var(--text-muted);
            cursor: pointer; font-size: 20px; line-height: 1; padding: 2px 6px; border-radius: 6px;
            transition: var(--transition);
        }
        .modal-close:hover { color: var(--text-primary); background: rgba(255,255,255,0.06); }
        .modal-body { padding: 20px 24px; }
        .modal-footer {
            padding: 16px 24px 20px;
            border-top: 1px solid var(--border);
            display: flex; justify-content: flex-end; gap: 8px;
        }

        /* form */
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .form-grid.full { grid-template-columns: 1fr; }
        .form-group { display: flex; flex-direction: column; gap: 5px; }
        .form-group.span2 { grid-column: 1 / -1; }
        label { font-size: .78rem; font-weight: 600; color: var(--text-secondary); }
        .form-control {
            background: var(--bg-surface);
            border: 1px solid var(--border);
            border-radius: 9px; padding: 9px 12px;
            color: var(--text-primary); font-family: inherit; font-size: .84rem;
            outline: none; transition: var(--transition); width: 100%;
        }
        .form-control:focus { border-color: var(--blue-500); box-shadow: 0 0 0 3px rgba(59,130,246,0.12); }
        .form-control:disabled { opacity: .55; cursor: not-allowed; }
        textarea.form-control { resize: vertical; min-height: 70px; }
        select.form-control option { background: #0f1d3d; }

        /* ── TOAST ───────────────────────────────────────────────── */
        .toast-container { position: fixed; bottom: 24px; right: 24px; z-index: 999; display: flex; flex-direction: column; gap: 8px; }
        .toast-item {
            display: flex; align-items: center; gap: 10px;
            padding: 12px 18px;
            border-radius: 12px;
            font-size: .84rem; font-weight: 600;
            border: 1px solid; min-width: 240px;
            animation: toastIn .25s ease;
            box-shadow: 0 8px 24px rgba(0,0,0,.4);
        }
        @keyframes toastIn { from { opacity:0; transform: translateX(20px); } to { opacity:1; transform:none; } }
        .toast-success { background: rgba(74,222,128,0.12); border-color: rgba(74,222,128,0.3); color: var(--green); }
        .toast-danger  { background: rgba(248,113,113,0.12); border-color: rgba(248,113,113,0.3); color: var(--red); }
        .toast-info    { background: rgba(59,130,246,0.12);  border-color: rgba(59,130,246,0.3);  color: var(--blue-300); }

        /* ── RESPONSIVE ──────────────────────────────────────────── */
        @media (max-width: 768px) {
            .sidebar { width: 64px; }
            .sidebar .logo-text,
            .sidebar .nav-item span:last-child,
            .sidebar .nav-section,
            .sidebar .user-info,
            .sidebar .role-pill,
            .sidebar .btn-logout span { display: none; }
            .sidebar .logo-inner { justify-content: center; }
            .sidebar .nav-item { justify-content: center; padding: 12px; margin: 2px 6px; }
            .sidebar .user-card { padding: 8px; justify-content: center; }
            .sidebar .sidebar-footer { padding: 10px; }
            .main { margin-left: 64px; }
            .content { padding: 16px 14px 40px; }
            .topbar { padding: 0 14px; }
            .form-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 520px) {
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .page-header { flex-direction: column; }
        }
    </style>
</head>
<body>

<!-- ════════════════════════════════════════════════════
     SIDEBAR
════════════════════════════════════════════════════ -->
<aside class="sidebar">
    <div class="logo">
        <div class="logo-inner">
            <div class="logo-icon">AS</div>
            <div class="logo-text">Auto<span>Sync</span></div>
        </div>
    </div>

    <nav class="nav-menu">
        <?php if ($esAdmin): ?>
        <!-- ── Nav Admin ─────────────────────── -->
        <div class="nav-section">Principal</div>
        <a href="<?= $BASE ?>/views/dashboardadmin.php" class="nav-item">
            <span class="nav-emoji">📊</span>
            <span>Dashboard</span>
        </a>

        <div class="nav-section">Gestión</div>
        <a href="<?= $BASE ?>/views/crud/usuarios.php" class="nav-item">
            <span class="nav-emoji">👥</span>
            <span>Usuarios</span>
        </a>
        <a href="<?= $BASE ?>/views/crud/vehiculos.php" class="nav-item">
            <span class="nav-emoji">🚗</span>
            <span>Vehículos</span>
        </a>
        <a href="<?= $BASE ?>/views/crud/citas.php" class="nav-item">
            <span class="nav-emoji">📅</span>
            <span>Citas</span>
        </a>
        <a href="<?= $BASE ?>/views/crud/ordenes.php" class="nav-item">
            <span class="nav-emoji">🔧</span>
            <span>Órdenes de Trabajo</span>
        </a>

        <div class="nav-section">Operaciones</div>
        <a href="<?= $BASE ?>/views/crud/clientes.php" class="nav-item">
            <span class="nav-emoji">👤</span>
            <span>Clientes</span>
        </a>
        <a href="<?= $BASE ?>/views/repuestos_modulo.php" class="nav-item active">
            <span class="nav-emoji">🔩</span>
            <span>Repuestos</span>
        </a>
        <a href="<?= $BASE ?>/views/crud/logs.php" class="nav-item">
            <span class="nav-emoji">📋</span>
            <span>Logs de Auditoría</span>
        </a>

        <div class="nav-section">Sistema</div>
        <a href="<?= $BASE ?>/views/configuracion.php" class="nav-item">
            <span class="nav-emoji">⚙️</span>
            <span>Configuración</span>
        </a>

        <?php else: /* mecanico */ ?>
        <!-- ── Nav Mecánico ───────────────────── -->
        <div class="nav-section">Principal</div>
        <a href="<?= $BASE ?>/views/dashboardmecanico.php" class="nav-item">
            <span class="nav-emoji">🏠</span>
            <span>Mi Panel</span>
        </a>

        <div class="nav-section">Mi Trabajo</div>
        <a href="<?= $BASE ?>/views/crud/ordenes.php" class="nav-item">
            <span class="nav-emoji">🔧</span>
            <span>Mis Órdenes</span>
        </a>
        <a href="<?= $BASE ?>/views/crud/citas.php" class="nav-item">
            <span class="nav-emoji">📅</span>
            <span>Citas</span>
        </a>
        <a href="<?= $BASE ?>/views/crud/vehiculos.php" class="nav-item">
            <span class="nav-emoji">🚗</span>
            <span>Vehículos</span>
        </a>

        <div class="nav-section">Inventario</div>
        <a href="<?= $BASE ?>/views/repuestos_modulo.php" class="nav-item active">
            <span class="nav-emoji">🔩</span>
            <span>Repuestos</span>
        </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar <?= $esAdmin ? 'avatar-admin' : 'avatar-mecanico' ?>">
                <?= $userInit ?>
            </div>
            <div class="user-info">
                <h4><?= htmlspecialchars($userName) ?></h4>
                <p><?= htmlspecialchars($userEmail) ?></p>
            </div>
            <span class="role-pill <?= $role ?>"><?= $esAdmin ? 'Admin' : 'Mec.' ?></span>
        </div>
        <button class="btn-logout" onclick="logout()">← Cerrar Sesión</button>
    </div>
</aside>

<!-- ════════════════════════════════════════════════════
     MAIN
════════════════════════════════════════════════════ -->
<main class="main">

    <!-- Topbar -->
    <header class="topbar">
        <h1>🔩 Inventario de Repuestos</h1>
        <div class="topbar-right">
            <span class="time-badge" id="clock">--:--</span>
            <button class="theme-toggle" onclick="toggleTheme()">
                <span id="themeIcon">🌙</span>
                <span id="themeLabel">Oscuro</span>
            </button>
            <span class="role-badge <?= $role ?>">
                <?= $esAdmin ? '👑 Administrador' : '🔧 Mecánico' ?>
            </span>
        </div>
    </header>

    <!-- Content -->
    <div class="content">

        <!-- Page header -->
        <div class="page-header">
            <div class="page-header-left">
                <h2>Inventario de Repuestos</h2>
                <p><?= $esAdmin ? 'Gestión completa de piezas, stock y categorías' : 'Consulta de repuestos disponibles en el taller' ?></p>
            </div>
            <?php if ($esAdmin): ?>
            <div class="page-actions">
                <button class="btn btn-secondary" onclick="abrirModalCategoria()">🏷️ Categorías</button>
                <button class="btn btn-outline-info"  onclick="abrirModalStock()">⇄ Ajustar Stock</button>
                <button class="btn btn-primary"       onclick="abrirModalRepuesto()">＋ Nuevo Repuesto</button>
            </div>
            <?php endif; ?>
        </div>

        <!-- Stats -->
        <div class="stats-grid" id="statsGrid">
            <div class="stat-card">
                <div class="stat-icon blue">📦</div>
                <div>
                    <div class="stat-num" id="sTotalRepuestos">—</div>
                    <div class="stat-label">Repuestos activos</div>
                </div>
            </div>
            <?php if ($esAdmin): ?>
            <div class="stat-card">
                <div class="stat-icon green">💰</div>
                <div>
                    <div class="stat-num" id="sValorInventario">—</div>
                    <div class="stat-label">Valor en inventario</div>
                </div>
            </div>
            <?php endif; ?>
            <div class="stat-card">
                <div class="stat-icon amber">⚠️</div>
                <div>
                    <div class="stat-num" id="sStockBajo" style="color:var(--amber)">—</div>
                    <div class="stat-label">Stock bajo</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon violet">🏷️</div>
                <div>
                    <div class="stat-num" id="sTotalCategorias">—</div>
                    <div class="stat-label">Categorías</div>
                </div>
            </div>
        </div>

        <!-- Alerta stock bajo -->
        <div id="alertaStock" class="alert-stock" style="display:none">
            <span class="alert-icon">⚠️</span>
            <div>
                <strong>Stock bajo en <span id="alertaCount">0</span> repuesto(s):</strong>
                <span id="alertaLista"></span>.
                <?php if ($esAdmin): ?>
                <a onclick="filtrarPor('bajo')"> Ver repuestos afectados</a>
                <?php endif; ?>
            </div>
            <button class="alert-close" onclick="this.parentElement.style.display='none'">✕</button>
        </div>

        <!-- Filtros -->
        <div class="filter-bar">
            <input type="text" id="buscar" placeholder="🔍  Buscar por nombre, código o marca...">
            <select id="filtroCat">
                <option value="">Todas las categorías</option>
            </select>
            <select id="filtroEstado">
                <option value="">Todos los estados</option>
                <option value="1">Activos</option>
                <option value="0">Inactivos</option>
                <option value="bajo">Stock bajo</option>
            </select>
            <?php if ($esAdmin): ?>
            <button class="btn btn-secondary" onclick="verMovimientos()">📋 Historial</button>
            <?php endif; ?>
        </div>

        <!-- Tabla -->
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>Categoría</th>
                        <th>Marca</th>
                        <th class="c">Stock</th>
                        <th class="c">Mín.</th>
                        <?php if ($esAdmin): ?><th class="r">Costo</th><?php endif; ?>
                        <th class="r">P. Venta</th>
                        <th class="c">Estado</th>
                        <th class="c">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tablaBody">
                    <tr><td colspan="<?= $esAdmin ? 10 : 9 ?>" class="empty"><span>⏳</span>Cargando repuestos...</td></tr>
                </tbody>
            </table>
        </div>

    </div><!-- /content -->
</main>

<!-- ════════════════════════════════════════════════════
     MODALES
════════════════════════════════════════════════════ -->

<!-- ── Modal Repuesto (crear/editar/ver) ───────── -->
<div class="modal-overlay" id="modalRepuesto">
    <div class="modal-box">
        <div class="modal-header">
            <h3 id="modalRepuestoTitle">Nuevo Repuesto</h3>
            <button class="modal-close" onclick="cerrarModal('modalRepuesto')">✕</button>
        </div>
        <form id="formRepuesto">
        <input type="hidden" id="rId" name="id_repuesto">
        <div class="modal-body">
            <div class="form-grid">
                <div class="form-group">
                    <label>Código *</label>
                    <input class="form-control" id="rCodigo" name="codigo" required placeholder="REP-001">
                </div>
                <div class="form-group">
                    <label>Categoría *</label>
                    <select class="form-control" id="rCategoria" name="id_categoria" required>
                        <option value="">Seleccionar...</option>
                    </select>
                </div>
                <div class="form-group span2">
                    <label>Nombre *</label>
                    <input class="form-control" id="rNombre" name="nombre" required placeholder="Ej. Filtro de aceite">
                </div>
                <div class="form-group">
                    <label>Marca</label>
                    <input class="form-control" id="rMarca" name="marca" placeholder="Ej. Bosch">
                </div>
                <div class="form-group">
                    <label>Unidad de medida</label>
                    <select class="form-control" id="rUnidad" name="unidad_medida">
                        <option value="pieza">Pieza</option>
                        <option value="litro">Litro</option>
                        <option value="metro">Metro</option>
                        <option value="kg">Kilogramo</option>
                        <option value="set">Set</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Precio Costo *</label>
                    <input class="form-control" id="rPrecioCosto" name="precio_costo" type="number" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label>Precio Venta *</label>
                    <input class="form-control" id="rPrecioVenta" name="precio_venta" type="number" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label>Stock mínimo</label>
                    <input class="form-control" id="rStockMin" name="stock_minimo" type="number" min="0" value="5">
                </div>
                <div class="form-group">
                    <label>Estado</label>
                    <select class="form-control" id="rEstado" name="estado">
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>
                <div class="form-group span2">
                    <label>Descripción</label>
                    <textarea class="form-control" id="rDescripcion" name="descripcion" placeholder="Descripción opcional..."></textarea>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalRepuesto')">Cancelar</button>
            <?php if ($esAdmin): ?>
            <button type="submit" class="btn btn-primary" id="btnGuardarRepuesto">Guardar</button>
            <?php endif; ?>
        </div>
        </form>
    </div>
</div>

<?php if ($esAdmin): ?>
<!-- ── Modal Ajuste de Stock ───────────────────── -->
<div class="modal-overlay" id="modalStock">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Ajustar Stock</h3>
            <button class="modal-close" onclick="cerrarModal('modalStock')">✕</button>
        </div>
        <form id="formStock">
        <input type="hidden" id="stockId" name="id_repuesto">
        <div class="modal-body">
            <p style="font-size:.85rem;color:var(--text-secondary);margin-bottom:14px">
                Repuesto: <strong id="stockNombre" style="color:var(--text-primary)">—</strong>
                &nbsp;|&nbsp; Stock actual: <strong id="stockActual" style="color:var(--blue-300)">—</strong>
            </p>
            <div class="form-grid">
                <div class="form-group">
                    <label>Tipo de movimiento</label>
                    <select class="form-control" name="tipo_movimiento">
                        <option value="entrada">Entrada (sumar)</option>
                        <option value="salida">Salida (restar)</option>
                        <option value="ajuste">Ajuste manual</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Cantidad *</label>
                    <input class="form-control" name="cantidad" type="number" min="1" required>
                </div>
                <div class="form-group span2">
                    <label>Motivo / Notas</label>
                    <textarea class="form-control" name="notas" placeholder="Ej. Compra a proveedor, uso en orden #45..."></textarea>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalStock')">Cancelar</button>
            <button type="submit" class="btn btn-outline-info">⇄ Aplicar Ajuste</button>
        </div>
        </form>
    </div>
</div>

<!-- ── Modal Categorías ────────────────────────── -->
<div class="modal-overlay" id="modalCategorias">
    <div class="modal-box lg">
        <div class="modal-header">
            <h3>🏷️ Gestión de Categorías</h3>
            <button class="modal-close" onclick="cerrarModal('modalCategorias')">✕</button>
        </div>
        <div class="modal-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
                <div>
                    <p style="font-size:.8rem;font-weight:700;color:var(--text-secondary);margin-bottom:10px;text-transform:uppercase;letter-spacing:.05em">Categorías existentes</p>
                    <div id="listaCategorias" style="display:flex;flex-direction:column;gap:6px">
                        <div style="color:var(--text-muted);font-size:.83rem">Cargando...</div>
                    </div>
                </div>
                <div>
                    <p style="font-size:.8rem;font-weight:700;color:var(--text-secondary);margin-bottom:10px;text-transform:uppercase;letter-spacing:.05em">Nueva / Editar categoría</p>
                    <form id="formCategoria">
                    <input type="hidden" id="catId" name="id_categoria">
                    <div class="form-group" style="margin-bottom:10px">
                        <label>Nombre *</label>
                        <input class="form-control" id="catNombre" name="nombre" required placeholder="Ej. Frenos">
                    </div>
                    <div class="form-group" style="margin-bottom:14px">
                        <label>Descripción</label>
                        <textarea class="form-control" id="catDesc" name="descripcion" placeholder="Descripción opcional..." style="min-height:55px"></textarea>
                    </div>
                    <div style="display:flex;gap:8px">
                        <button type="button" class="btn btn-secondary" onclick="resetFormCat()">Limpiar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Toast -->
<div class="toast-container" id="toastContainer"></div>

<!-- ════════════════════════════════════════════════════
     SCRIPTS
════════════════════════════════════════════════════ -->
<script>
const BASE       = '<?= $BASE ?>';
const CTRL       = `${BASE}/controllers/crepuestos.php`;
const ES_ADMIN   = <?= $esAdmin ? 'true' : 'false' ?>;
const COLS       = <?= $esAdmin ? 10 : 9 ?>;

// ── Estado local ──────────────────────────────────
let repuestos   = [];
let categorias  = [];

// ── Carga inicial ─────────────────────────────────
async function cargarTodo() {
    await Promise.all([cargarRepuestos(), cargarCategorias()]);
}

async function cargarRepuestos() {
    try {
        const res  = await fetch(`${CTRL}?action=listar`, { credentials: 'include' });
        const json = await res.json();
        if (!json.ok) return toast(json.msg || 'Error al cargar', 'danger');

        repuestos = json.data;
        renderStats(json.stats);
        renderAlertaStock(json.stockBajo ?? []);
        renderTabla(repuestos);
    } catch(e) { toast('Error de conexión', 'danger'); }
}

async function cargarCategorias() {
    try {
        const res  = await fetch(`${CTRL}?action=categorias`, { credentials: 'include' });
        const json = await res.json();
        if (!json.ok) return;
        categorias = json.data;
        poblarSelectCategorias();
        if (ES_ADMIN) renderListaCategorias();
    } catch(e) {}
}

// ── Render Stats ──────────────────────────────────
function renderStats(s) {
    if (!s) return;
    document.getElementById('sTotalRepuestos').textContent  = s.total_repuestos ?? 0;
    document.getElementById('sStockBajo').textContent       = s.stock_bajo ?? 0;
    document.getElementById('sTotalCategorias').textContent = s.total_categorias ?? 0;
    if (ES_ADMIN) document.getElementById('sValorInventario').textContent = '$' + Number(s.valor_inventario ?? 0).toLocaleString('es-MX', {minimumFractionDigits:2, maximumFractionDigits:2});
}

// ── Alerta stock ──────────────────────────────────
function renderAlertaStock(lista) {
    const el = document.getElementById('alertaStock');
    if (!lista.length) { el.style.display = 'none'; return; }
    document.getElementById('alertaCount').textContent = lista.length;
    document.getElementById('alertaLista').textContent = lista.map(r => r.nombre).join(', ');
    el.style.display = 'flex';
}

// ── Tabla ─────────────────────────────────────────
function renderTabla(data) {
    const tbody = document.getElementById('tablaBody');
    if (!data.length) {
        tbody.innerHTML = `<tr><td colspan="${COLS}" class="empty"><span>🔍</span>Sin resultados</td></tr>`;
        return;
    }
    tbody.innerHTML = data.map(r => {
        const bajo = r.stock_actual <= r.stock_minimo;
        return `
        <tr data-cat="${r.id_categoria}" data-estado="${r.estado}" data-bajo="${bajo ? 1 : 0}">
            <td><code>${esc(r.codigo)}</code></td>
            <td class="td-nombre">
                <div class="fw">${esc(r.nombre)}</div>
                ${r.descripcion ? `<small>${esc(r.descripcion.substring(0,55))}${r.descripcion.length>55?'...':''}</small>` : ''}
            </td>
            <td><span class="badge badge-cat">${esc(r.categoria ?? '—')}</span></td>
            <td>${esc(r.marca ?? '—')}</td>
            <td class="c">
                <span class="badge ${bajo ? 'badge-stock-low' : 'badge-stock-ok'}">
                    ${r.stock_actual} ${esc(r.unidad_medida)}
                </span>
            </td>
            <td class="c" style="color:var(--text-muted)">${r.stock_minimo}</td>
            ${ES_ADMIN ? `<td class="r">$${fmt(r.precio_costo)}</td>` : ''}
            <td class="r" style="font-weight:600">$${fmt(r.precio_venta)}</td>
            <td class="c"><span class="badge ${r.estado ? 'badge-active' : 'badge-inactive'}">${r.estado ? 'Activo' : 'Inactivo'}</span></td>
            <td class="c">
                <div class="btn-actions">
                    ${ES_ADMIN ? `
                    <button class="btn btn-icon btn-icon-edit"  title="Editar"       onclick="editarRepuesto(${r.id_repuesto})">✏️</button>
                    <button class="btn btn-icon btn-icon-stock" title="Ajustar stock" onclick="ajustarStock(${r.id_repuesto},'${esc(r.nombre)}',${r.stock_actual})">⇄</button>
                    <button class="btn btn-icon btn-icon-del"   title="Desactivar"   onclick="eliminarRepuesto(${r.id_repuesto},'${esc(r.nombre)}')">🗑</button>
                    ` : `
                    <button class="btn btn-icon btn-icon-view"  title="Ver detalle"  onclick="verDetalle(${r.id_repuesto})">👁</button>
                    `}
                </div>
            </td>
        </tr>`;
    }).join('');
}

// ── Filtros ───────────────────────────────────────
function aplicarFiltros() {
    const buscar  = document.getElementById('buscar').value.toLowerCase();
    const catF    = document.getElementById('filtroCat').value;
    const estF    = document.getElementById('filtroEstado').value;

    document.querySelectorAll('#tablaBody tr').forEach(tr => {
        if (!tr.dataset.cat) return; // fila vacía
        const texto = tr.innerText.toLowerCase();
        let ok = true;
        if (buscar && !texto.includes(buscar)) ok = false;
        if (catF  && tr.dataset.cat   !== catF)   ok = false;
        if (estF === '1'    && tr.dataset.estado !== '1')  ok = false;
        if (estF === '0'    && tr.dataset.estado !== '0')  ok = false;
        if (estF === 'bajo' && tr.dataset.bajo   !== '1')  ok = false;
        tr.style.display = ok ? '' : 'none';
    });
}

function filtrarPor(tipo) {
    document.getElementById('filtroEstado').value = tipo;
    aplicarFiltros();
}

document.getElementById('buscar').addEventListener('input', aplicarFiltros);
document.getElementById('filtroCat').addEventListener('change', aplicarFiltros);
document.getElementById('filtroEstado').addEventListener('change', aplicarFiltros);

// ── Selects de categorías ─────────────────────────
function poblarSelectCategorias() {
    const sels = document.querySelectorAll('[id="rCategoria"], [id="filtroCat"]');
    const opt  = (id, nombre) => `<option value="${id}">${esc(nombre)}</option>`;
    document.getElementById('rCategoria').innerHTML =
        '<option value="">Seleccionar...</option>' + categorias.map(c => opt(c.id_categoria, c.nombre)).join('');
    document.getElementById('filtroCat').innerHTML  =
        '<option value="">Todas las categorías</option>' + categorias.map(c => opt(c.id_categoria, c.nombre)).join('');
}

// ── CRUD Repuestos ────────────────────────────────
function abrirModalRepuesto() {
    document.getElementById('formRepuesto').reset();
    document.getElementById('rId').value = '';
    document.getElementById('modalRepuestoTitle').textContent = 'Nuevo Repuesto';
    abrirModal('modalRepuesto');
}

async function editarRepuesto(id) {
    try {
        const res  = await fetch(`${CTRL}?action=ver&id=${id}`, { credentials: 'include' });
        const json = await res.json();
        if (!json.ok) return toast(json.msg, 'danger');
        const d = json.data;
        document.getElementById('rId').value          = d.id_repuesto;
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
        document.getElementById('modalRepuestoTitle').textContent = ES_ADMIN ? 'Editar Repuesto' : 'Detalle de Repuesto';
        if (!ES_ADMIN) {
            document.querySelectorAll('#formRepuesto input, #formRepuesto select, #formRepuesto textarea')
                .forEach(el => el.setAttribute('disabled', true));
        }
        abrirModal('modalRepuesto');
    } catch(e) { toast('Error al cargar repuesto', 'danger'); }
}

// Mecánico solo puede ver
function verDetalle(id) { editarRepuesto(id); }

document.getElementById('formRepuesto').addEventListener('submit', async function(e) {
    e.preventDefault();
    const id     = document.getElementById('rId').value;
    const action = id ? 'editar' : 'crear';
    const btn    = document.getElementById('btnGuardarRepuesto');
    if (btn) btn.disabled = true;
    try {
        const res  = await fetch(`${CTRL}?action=${action}`, { method: 'POST', body: new FormData(this), credentials: 'include' });
        const json = await res.json();
        toast(json.msg, json.ok ? 'success' : 'danger');
        if (json.ok) { cerrarModal('modalRepuesto'); await cargarRepuestos(); }
    } catch(e) { toast('Error de conexión', 'danger'); }
    finally { if (btn) btn.disabled = false; }
});

async function eliminarRepuesto(id, nombre) {
    if (!confirm(`¿Desactivar el repuesto "${nombre}"?`)) return;
    const fd = new FormData();
    fd.append('id_repuesto', id);
    try {
        const res  = await fetch(`${CTRL}?action=eliminar`, { method: 'POST', body: fd, credentials: 'include' });
        const json = await res.json();
        toast(json.msg, json.ok ? 'success' : 'danger');
        if (json.ok) await cargarRepuestos();
    } catch(e) { toast('Error de conexión', 'danger'); }
}

// ── Ajuste de Stock ───────────────────────────────
function abrirModalStock() {
    document.getElementById('formStock').reset();
    document.getElementById('stockId').value = '';
    document.getElementById('stockNombre').textContent = '—';
    document.getElementById('stockActual').textContent = '—';
    abrirModal('modalStock');
}

function ajustarStock(id, nombre, stockActual) {
    document.getElementById('stockId').value = id;
    document.getElementById('stockNombre').textContent = nombre;
    document.getElementById('stockActual').textContent = stockActual;
    abrirModal('modalStock');
}

document.getElementById('formStock')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    try {
        const res  = await fetch(`${CTRL}?action=ajustar_stock`, { method: 'POST', body: new FormData(this), credentials: 'include' });
        const json = await res.json();
        toast(json.msg, json.ok ? 'success' : 'danger');
        if (json.ok) { cerrarModal('modalStock'); await cargarRepuestos(); }
    } catch(e) { toast('Error de conexión', 'danger'); }
});

// ── Categorías ────────────────────────────────────
function abrirModalCategoria() {
    cargarCategorias();
    abrirModal('modalCategorias');
}

function renderListaCategorias() {
    const el = document.getElementById('listaCategorias');
    if (!el) return;
    if (!categorias.length) { el.innerHTML = '<div style="color:var(--text-muted);font-size:.83rem">Sin categorías</div>'; return; }
    el.innerHTML = categorias.map(c => `
        <div style="display:flex;align-items:center;justify-content:space-between;background:var(--bg-surface);border:1px solid var(--border);border-radius:9px;padding:9px 12px;font-size:.83rem">
            <span style="font-weight:600">${esc(c.nombre)}</span>
            <button class="btn btn-icon btn-icon-edit" style="font-size:.75rem;padding:4px 8px" onclick="cargarCategoria(${c.id_categoria},'${esc(c.nombre)}','${esc(c.descripcion??'')}')">✏️</button>
        </div>`).join('');
}

function cargarCategoria(id, nombre, desc) {
    document.getElementById('catId').value     = id;
    document.getElementById('catNombre').value = nombre;
    document.getElementById('catDesc').value   = desc;
}
function resetFormCat() {
    document.getElementById('catId').value     = '';
    document.getElementById('catNombre').value = '';
    document.getElementById('catDesc').value   = '';
}

document.getElementById('formCategoria')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const id     = document.getElementById('catId').value;
    const action = id ? 'editar_categoria' : 'crear_categoria';
    try {
        const res  = await fetch(`${CTRL}?action=${action}`, { method: 'POST', body: new FormData(this), credentials: 'include' });
        const json = await res.json();
        toast(json.msg, json.ok ? 'success' : 'danger');
        if (json.ok) { resetFormCat(); await cargarCategorias(); }
    } catch(e) { toast('Error de conexión', 'danger'); }
});

function verMovimientos() {
    window.location.href = `${BASE}/views/crud/movimientos_repuestos.php`;
}

// ── Helpers ───────────────────────────────────────
function esc(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
}
function fmt(n) { return Number(n).toLocaleString('es-MX',{minimumFractionDigits:2,maximumFractionDigits:2}); }

function abrirModal(id) { document.getElementById(id).classList.add('show'); }
function cerrarModal(id) {
    document.getElementById(id).classList.remove('show');
    // re-enable campos si mecanico los deshabilitó
    if (id === 'modalRepuesto' && !ES_ADMIN) {
        document.querySelectorAll('#formRepuesto input, #formRepuesto select, #formRepuesto textarea')
            .forEach(el => el.removeAttribute('disabled'));
    }
}

// Cerrar modal al click en overlay
document.querySelectorAll('.modal-overlay').forEach(ov => {
    ov.addEventListener('click', e => { if (e.target === ov) cerrarModal(ov.id); });
});

// ── Toast ─────────────────────────────────────────
function toast(msg, tipo = 'success') {
    const t = document.createElement('div');
    t.className = `toast-item toast-${tipo}`;
    const icons = { success:'✅', danger:'❌', info:'ℹ️' };
    t.innerHTML = `<span>${icons[tipo] ?? '•'}</span>${msg}`;
    document.getElementById('toastContainer').appendChild(t);
    setTimeout(() => t.remove(), 3200);
}

// ── Theme ─────────────────────────────────────────
function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem('as_theme', theme);
    document.getElementById('themeIcon').textContent  = theme === 'light' ? '☀️' : '🌙';
    document.getElementById('themeLabel').textContent = theme === 'light' ? 'Claro' : 'Oscuro';
}
function toggleTheme() {
    applyTheme(document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
}
applyTheme(localStorage.getItem('as_theme') || 'dark');

// ── Clock ─────────────────────────────────────────
function updateClock() {
    document.getElementById('clock').textContent =
        new Date().toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
}
updateClock();
setInterval(updateClock, 1000);

// ── Logout ────────────────────────────────────────
function logout() {
    window.location.href = '<?= $BASE ?>/controllers/cauth.php?action=logout';
}

// ── Active nav ────────────────────────────────────
const currentPath = window.location.pathname;
document.querySelectorAll('.nav-item').forEach(item => {
    item.classList.remove('active');
    const href = item.getAttribute('href');
    if (href && currentPath.includes(href.split('/').pop().replace('.php','')))
        item.classList.add('active');
});
// forzar repuestos activo
document.querySelectorAll('.nav-item').forEach(item => {
    if (item.getAttribute('href')?.includes('repuestos_modulo')) item.classList.add('active');
});

// ── Session check ─────────────────────────────────
setInterval(async () => {
    try {
        const res  = await fetch('<?= $BASE ?>/controllers/cauth.php?action=check');
        const data = await res.json();
        if (!data.success) {
            alert('Tu sesión ha expirado.');
            window.location.href = '<?= $BASE ?>/views/login.php';
        }
    } catch(e) {}
}, 300000);

// ── Init ──────────────────────────────────────────
cargarTodo();
</script>
</body>
</html>