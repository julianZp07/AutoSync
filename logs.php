<?php
$pageTitle    = 'Registro de Auditoría';
$pageIcon     = '🔍';
$iconBg       = 'rgba(139,92,246,0.12)';
$iconColor    = '#a78bfa';
$allowedRoles = ['admin'];
require_once 'crud_header.php';
?>

<div class="alert alert-warn" style="margin-bottom:16px">
  🔒 Los logs son <strong>inmutables</strong>. Este módulo es solo de lectura. Ningún usuario puede modificar ni eliminar registros de auditoría.
</div>

<div class="stats-row">
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(139,92,246,0.12);color:#a78bfa">📋</div>
    <div class="stat-info"><div class="num" id="statTotal">—</div><div class="lbl">Total registros</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(239,68,68,0.12);color:#ef4444">🚫</div>
    <div class="stat-info"><div class="num" id="statDenied">—</div><div class="lbl">Accesos denegados</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(245,158,11,0.12);color:#f59e0b">⚠</div>
    <div class="stat-info"><div class="num" id="statFailed">—</div><div class="lbl">Login fallido</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(34,197,94,0.12);color:#22c55e">✓</div>
    <div class="stat-info"><div class="num" id="statLogin">—</div><div class="lbl">Logins exitosos</div></div>
  </div>
</div>

<!-- FILTROS -->
<div class="toolbar" style="flex-wrap:wrap;gap:10px">
  <div class="search-wrap">
    <span class="ico">🔍</span>
    <input type="text" id="searchInput" placeholder="Buscar en logs..." oninput="filterTable('searchInput','tbl')">
  </div>
  <select id="filtroRol" class="btn btn-secondary" style="height:36px;cursor:pointer" onchange="applyFilters()">
    <option value="">Todos los roles</option>
    <option value="admin">Admin</option>
    <option value="mecanico">Mecánico</option>
    <option value="cliente">Cliente</option>
    <option value="desconocido">Desconocido</option>
  </select>
  <select id="filtroAccion" class="btn btn-secondary" style="height:36px;cursor:pointer" onchange="applyFilters()">
    <option value="">Todas las acciones</option>
    <option value="LOGIN">LOGIN</option>
    <option value="LOGIN_FALLIDO">LOGIN_FALLIDO</option>
    <option value="ACCESO_DENEGADO">ACCESO_DENEGADO</option>
    <option value="CREAR_USUARIO">CREAR_USUARIO</option>
    <option value="ACTUALIZAR_USUARIO">ACTUALIZAR_USUARIO</option>
    <option value="ELIMINAR_USUARIO">ELIMINAR_USUARIO</option>
    <option value="CREAR_CLIENTE">CREAR_CLIENTE</option>
    <option value="CREAR_CITA">CREAR_CITA</option>
    <option value="CANCELAR_CITA">CANCELAR_CITA</option>
    <option value="CREAR_ORDEN">CREAR_ORDEN</option>
    <option value="ACTUALIZAR_ESTADO_ORDEN">ACTUALIZAR_ESTADO_ORDEN</option>
  </select>
  <input type="date" id="filtroDesde" class="btn btn-secondary" style="height:36px;cursor:pointer;font-family:var(--font)" onchange="applyFilters()">
  <input type="date" id="filtroHasta" class="btn btn-secondary" style="height:36px;cursor:pointer;font-family:var(--font)" onchange="applyFilters()">
  <button class="btn btn-secondary" onclick="resetFilters()">↺ Limpiar</button>
  <button class="btn btn-primary" onclick="loadData()">↻ Actualizar</button>
</div>

<div class="table-wrap">
  <table id="tbl">
    <thead>
      <tr>
        <th>ID</th><th>Fecha</th><th>Usuario</th><th>Rol</th>
        <th>Acción</th><th>Detalle</th><th>IP</th>
      </tr>
    </thead>
    <tbody id="tbody"><tr><td colspan="7" class="table-loading">Cargando...</td></tr></tbody>
  </table>
</div>

<script>
let allData = [];

