<?php
$pageTitle    = 'Gestión de Vehículos';
$pageIcon     = '🚗';
$iconBg       = 'rgba(245,158,11,0.12)';
$iconColor    = '#f59e0b';
$allowedRoles = ['admin', 'mecanico', 'cliente'];
require_once 'crud_header.php';
$isAdmin    = ($currentUser['rol'] === 'admin');
$isMecanico = ($currentUser['rol'] === 'mecanico');
$isCliente  = ($currentUser['rol'] === 'cliente');
?>

<div class="stats-row">
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(245,158,11,0.12);color:#f59e0b">🚗</div>
    <div class="stat-info"><div class="num" id="statTotal">—</div><div class="lbl">Total vehículos</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(34,197,94,0.12);color:#22c55e">✓</div>
    <div class="stat-info"><div class="num" id="statActivos">—</div><div class="lbl">Activos</div></div>
  </div>
</div>

<div class="toolbar">
  <div class="search-wrap" style="position:relative;display:flex;align-items:center">
    <span class="ico">🔍</span>
    <input type="text" id="searchInput"
           placeholder="Buscar por placa, marca, modelo, cliente, n° documento..."
           autocomplete="off"
           oninput="buscarEnTabla(this.value); actualizarContador()">
    <button id="btnLimpiarBusqueda"
            onclick="limpiarBusqueda()"
            style="display:none;position:absolute;right:10px;background:none;border:none;
                   cursor:pointer;color:#9ca3af;font-size:1rem;padding:0;line-height:1"
            title="Limpiar búsqueda">✕</button>
  </div>
  <div id="searchInfo" style="font-size:0.78rem;color:#6b7280;margin-top:4px;min-height:16px"></div>
  <?php if (!$isCliente): ?>
  <button class="btn btn-primary" onclick="openModal('modalCreate')">+ Registrar Vehículo</button>
  <?php endif; ?>
</div>

<?php if ($isCliente): ?>
<div class="alert alert-warn" style="margin-bottom:16px">🚗 Mostrando solo sus vehículos. Contacte al taller para registrar uno nuevo.</div>
<?php endif; ?>

<div class="table-wrap">
  <table id="tbl">
    <thead>
      <tr>
        <th>ID</th><th>Placa</th><th>Marca / Modelo</th><th>Año</th>
        <th>Tipo</th><th>Km</th><th>Cliente</th><th>Estado</th><th>Acciones</th>
      </tr>
    </thead>
    <tbody id="tbody"><tr><td colspan="9" class="table-loading">Cargando...</td></tr></tbody>
  </table>
</div>

<!-- MODAL VER DETALLE VEHÍCULO -->
<div class="modal-overlay" id="modalView">
  <div class="modal">
    <div class="modal-header">
      <h2>👁 Detalle del Vehículo</h2>
      <button class="modal-close" onclick="closeModal('modalView')">✕</button>
    </div>
    <div class="modal-body">
      <div class="form-grid" id="viewBody"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modalView')">Cerrar</button>
      <?php if (!$isCliente): ?><button class="btn btn-primary" id="btnViewEdit">✏ Editar</button><?php endif; ?>
    </div>
  </div>
</div>

