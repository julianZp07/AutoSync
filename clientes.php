<?php
$pageTitle    = 'Gestión de Clientes';
$pageIcon     = '🙋';
$iconBg       = 'rgba(34,197,94,0.12)';
$iconColor    = '#22c55e';
$allowedRoles = ['admin', 'mecanico'];
require_once 'crud_header.php';
$isAdmin = ($currentUser['rol'] === 'admin');
?>

<div class="stats-row">
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(34,197,94,0.12);color:#22c55e">🙋</div>
    <div class="stat-info"><div class="num" id="statTotal">—</div><div class="lbl">Total clientes</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(61,126,255,0.12);color:#3d7eff">✓</div>
    <div class="stat-info"><div class="num" id="statActivos">—</div><div class="lbl">Activos</div></div>
  </div>
</div>

<div class="toolbar">
  <div class="search-wrap">
    <span class="ico">🔍</span>
    <input type="text" id="searchInput" placeholder="Buscar por nombre, doc, email..." oninput="filterTable('searchInput','tbl')">
  </div>
  <button class="btn btn-primary" onclick="openModal('modalCreate')">+ Nuevo Cliente</button>
</div>

<div class="table-wrap">
  <table id="tbl">
    <thead>
      <tr>
        <th>ID</th><th>Nombre</th><th>Documento</th><th>Teléfono</th>
        <th>Email</th><th>Ciudad</th><th>Estado</th><th>Acciones</th>
      </tr>
    </thead>
    <tbody id="tbody"><tr><td colspan="8" class="table-loading">Cargando...</td></tr></tbody>
  </table>
</div>

<!-- MODAL VER DETALLE CLIENTE -->
<div class="modal-overlay" id="modalView">
  <div class="modal">
    <div class="modal-header">
      <h2>👁 Detalle del Cliente</h2>
      <button class="modal-close" onclick="closeModal('modalView')">✕</button>
    </div>
    <div class="modal-body">
      <div class="form-grid" id="viewBody"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modalView')">Cerrar</button>
      <button class="btn btn-primary" id="btnViewEdit">✏ Editar</button>
    </div>
  </div>
</div>

<!-- MODAL CREAR -->
<div class="modal-overlay" id="modalCreate">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h2>Registrar Cliente</h2>
      <button class="modal-close" onclick="closeModal('modalCreate')">✕</button>
    </div>
    <div class="modal-body">
      <div id="createAlert"></div>
      <form id="formCreate" class="form-grid">
        <div class="form-group"><label>Nombre *</label><input name="nombre" required placeholder="Nombre"></div>
        <div class="form-group"><label>Apellido *</label><input name="apellido" required placeholder="Apellido"></div>
        <div class="form-group">
          <label>Tipo Documento</label>
          <select name="tipo_documento"><option value="CC">CC</option><option value="CE">CE</option><option value="NIT">NIT</option><option value="PASAPORTE">Pasaporte</option></select>
        </div>
        <div class="form-group"><label>N° Documento *</label><input name="numero_documento" required placeholder="Número"></div>
        <div class="form-group"><label>Teléfono *</label><input name="telefono" required placeholder="3001234567"></div>
        <div class="form-group"><label>Email</label><input name="email" type="email" placeholder="Opcional"></div>
        <div class="form-group"><label>Ciudad</label><input name="ciudad" placeholder="Ciudad"></div>
        <div class="form-group span2"><label>Dirección</label><input name="direccion" placeholder="Dirección completa"></div>
      </form>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modalCreate')">Cancelar</button>
      <button class="btn btn-primary" onclick="crear()">Registrar Cliente</button>
    </div>
  </div>
</div>

<!-- MODAL EDITAR -->
<div class="modal-overlay" id="modalEdit">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h2>Editar Cliente</h2>
      <button class="modal-close" onclick="closeModal('modalEdit')">✕</button>
    </div>
    <div class="modal-body">
      <div id="editAlert"></div>
      <form id="formEdit" class="form-grid">
        <input type="hidden" name="id" id="eId">
        <div class="form-group"><label>Nombre *</label><input name="nombre" id="eNombre" required></div>
        <div class="form-group"><label>Apellido *</label><input name="apellido" id="eApellido" required></div>
        <div class="form-group">
          <label>Tipo Documento</label>
          <select name="tipo_documento" id="eTipoDoc"><option value="CC">CC</option><option value="CE">CE</option><option value="NIT">NIT</option><option value="PASAPORTE">Pasaporte</option></select>
        </div>
        <div class="form-group"><label>N° Documento *</label><input name="numero_documento" id="eDoc" required></div>
        <div class="form-group"><label>Teléfono *</label><input name="telefono" id="eTel" required></div>
        <div class="form-group"><label>Email</label><input name="email" type="email" id="eEmail"></div>
        <div class="form-group"><label>Ciudad</label><input name="ciudad" id="eCiudad"></div>
        <div class="form-group"><label>Dirección</label><input name="direccion" id="eDireccion"></div>
        <?php if ($isAdmin): ?>
        <div class="form-group">
          <label>Estado</label>
          <select name="estado" id="eEstado"><option value="activo">Activo</option><option value="inactivo">Inactivo</option></select>
        </div>
        <?php else: ?>
        <input type="hidden" name="estado" value="activo">
        <?php endif; ?>
      </form>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modalEdit')">Cancelar</button>
      <button class="btn btn-primary" onclick="actualizar()">Guardar</button>
    </div>
  </div>