function accionBadge(accion) {
  if (!accion) return '—';
  const map = {
    'LOGIN':                  'badge-green',
    'LOGIN_FALLIDO':          'badge-red',
    'ACCESO_DENEGADO':        'badge-red',
    'ELIMINAR_USUARIO':       'badge-red',
    'ELIMINAR_CLIENTE':       'badge-red',
    'ELIMINAR_VEHICULO':      'badge-red',
    'ELIMINAR_CITA':          'badge-red',
    'ELIMINAR_ORDEN':         'badge-red',
    'CANCELAR_CITA':          'badge-yellow',
    'CAMBIO_PASSWORD':        'badge-yellow',
    'ACTUALIZAR_ROL':         'badge-yellow',
    'ACTUALIZAR_USUARIO':     'badge-blue',
    'ACTUALIZAR_PERFIL':      'badge-blue',
    'ACTUALIZAR_CLIENTE':     'badge-blue',
    'ACTUALIZAR_VEHICULO':    'badge-blue',
    'ACTUALIZAR_CITA':        'badge-blue',
    'ACTUALIZAR_ESTADO_ORDEN':'badge-purple',
    'ACTUALIZAR_ORDEN':       'badge-blue',
  };
  const cls = map[accion] || 'badge-gray';
  return `<span class="badge ${cls}">${e(accion)}</span>`;
}

async function loadData() {
  const params = { action: 'list' };
  const rol    = document.getElementById('filtroRol').value;
  const accion = document.getElementById('filtroAccion').value;
  const desde  = document.getElementById('filtroDesde').value;
  const hasta  = document.getElementById('filtroHasta').value;
  // Los filtros se aplican en JS sobre los datos ya cargados para mayor interactividad
  const res = await api('clogs.php', params);
  if (!res.success) { toast(res.message || 'Error al cargar logs', 'err'); return; }
  allData = res.data || [];
  renderTable(allData);
}

function applyFilters() {
  const rol    = document.getElementById('filtroRol').value.toLowerCase();
  const accion = document.getElementById('filtroAccion').value.toUpperCase();
  const desde  = document.getElementById('filtroDesde').value;
  const hasta  = document.getElementById('filtroHasta').value;

  let filtered = allData.filter(log => {
    if (rol    && log.rol    !== rol)    return false;
    if (accion && log.accion !== accion) return false;
    if (desde  && log.fecha < desde)    return false;
    if (hasta  && log.fecha.substring(0,10) > hasta) return false;
    return true;
  });
  renderTable(filtered);
}

function resetFilters() {
  document.getElementById('filtroRol').value    = '';
  document.getElementById('filtroAccion').value = '';
  document.getElementById('filtroDesde').value  = '';
  document.getElementById('filtroHasta').value  = '';
  document.getElementById('searchInput').value  = '';
  renderTable(allData);
}

function renderTable(data) {
  document.getElementById('statTotal').textContent   = data.length;
  document.getElementById('statDenied').textContent  = data.filter(l => l.accion === 'ACCESO_DENEGADO').length;
  document.getElementById('statFailed').textContent  = data.filter(l => l.accion === 'LOGIN_FALLIDO').length;
  document.getElementById('statLogin').textContent   = data.filter(l => l.accion === 'LOGIN').length;

  const tbody = document.getElementById('tbody');
  if (!data.length) { tbody.innerHTML = '<tr><td colspan="7" class="table-empty">Sin registros de auditoría</td></tr>'; return; }

  tbody.innerHTML = data.map(log => {
    const isDangerous = ['ACCESO_DENEGADO','LOGIN_FALLIDO','ELIMINAR_USUARIO','ELIMINAR_ORDEN'].includes(log.accion);
    return `<tr ${isDangerous ? 'style="background:rgba(239,68,68,0.04)"' : ''}>
      <td class="text-mono">#${log.id}</td>
      <td class="text-muted" style="white-space:nowrap">${fDate(log.fecha)}</td>
      <td>
        <span style="font-size:.82rem">${e(log.usuario_email)}</span>
        ${log.usuario_id ? `<br><span class="text-mono" style="font-size:.68rem;color:var(--muted)">id: ${log.usuario_id}</span>` : ''}
      </td>
      <td>${rolBadge(log.rol)}</td>
      <td>${accionBadge(log.accion)}</td>
      <td style="max-width:300px;font-size:.78rem;color:var(--muted2)">${e(log.detalle)}</td>
      <td class="text-mono" style="font-size:.72rem;color:var(--muted)">${e(log.ip)}</td>
    </tr>`;
  }).join('');
}

loadData();
// Auto-refresh cada 30 segundos
setInterval(loadData, 30000);
</script>
<?php require_once 'crud_footer.php'; ?>