<!-- MODAL CREAR (solo admin/mecánico) -->
<?php if (!$isCliente): ?>
<div class="modal-overlay" id="modalCreate">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h2>Registrar Vehículo</h2>
      <button class="modal-close" onclick="closeModal('modalCreate')">✕</button>
    </div>
    <div class="modal-body">
      <div id="createAlert"></div>
      <form id="formCreate" class="form-grid">
        <input type="hidden" name="cliente_id" id="cClienteId">
        <div class="form-group span2" style="position:relative">
          <label>Cliente *</label>
          <input type="text" id="cClienteBuscar" autocomplete="off"
                 placeholder="Buscar por nombre o número de documento..."
                 oninput="buscarCliente(this.value)"
                 style="padding-right:36px">
          <span id="cClienteCheck" style="position:absolute;right:12px;top:36px;font-size:1.1rem;display:none">✅</span>
          <div id="cClienteSugerencias" style="
            position:absolute;top:100%;left:0;right:0;z-index:999;
            background:#fff;border:1px solid #d1d5db;border-radius:8px;
            box-shadow:0 8px 24px rgba(0,0,0,0.12);max-height:220px;
            overflow-y:auto;display:none;">
          </div>
          <span class="form-hint" id="cClienteHint">Escriba al menos 2 caracteres para buscar.</span>
        </div>
        <div class="form-group"><label>Placa *</label><input name="placa" required placeholder="ABC123" style="text-transform:uppercase"></div>
        <div class="form-group"><label>Marca *</label><input name="marca" required placeholder="Toyota, Chevrolet..."></div>
        <div class="form-group"><label>Modelo *</label><input name="modelo" required placeholder="Corolla, Spark..."></div>
        <div class="form-group"><label>Año *</label><input name="anio" type="number" required placeholder="2020" min="1990" max="2030"></div>
        <div class="form-group"><label>Color</label><input name="color" placeholder="Blanco, Negro..."></div>
        <div class="form-group"><label>Kilometraje</label><input name="kilometraje" type="number" placeholder="45000"></div>
        <div class="form-group">
          <label>Tipo</label>
          <select name="tipo">
            <option value="sedan">Sedán</option><option value="suv">SUV</option>
            <option value="pickup">Pickup</option><option value="van">Van</option>
            <option value="moto">Moto</option><option value="otro">Otro</option>
          </select>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modalCreate')">Cancelar</button>
      <button class="btn btn-primary" onclick="crear()">Registrar</button>
    </div>
  </div>
</div>

<!-- MODAL EDITAR -->
<div class="modal-overlay" id="modalEdit">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h2>Editar Vehículo</h2>
      <button class="modal-close" onclick="closeModal('modalEdit')">✕</button>
    </div>
    <div class="modal-body">
      <div id="editAlert"></div>
      <form id="formEdit" class="form-grid">
        <input type="hidden" name="id" id="eId">
        <div class="form-group"><label>Placa *</label><input name="placa" id="ePlaca" required style="text-transform:uppercase"></div>
        <div class="form-group"><label>Marca *</label><input name="marca" id="eMarca" required></div>
        <div class="form-group"><label>Modelo *</label><input name="modelo" id="eModelo" required></div>
        <div class="form-group"><label>Año *</label><input name="anio" id="eAnio" type="number" required></div>
        <div class="form-group"><label>Color</label><input name="color" id="eColor"></div>
        <div class="form-group"><label>Kilometraje</label><input name="kilometraje" id="eKm" type="number"></div>
        <div class="form-group">
          <label>Tipo</label>
          <select name="tipo" id="eTipo">
            <option value="sedan">Sedán</option><option value="suv">SUV</option>
            <option value="pickup">Pickup</option><option value="van">Van</option>
            <option value="moto">Moto</option><option value="otro">Otro</option>
          </select>
        </div>
        <div class="form-group">
          <label>Estado</label>
          <select name="estado" id="eEstado"><option value="activo">Activo</option><option value="inactivo">Inactivo</option></select>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modalEdit')">Cancelar</button>
      <button class="btn btn-primary" onclick="actualizar()">Guardar</button>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
const IS_ADMIN    = <?= $isAdmin    ? 'true' : 'false' ?>;
const IS_CLIENTE  = <?= $isCliente  ? 'true' : 'false' ?>;
const IS_MECANICO = <?= $isMecanico ? 'true' : 'false' ?>;