</div>

<script>
const IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;

function openView(c) {
  const field = (lbl, val) => `
    <div class="form-group">
      <label>${lbl}</label>
      <input type="text" value="${e(val || '—')}" disabled style="opacity:.8">
    </div>`;
  document.getElementById('viewBody').innerHTML =
    field('Nombre', c.nombre + ' ' + c.apellido) +
    field('Tipo Doc.', c.tipo_documento) +
    field('N° Documento', c.numero_documento) +
    field('Teléfono', c.telefono) +
    field('Email', c.email) +
    field('Ciudad', c.ciudad) +
    field('Dirección', c.direccion) +
    `<div class="form-group"><label>Estado</label><div style="margin-top:6px">${estadoBadge(c.estado)}</div></div>`;
  document.getElementById('btnViewEdit').onclick = () => { closeModal('modalView'); openEdit(c); };
  openModal('modalView');
}

async function loadData() {
  const res = await api('cclientes.php', { action: 'list' });
  if (!res.success) { toast(res.message, 'err'); return; }
  const data = res.data;
  document.getElementById('statTotal').textContent   = data.length;
  document.getElementById('statActivos').textContent = data.filter(c => c.estado === 'activo').length;
  const tbody = document.getElementById('tbody');
  if (!data.length) { tbody.innerHTML = '<tr><td colspan="8" class="table-empty">Sin clientes registrados</td></tr>'; return; }
  tbody.innerHTML = data.map(c => `
    <tr>
      <td class="text-mono">#${c.id}</td>
      <td><strong>${e(c.nombre)} ${e(c.apellido)}</strong></td>
      <td class="text-mono">${e(c.tipo_documento)}: ${e(c.numero_documento)}</td>
      <td>${e(c.telefono)}</td>
      <td class="text-muted">${e(c.email)}</td>
      <td>${e(c.ciudad)}</td>
      <td>${estadoBadge(c.estado)}</td>
      <td>
        <div class="actions">
          <button class="btn btn-secondary btn-sm" onclick='openView(${JSON.stringify(c)})'>👁</button>
          <button class="btn btn-secondary btn-sm" onclick='openEdit(${JSON.stringify(c)})'>✏ Editar</button>
          ${IS_ADMIN ? `<button class="btn btn-danger btn-sm" onclick="confirmarEliminar(${c.id},'${e(c.nombre)} ${e(c.apellido)}')">🗑</button>` : ''}
        </div>
      </td>
    </tr>`).join('');
}

async function crear() {
  const fd = new FormData(document.getElementById('formCreate'));
  const res = await api('cclientes.php', { action: 'create' }, 'POST', Object.fromEntries(fd));
  document.getElementById('createAlert').innerHTML = res.success
    ? `<div class="alert alert-success">✓ ${res.message}</div>`
    : `<div class="alert alert-error">✗ ${res.message}</div>`;
  if (res.success) { closeModal('modalCreate'); document.getElementById('formCreate').reset(); loadData(); toast(res.message); }
}

function openEdit(c) {
  document.getElementById('eId').value        = c.id;
  document.getElementById('eNombre').value    = c.nombre;
  document.getElementById('eApellido').value  = c.apellido;
  document.getElementById('eTipoDoc').value   = c.tipo_documento;
  document.getElementById('eDoc').value       = c.numero_documento;
  document.getElementById('eTel').value       = c.telefono;
  document.getElementById('eEmail').value     = c.email || '';
  document.getElementById('eCiudad').value    = c.ciudad || '';
  document.getElementById('eDireccion').value = c.direccion || '';
  if (IS_ADMIN) document.getElementById('eEstado').value = c.estado;
  document.getElementById('editAlert').innerHTML = '';
  openModal('modalEdit');
}

async function actualizar() {
  const fd = new FormData(document.getElementById('formEdit'));
  const body = Object.fromEntries(fd);
  const res = await api('cclientes.php', { action: 'update', id: body.id }, 'POST', body);
  document.getElementById('editAlert').innerHTML = res.success
    ? `<div class="alert alert-success">✓ ${res.message}</div>`
    : `<div class="alert alert-error">✗ ${res.message}</div>`;
  if (res.success) { closeModal('modalEdit'); loadData(); toast(res.message); }
}

function confirmarEliminar(id, nombre) {
  openConfirm('Eliminar Cliente', `¿Eliminar a "${nombre}"? Se eliminarán sus vehículos y citas.`, async () => {
    const res = await api('cclientes.php', { action: 'delete', id }, 'POST', { id });
    if (res.success) { loadData(); toast(res.message); }
    else toast(res.message, 'err');
  });
}

loadData();
</script>
<?php require_once 'crud_footer.php'; ?>
