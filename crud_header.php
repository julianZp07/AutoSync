<?php
/**
 * AutoSync – Encabezado compartido para vistas CRUD
 * Uso: include 'crud_header.php'; al inicio de cada vista
 * Variables requeridas antes del include:
 *   $pageTitle  = 'Usuarios';
 *   $pageIcon   = '👥';
 *   $iconBg     = 'rgba(61,126,255,0.15)';
 *   $iconColor  = '#3d7eff';
 *   $allowedRoles = ['admin']; // roles que pueden acceder
 */

if (!defined('MODEL_PATH')) {
    // Buscar config.php subiendo niveles (funciona desde cualquier profundidad)
    $configPath = __DIR__;
    for ($i = 0; $i < 5; $i++) {
        if (file_exists($configPath . '/config/config.php')) {
            require_once $configPath . '/config/config.php';
            break;
        }
        $configPath = dirname($configPath);
    }
}
if (!function_exists('isAuthenticated')) {
    require_once MODEL_PATH . '../includes/functions.php';
}
if (session_status() === PHP_SESSION_NONE) session_start();

// Verificar autenticación
if (!isAuthenticated()) {
    header('Location: ' . BASE_URL . '/views/login.php');
    exit();
}

// Verificar rol
if (!empty($allowedRoles) && !hasRole($allowedRoles)) {
    header('Location: ' . BASE_URL . '/views/dashboard' . $_SESSION['user_role'] . '.php');
    exit();
}

$currentUser = currentUser();
$rolClass    = 'role-' . $currentUser['rol'];
$rolLabel    = ucfirst($currentUser['rol']);
$baseUrl     = BASE_URL;
$assetsUrl   = $baseUrl . '/views/crud/assets/crud.css';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle ?? 'CRUD') ?> — AutoSync</title>
  <!-- Bootstrap 5 CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- Estilos propios (después de Bootstrap para poder sobreescribir) -->
  <link rel="stylesheet" href="<?= $baseUrl ?>/views/crud/assets/crud.css">
</head>
<body>

<div id="toast"></div>

<script>
  if (typeof BASE_URL        === 'undefined') var BASE_URL        = '<?= $baseUrl ?>';
  if (typeof CURRENT_USER_ID === 'undefined') var CURRENT_USER_ID = <?= (int)$currentUser['id'] ?>;
  if (typeof CURRENT_ROL     === 'undefined') var CURRENT_ROL     = '<?= $currentUser['rol'] ?>';
</script>

<!-- Confirm Dialog -->
<div class="confirm-overlay" id="confirmOverlay">
  <div class="confirm-box">
    <div class="confirm-icon">⚠️</div>
    <h3 id="confirmTitle">¿Confirmar acción?</h3>
    <p id="confirmMsg">Esta acción no se puede deshacer.</p>
    <div class="confirm-btns">
      <button class="btn btn-secondary" onclick="closeConfirm()">Cancelar</button>
      <button class="btn btn-danger" id="confirmBtn">Eliminar</button>
    </div>
  </div>
</div>

<nav class="topbar">
  <div class="topbar-left">
    <a href="<?= $baseUrl ?>" class="topbar-brand">Auto<span>Sync</span></a>
    <span class="topbar-sep">/</span>
    <span class="topbar-title"><?= htmlspecialchars($pageTitle ?? '') ?></span>
  </div>
  <div class="topbar-right">
    <span class="role-badge <?= $rolClass ?>"><?= $rolLabel ?> — <?= htmlspecialchars($currentUser['nombre']) ?></span>
    <a href="<?= $baseUrl ?>/controllers/cauth.php?action=logout" class="btn-logout">← Salir</a>
  </div>
</nav>

<div class="page-wrap">
<div class="page-header">
  <h1>
    <span class="icon" style="background:<?= $iconBg ?? 'rgba(61,126,255,0.12)' ?>;color:<?= $iconColor ?? '#3d7eff' ?>"><?= $pageIcon ?? '📋' ?></span>
    <?= htmlspecialchars($pageTitle ?? '') ?>
  </h1>
  <div style="display:flex;gap:10px;align-items:center;" id="headerActions"></div>
</div>