/* ── BÚSQUEDA ─────────────────────────────────────────────────
   Usa el atributo data-busqueda de cada <tr> que incluye:
   placa, marca, modelo, año, tipo, nombre cliente, nº documento,
   estado, km y color — así se puede buscar por cualquier campo.
──────────────────────────────────────────────────────────────── */
function buscarEnTabla(q) {
  const term = q.toLowerCase().trim();
  document.querySelectorAll('#tbl tbody tr[data-busqueda]').forEach(tr => {
    tr.style.display = (!term || tr.dataset.busqueda.includes(term)) ? '' : 'none';
  });
}

function actualizarContador() {
  const q    = document.getElementById('searchInput').value.trim();
  const info = document.getElementById('searchInfo');
  const btnX = document.getElementById('btnLimpiarBusqueda');

  btnX.style.display = q ? 'block' : 'none';

  // Quitar fila "sin resultados" previa
  const prev = document.getElementById('filaNoResultados');
  if (prev) prev.remove();

  if (!q) { info.textContent = ''; return; }

  // Contar filas visibles reales
  let reales = 0;
  document.querySelectorAll('#tbl tbody tr[data-busqueda]').forEach(tr => {
    if (tr.style.display !== 'none') reales++;
  });

  if (reales === 0) {
    info.innerHTML = `Sin resultados para "<strong>${q}</strong>"`;
    const tr = document.createElement('tr');
    tr.id = 'filaNoResultados';
    tr.innerHTML = `<td colspan="9" class="table-empty" style="color:#6b7280;padding:28px 0">
      🔍 No se encontraron vehículos con "<strong>${q}</strong>".
      Puedes buscar por placa, marca, modelo, nombre del cliente o número de documento.
    </td>`;
    document.querySelector('#tbl tbody').appendChild(tr);
  } else {
    info.textContent = `${reales} resultado${reales !== 1 ? 's' : ''} encontrado${reales !== 1 ? 's' : ''}`;
  }
}

function limpiarBusqueda() {
  const input = document.getElementById('searchInput');
  input.value = '';
  buscarEnTabla('');
  actualizarContador();
  input.focus();
}

/* ── VER DETALLE ────────────────────────────────────────────── */
function openView(v) {
  const field = (lbl, val) => `
    <div class="form-group">
      <label>${lbl}</label>
      <input type="text" value="${e(val || '—')}" disabled style="opacity:.8">
    </div>`;
  document.getElementById('viewBody').innerHTML =
    field('Placa', v.placa) +
    field('Marca', v.marca) +
    field('Modelo', v.modelo) +
    field('Año', v.anio) +
    field('Color', v.color) +
    field('Tipo', v.tipo) +
    field('Kilometraje', v.kilometraje ? Number(v.kilometraje).toLocaleString() + ' km' : '—') +
    field('Propietario', v.cliente_nombre) +
    `<div class="form-group"><label>Estado</label><div style="margin-top:6px">${estadoBadge(v.estado)}</div></div>`;
  const btnEdit = document.getElementById('btnViewEdit');
  if (btnEdit) btnEdit.onclick = () => { closeModal('modalView'); openEdit(v); };
  openModal('modalView');
}

/* ── CARGAR DATOS ───────────────────────────────────────────── */
async function loadData() {
  let res;
  try {
    if (IS_CLIENTE) {
      const clienteId = <?= $currentUser['id'] ?>;
      res = await api('cvehiculos.php', { action: 'getOwn', cliente_id: clienteId });
    } else {
      res = await api('cvehiculos.php', { action: 'list' });
    }
  } catch(err) {
    document.getElementById('tbody').innerHTML =
      `<tr><td colspan="9" class="table-empty" style="color:#ef4444">
        ✗ Error de conexión: ${err.message}. Revisa la consola (F12).
      </td></tr>`;
    return;
  }

  if (!res.success) {
    document.getElementById('tbody').innerHTML =
      `<tr><td colspan="9" class="table-empty" style="color:#ef4444">
        ✗ ${res.message || 'Error al cargar los vehículos'}
      </td></tr>`;
    toast(res.message || 'Error al cargar', 'err');
    return;
  }

  const data = res.data || [];
  document.getElementById('statTotal').textContent   = data.length;
  document.getElementById('statActivos').textContent = data.filter(v => v.estado === 'activo').length;

  const tbody = document.getElementById('tbody');
  if (!data.length) {
    tbody.innerHTML = '<tr><td colspan="9" class="table-empty">Sin vehículos registrados</td></tr>';
    return;
  }

  tbody.innerHTML = data.map(v => {
    // data-busqueda: todos los campos por los que se puede buscar (incluye documento)
    const busqueda = [
      v.placa, v.marca, v.modelo, v.anio, v.tipo,
      v.cliente_nombre, v.cliente_documento, v.estado,
      v.kilometraje, v.color
    ].join(' ').toLowerCase();

    return `
    <tr data-busqueda="${e(busqueda)}">
      <td class="text-mono">#${v.id}</td>
      <td><strong class="text-mono">${e(v.placa)}</strong></td>
      <td>${e(v.marca)} ${e(v.modelo)}</td>
      <td>${e(v.anio)}</td>
      <td><span class="badge badge-gray">${e(v.tipo)}</span></td>
      <td class="text-muted">${v.kilometraje ? Number(v.kilometraje).toLocaleString() + ' km' : '—'}</td>
      <td class="text-muted">
        ${e(v.cliente_nombre)}
        ${v.cliente_documento ? `<br><small style="color:#6b7280;font-size:0.75rem">Doc: ${e(v.cliente_documento)}</small>` : ''}
      </td>
      <td>${estadoBadge(v.estado)}</td>
      <td>
        <div class="actions">
          <button class="btn btn-secondary btn-sm" onclick='openView(${JSON.stringify(v)})'>👁</button>
          ${!IS_CLIENTE ? `<button class="btn btn-secondary btn-sm" onclick='openEdit(${JSON.stringify(v)})'>✏ Editar</button>` : ''}
          ${IS_ADMIN    ? `<button class="btn btn-danger btn-sm" onclick="confirmarEliminar(${v.id},'${e(v.placa)}')">🗑</button>` : ''}
        </div>
      </td>
    </tr>`;
  }).join('');

  // Re-aplicar filtro si ya había algo escrito
  const q = document.getElementById('searchInput').value;
  if (q) { buscarEnTabla(q); actualizarContador(); }
}

/* ── CREAR ──────────────────────────────────────────────────── */
async function crear() {
  const clienteId = document.getElementById('cClienteId').value;
  if (!clienteId) {
    document.getElementById('createAlert').innerHTML =
      `<div class="alert alert-error">✗ Debe seleccionar un cliente de la lista</div>`;
    document.getElementById('cClienteBuscar').focus();
    return;
  }
  const fd  = new FormData(document.getElementById('formCreate'));
  const res = await api('cvehiculos.php', { action: 'create' }, 'POST', Object.fromEntries(fd));
  document.getElementById('createAlert').innerHTML = res.success
    ? `<div class="alert alert-success">✓ ${res.message}</div>`
    : `<div class="alert alert-error">✗ ${res.message}</div>`;
  if (res.success) {
    closeModal('modalCreate');
    document.getElementById('formCreate').reset();
    document.getElementById('cClienteId').value          = '';
    document.getElementById('cClienteBuscar').value      = '';
    document.getElementById('cClienteCheck').style.display = 'none';
    document.getElementById('cClienteHint').textContent  = 'Escriba al menos 2 caracteres para buscar.';
    loadData();
    toast(res.message);
  }
}

/* ── BUSCADOR DE CLIENTES (autocomplete en modal crear) ─────── */
let _buscarTimer = null;

function buscarCliente(q) {
  document.getElementById('cClienteId').value          = '';
  document.getElementById('cClienteCheck').style.display = 'none';
  clearTimeout(_buscarTimer);
  const sugs = document.getElementById('cClienteSugerencias');
  if (q.length < 2) { sugs.style.display = 'none'; return; }
  document.getElementById('cClienteHint').textContent = 'Buscando...';
  _buscarTimer = setTimeout(async () => {
    const res = await api('cclientes.php', { action: 'search', q });
    if (!res.success || !res.data.length) {
      sugs.innerHTML = `<div style="padding:12px 16px;color:#6b7280;font-size:0.875rem">Sin resultados para "${q}"</div>`;
      sugs.style.display = 'block';
      document.getElementById('cClienteHint').textContent = 'No se encontró el cliente.';
      return;
    }
    sugs.innerHTML = res.data.map(c => `
      <div onclick="seleccionarCliente(${c.id},'${e(c.nombre)} ${e(c.apellido)}','${e(c.numero_documento)}')"
           style="padding:10px 16px;cursor:pointer;border-bottom:1px solid #f3f4f6;
                  display:flex;justify-content:space-between;align-items:center;font-size:0.875rem"
           onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
        <strong>${e(c.nombre)} ${e(c.apellido)}</strong>
        <span style="color:#6b7280;font-size:0.8rem">${e(c.numero_documento)}</span>
      </div>`).join('');
    sugs.style.display = 'block';
    document.getElementById('cClienteHint').textContent = `${res.data.length} cliente(s). Seleccione uno.`;
  }, 300);
}

function seleccionarCliente(id, nombre, documento) {
  document.getElementById('cClienteId').value           = id;
  document.getElementById('cClienteBuscar').value       = nombre;
  document.getElementById('cClienteCheck').style.display = 'inline';
  document.getElementById('cClienteSugerencias').style.display = 'none';
  document.getElementById('cClienteHint').textContent   = `✓ Cliente seleccionado (Doc: ${documento})`;
}

document.addEventListener('click', ev => {
  if (!ev.target.closest('#cClienteBuscar') && !ev.target.closest('#cClienteSugerencias')) {
    const s = document.getElementById('cClienteSugerencias');
    if (s) s.style.display = 'none';
  }
});

/* ── EDITAR ─────────────────────────────────────────────────── */
function openEdit(v) {
  document.getElementById('eId').value     = v.id;
  document.getElementById('ePlaca').value  = v.placa;
  document.getElementById('eMarca').value  = v.marca;
  document.getElementById('eModelo').value = v.modelo;
  document.getElementById('eAnio').value   = v.anio;
  document.getElementById('eColor').value  = v.color || '';
  document.getElementById('eKm').value     = v.kilometraje || '';
  document.getElementById('eTipo').value   = v.tipo;
  document.getElementById('eEstado').value = v.estado;
  document.getElementById('editAlert').innerHTML = '';
  openModal('modalEdit');
}

async function actualizar() {
  const fd   = new FormData(document.getElementById('formEdit'));
  const body = Object.fromEntries(fd);
  const res  = await api('cvehiculos.php', { action: 'update', id: body.id }, 'POST', body);
  document.getElementById('editAlert').innerHTML = res.success
    ? `<div class="alert alert-success">✓ ${res.message}</div>`
    : `<div class="alert alert-error">✗ ${res.message}</div>`;
  if (res.success) { closeModal('modalEdit'); loadData(); toast(res.message); }
}

/* ── ELIMINAR ───────────────────────────────────────────────── */
function confirmarEliminar(id, placa) {
  openConfirm('Eliminar Vehículo', `¿Eliminar el vehículo con placa "${placa}"?`, async () => {
    const res = await api('cvehiculos.php', { action: 'delete', id }, 'POST', { id });
    if (res.success) { loadData(); toast(res.message); }
    else toast(res.message, 'err');
  });
}

/* ── INICIO: loadData() se llama DESPUÉS del footer          ──
   porque api(), toast() y estadoBadge() se definen en
   crud_footer.php — si se llama aquí, aún no existen.
──────────────────────────────────────────────────────────────── */
</script>
<?php require_once 'crud_footer.php'; ?>
<script>
/* Este script va DESPUÉS del footer, así api() ya está definida */
loadData();
</script>