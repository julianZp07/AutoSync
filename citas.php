<?php
$pageTitle    = 'Gestión de Citas';
$pageIcon     = '📅';
$iconBg       = 'rgba(236,72,153,0.12)';
$iconColor    = '#ec4899';
$allowedRoles = ['admin', 'mecanico', 'cliente'];
require_once 'crud_header.php';
$isAdmin    = ($currentUser['rol'] === 'admin');
$isMecanico = ($currentUser['rol'] === 'mecanico');
$isCliente  = ($currentUser['rol'] === 'cliente');
?>

<!-- MODAL VER DETALLE CITA -->
<div class="modal-overlay" id="modalView">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h2>👁 Detalle de Cita</h2>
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

<div class="stats-row">
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(245,158,11,0.12);color:#f59e0b">⏳</div>
    <div class="stat-info"><div class="num" id="statPend">—</div><div class="lbl">Pendientes</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(61,126,255,0.12);color:#3d7eff">✓</div>
    <div class="stat-info"><div class="num" id="statConf">—</div><div class="lbl">Confirmadas</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(139,92,246,0.12);color:#a78bfa">🔧</div>
    <div class="stat-info"><div class="num" id="statProc">—</div><div class="lbl">En proceso</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(34,197,94,0.12);color:#22c55e">✅</div>
    <div class="stat-info"><div class="num" id="statComp">—</div><div class="lbl">Completadas</div></div>
  </div>
</div>

<div class="toolbar">
  <div style="display:flex;flex-direction:column;gap:4px">
    <div class="search-wrap" style="position:relative;display:flex;align-items:center">
      <span class="ico">🔍</span>
      <input type="text" id="searchInput"
             placeholder="Buscar por cliente, vehículo, servicio, fecha, mecánico..."
             autocomplete="off"
             oninput="buscarEnTabla(this.value); actualizarContador()">
      <button id="btnLimpiarBusqueda"
              onclick="limpiarBusqueda()"
              style="display:none;position:absolute;right:10px;background:none;border:none;
                     cursor:pointer;color:#9ca3af;font-size:1rem;padding:0;line-height:1"
              title="Limpiar búsqueda">✕</button>
    </div>
    <div id="searchInfo" style="font-size:0.78rem;color:#6b7280;min-height:16px"></div>
  </div>
  <button class="btn btn-primary" onclick="openModal('modalCreate')">+ Nueva Cita</button>
</div>

<?php if ($isCliente): ?>
<div class="alert alert-warn" style="margin-bottom:16px">
  📅 Mostrando sus citas. Puede <strong>cancelar</strong> citas pendientes o confirmadas. Las citas en proceso o completadas no se pueden cancelar.
</div>
<?php elseif ($isMecanico): ?>
<div class="alert alert-warn" style="margin-bottom:16px">
  🔧 Mostrando solo las citas <strong>asignadas a usted</strong>. Puede actualizar el estado y agregar notas.
</div>
<?php endif; ?>

<div class="table-wrap">
  <table id="tbl">
    <thead>
      <tr>
        <th>ID</th><th>Cliente</th><th>Vehículo</th><th>Fecha</th>
        <th>Hora</th><th>Servicio</th><th>Estado</th>
        <?php if (!$isCliente): ?><th>Mecánico</th><?php endif; ?>
        <th>Acciones</th>
      </tr>
    </thead>
    <tbody id="tbody"><tr><td colspan="9" class="table-loading">Cargando...</td></tr></tbody>
  </table>
</div>

<!-- ══════════════════════════════════════
     MODAL CREAR
══════════════════════════════════════ -->
<div class="modal-overlay" id="modalCreate">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h2>Agendar Cita</h2>
      <button class="modal-close" onclick="closeModal('modalCreate')">✕</button>
    </div>
    <div class="modal-body">
      <div id="createAlert"></div>
      <form id="formCreate" class="form-grid">

        <input type="hidden" name="cliente_id"  id="cClienteId">
        <input type="hidden" name="vehiculo_id" id="cVehiculoId">

        <?php if (!$isCliente): ?>
        <!-- Buscador de Cliente (admin/mecánico) -->
        <div class="form-group span2" style="position:relative">
          <label>Cliente *</label>
          <input type="text" id="cClienteBuscar" autocomplete="off"
                 placeholder="Buscar por nombre o número de documento..."
                 oninput="buscarCliente(this.value)">
          <span id="cClienteCheck" style="position:absolute;right:12px;top:36px;font-size:1.1rem;display:none">✅</span>
          <div id="cClienteSugs" class="autocomplete-dropdown"></div>
          <span class="form-hint" id="cClienteHint">Escriba al menos 2 caracteres para buscar.</span>
        </div>

        <!-- Selector de Vehículo (se carga al elegir cliente) -->
        <div class="form-group span2">
          <label>Vehículo *</label>
          <select id="cVehiculoSel" disabled
                  onchange="document.getElementById('cVehiculoId').value=this.value"
                  style="background:#f9fafb;cursor:not-allowed">
            <option value="">— Primero seleccione un cliente —</option>
          </select>
          <span class="form-hint" id="cVehiculoHint">Los vehículos aparecerán al seleccionar un cliente.</span>
        </div>

        <?php else: ?>
        <!-- Cliente: solo elige su propio vehículo -->
        <div class="form-group span2">
          <label>Su Vehículo *</label>
          <select id="cVehiculoSel"
                  onchange="document.getElementById('cVehiculoId').value=this.value">
            <option value="">Cargando sus vehículos...</option>
          </select>
          <span class="form-hint" id="cVehiculoHint">Seleccione el vehículo para el servicio.</span>
        </div>
        <?php endif; ?>

        <div class="form-group">
          <label>Fecha *</label>
          <input name="fecha_cita" type="date" required min="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
          <label>Hora *</label>
          <input name="hora_cita" type="time" required>
        </div>

        <div class="form-group span2">
          <label>Tipo de Servicio *</label>
          <input name="tipo_servicio" required placeholder="Mantenimiento, Cambio de aceite, Diagnóstico...">
        </div>

        <div class="form-group span2">
          <label>Descripción del problema</label>
          <textarea name="descripcion" rows="3" placeholder="Describa el problema o servicio que necesita..."></textarea>
        </div>

        <?php if ($isAdmin): ?>
        <!-- Mecánico Asignado (solo admin) -->
        <div class="form-group span2" style="position:relative">
          <label>Mecánico Asignado <span style="color:#9ca3af;font-weight:400">(opcional)</span></label>
          <input type="hidden" name="usuario_asignado" id="cMecanicoId">
          <input type="text" id="cMecanicoBuscar" autocomplete="off"
                 placeholder="Buscar mecánico por nombre..."
                 oninput="buscarMecanico(this.value)">
          <span id="cMecanicoCheck" style="position:absolute;right:12px;top:36px;font-size:1.1rem;display:none">✅</span>
          <div id="cMecanicoSugs" class="autocomplete-dropdown"></div>
          <span class="form-hint">El mecánico recibirá esta cita en su panel.</span>
        </div>
        <?php endif; ?>

        <?php if (!$isCliente): ?>
        <div class="form-group span2">
          <label>Notas internas <span style="color:#9ca3af;font-weight:400">(no visibles al cliente)</span></label>
          <textarea name="notas" rows="2" placeholder="Notas adicionales para el taller..."></textarea>
        </div>
        <?php endif; ?>

      </form>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modalCreate')">Cancelar</button>
      <button class="btn btn-primary" onclick="crear()">Agendar Cita</button>
    </div>
  </div>
</div>

<!-- ══════════════════════════════════════
     MODAL EDITAR (admin/mecánico)
══════════════════════════════════════ -->
<?php if (!$isCliente): ?>
<div class="modal-overlay" id="modalEdit">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h2>Editar Cita</h2>
      <button class="modal-close" onclick="closeModal('modalEdit')">✕</button>
    </div>
    <div class="modal-body">
      <div id="editAlert"></div>
      <form id="formEdit" class="form-grid">
        <input type="hidden" name="id"          id="eId">
        <input type="hidden" name="cliente_id"  id="eClienteId">
        <input type="hidden" name="vehiculo_id" id="eVehiculoId">

        <!-- Info de solo lectura -->
        <div class="form-group">
          <label>Cliente</label>
          <input type="text" id="eClienteNombre" disabled style="background:#f3f4f6;color:#6b7280">
        </div>
        <div class="form-group">
          <label>Vehículo</label>
          <input type="text" id="eVehiculoDesc"  disabled style="background:#f3f4f6;color:#6b7280">
        </div>

        <div class="form-group">
          <label>Fecha *</label>
          <input name="fecha_cita" id="eFecha" type="date" required
                 <?= $isMecanico ? 'disabled style="background:#f3f4f6;color:#6b7280"' : '' ?>>
        </div>
        <div class="form-group">
          <label>Hora *</label>
          <input name="hora_cita" id="eHora" type="time" required
                 <?= $isMecanico ? 'disabled style="background:#f3f4f6;color:#6b7280"' : '' ?>>
        </div>

        <div class="form-group span2">
          <label>Tipo de Servicio *</label>
          <input name="tipo_servicio" id="eServicio" required
                 <?= $isMecanico ? 'disabled style="background:#f3f4f6;color:#6b7280"' : '' ?>>
        </div>

        <div class="form-group <?= $isAdmin ? '' : 'span2' ?>">
          <label>Estado</label>
          <select name="estado" id="eEstado">
            <?php if ($isAdmin): ?>
            <option value="pendiente">⏳ Pendiente</option>
            <option value="confirmada">✓ Confirmada</option>
            <option value="en_proceso">🔧 En Proceso</option>
            <option value="completada">✅ Completada</option>
            <option value="cancelada">✗ Cancelada</option>
            <?php else: ?>
            <option value="confirmada">✓ Confirmada</option>
            <option value="en_proceso">🔧 En Proceso</option>
            <option value="completada">✅ Completada</option>
            <?php endif; ?>
          </select>
        </div>

        <?php if ($isAdmin): ?>
        <div class="form-group" style="position:relative">
          <label>Mecánico Asignado</label>
          <input type="hidden" name="usuario_asignado" id="eMecanicoId">
          <input type="text" id="eMecanicoBuscar" autocomplete="off"
                 placeholder="Buscar mecánico..." oninput="buscarMecanicoEdit(this.value)">
          <span id="eMecanicoCheck" style="position:absolute;right:12px;top:36px;font-size:1.1rem;display:none">✅</span>
          <div id="eMecanicoSugs" class="autocomplete-dropdown"></div>
        </div>
        <?php endif; ?>

        <div class="form-group span2">
          <label>Descripción</label>
          <textarea name="descripcion" id="eDesc" rows="2"
                    <?= $isMecanico ? 'disabled style="background:#f3f4f6;color:#6b7280"' : '' ?>></textarea>
        </div>
        <div class="form-group span2">
          <label>Notas internas</label>
          <textarea name="notas" id="eNotas" rows="2" placeholder="Notas del taller..."></textarea>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modalEdit')">Cancelar</button>
      <button class="btn btn-primary" onclick="actualizar()">Guardar Cambios</button>
    </div>
  </div>
</div>
<?php endif; ?>

<style>
.autocomplete-dropdown {
  position:absolute; top:100%; left:0; right:0; z-index:999;
  background:#fff; border:1px solid #d1d5db; border-radius:8px;
  box-shadow:0 8px 24px rgba(0,0,0,0.12); max-height:200px;
  overflow-y:auto; display:none;
}
.autocomplete-dropdown .ac-item {
  padding:10px 16px; cursor:pointer; border-bottom:1px solid #f3f4f6;
  display:flex; justify-content:space-between; align-items:center;
  font-size:0.875rem; transition:background 0.15s;
}
.autocomplete-dropdown .ac-item:hover { background:#f9fafb; }
.autocomplete-dropdown .ac-empty { padding:12px 16px; color:#6b7280; font-size:0.875rem; }
</style>

<script>
const IS_ADMIN    = <?= $isAdmin    ? 'true' : 'false' ?>;
const IS_CLIENTE  = <?= $isCliente  ? 'true' : 'false' ?>;
const IS_MECANICO = <?= $isMecanico ? 'true' : 'false' ?>;
<?php if ($isCliente): ?>
const MY_CLIENTE_ID = <?= (int)$currentUser['id'] ?>;
<?php endif; ?>

function openView(c) {
  const field = (lbl, val) => `
    <div class="form-group">
      <label>${lbl}</label>
      <input type="text" value="${e(String(val || '—'))}" disabled style="opacity:.8">
    </div>`;
  document.getElementById('viewBody').innerHTML =
    field('Cliente', c.cliente_nombre) +
    field('Teléfono', c.cliente_telefono) +
    field('Vehículo', (c.placa || '') + (c.vehiculo_desc ? ' — ' + c.vehiculo_desc : '')) +
    field('Fecha', fDateOnly(c.fecha_cita)) +
    field('Hora', c.hora_cita) +
    field('Tipo de Servicio', c.tipo_servicio) +
    field('Descripción', c.descripcion) +
    field('Mecánico Asignado', c.mecanico_nombre || 'Sin asignar') +
    field('Notas', c.notas) +
    `<div class="form-group"><label>Estado</label><div style="margin-top:6px">${estadoBadge(c.estado)}</div></div>`;
  const btnEdit = document.getElementById('btnViewEdit');
  if (btnEdit) btnEdit.onclick = () => { closeModal('modalView'); openEdit(c); };
  openModal('modalView');
}

// ── Cargar tabla ──
async function loadData() {
  let res;
  try {
    if (IS_CLIENTE) {
      res = await api('ccitas.php', { action: 'getOwn', cliente_id: MY_CLIENTE_ID });
    } else {
      res = await api('ccitas.php', { action: 'list' });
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
        ✗ ${res.message || 'Error al cargar las citas'}
      </td></tr>`;
    toast(res.message || 'Error al cargar', 'err');
    return;
  }

  const data = res.data || [];

  document.getElementById('statPend').textContent = data.filter(c => c.estado === 'pendiente').length;
  document.getElementById('statConf').textContent = data.filter(c => c.estado === 'confirmada').length;
  document.getElementById('statProc').textContent = data.filter(c => c.estado === 'en_proceso').length;
  document.getElementById('statComp').textContent = data.filter(c => c.estado === 'completada').length;

  const tbody = document.getElementById('tbody');
  if (!data.length) { tbody.innerHTML = '<tr><td colspan="9" class="table-empty">Sin citas registradas</td></tr>'; return; }

  tbody.innerHTML = data.map(c => {
    const puedeCancelar = ['pendiente','confirmada'].includes(c.estado);
    // Todos los campos buscables en un atributo data-busqueda
    const busqueda = [
      c.cliente_nombre, c.cliente_telefono, c.placa,
      c.vehiculo_desc, c.fecha_cita, c.hora_cita,
      c.tipo_servicio, c.estado, c.mecanico_nombre,
      c.descripcion, c.notas
    ].join(' ').toLowerCase();

    return `<tr data-busqueda="${e(busqueda)}">
      <td class="text-mono">#${c.id}</td>
      <td><strong>${e(c.cliente_nombre)}</strong><br>
          <span class="text-muted" style="font-size:.72rem">${e(c.cliente_telefono ?? '')}</span></td>
      <td><span class="text-mono">${e(c.placa ?? '')}</span><br>
          <span class="text-muted" style="font-size:.72rem">${e(c.vehiculo_desc ?? '')}</span></td>
      <td>${fDateOnly(c.fecha_cita)}</td>
      <td class="text-mono">${e(c.hora_cita)}</td>
      <td>${e(c.tipo_servicio)}</td>
      <td>${estadoBadge(c.estado)}</td>
      ${!IS_CLIENTE ? `<td class="text-muted">${e(c.mecanico_nombre ?? '—')}</td>` : ''}
      <td><div class="actions">
        <button class="btn btn-secondary btn-sm" onclick='openView(${JSON.stringify(c)})'>👁</button>
        ${!IS_CLIENTE ? `<button class="btn btn-secondary btn-sm" onclick='openEdit(${JSON.stringify(c)})'>✏ Editar</button>` : ''}
        ${puedeCancelar ? `<button class="btn btn-danger btn-sm" onclick="cancelarCita(${c.id},${c.cliente_id})">✗ Cancelar</button>` : ''}
        ${IS_ADMIN ? `<button class="btn btn-danger btn-sm" onclick="eliminarCita(${c.id})">🗑</button>` : ''}
      </div></td>
    </tr>`;
  }).join('');

  // Re-aplicar filtro si hay búsqueda activa
  const q = document.getElementById('searchInput').value;
  if (q) { buscarEnTabla(q); actualizarContador(); }
}

// ── Crear ──
async function crear() {
  if (!IS_CLIENTE && !document.getElementById('cClienteId').value) {
    document.getElementById('createAlert').innerHTML = `<div class="alert alert-error">✗ Debe seleccionar un cliente de la lista</div>`;
    document.getElementById('cClienteBuscar').focus(); return;
  }
  if (!document.getElementById('cVehiculoId').value) {
    document.getElementById('createAlert').innerHTML = `<div class="alert alert-error">✗ Debe seleccionar un vehículo</div>`;
    document.getElementById('cVehiculoSel').focus(); return;
  }
  if (IS_CLIENTE) document.getElementById('cClienteId').value = MY_CLIENTE_ID;

  const fd  = new FormData(document.getElementById('formCreate'));
  const obj = Object.fromEntries(fd);

  const res = await api('ccitas.php', { action: 'create' }, 'POST', obj);
  document.getElementById('createAlert').innerHTML = res.success
    ? `<div class="alert alert-success">✓ ${res.message}</div>`
    : `<div class="alert alert-error">✗ ${res.message}</div>`;

  if (res.success) { closeModal('modalCreate'); resetCreateForm(); loadData(); toast(res.message); }
}

function resetCreateForm() {
  document.getElementById('formCreate').reset();
  document.getElementById('cClienteId').value  = '';
  document.getElementById('cVehiculoId').value = '';
  if (!IS_CLIENTE) {
    document.getElementById('cClienteBuscar').value = '';
    document.getElementById('cClienteCheck').style.display = 'none';
    document.getElementById('cClienteHint').textContent = 'Escriba al menos 2 caracteres para buscar.';
    const sel = document.getElementById('cVehiculoSel');
    sel.innerHTML = '<option value="">— Primero seleccione un cliente —</option>';
    sel.disabled = true; sel.style.cursor = 'not-allowed';
  }
  if (IS_ADMIN) {
    document.getElementById('cMecanicoId').value     = '';
    document.getElementById('cMecanicoBuscar').value = '';
    document.getElementById('cMecanicoCheck').style.display = 'none';
  }
}

// ── Editar ──
function openEdit(c) {
  document.getElementById('eId').value           = c.id;
  document.getElementById('eClienteId').value    = c.cliente_id;
  document.getElementById('eVehiculoId').value   = c.vehiculo_id;
  document.getElementById('eClienteNombre').value= c.cliente_nombre ?? '';
  document.getElementById('eVehiculoDesc').value = (c.placa ?? '') + ' — ' + (c.vehiculo_desc ?? '');
  document.getElementById('eFecha').value        = c.fecha_cita;
  document.getElementById('eHora').value         = c.hora_cita;
  document.getElementById('eServicio').value     = c.tipo_servicio;
  document.getElementById('eEstado').value       = c.estado;
  document.getElementById('eDesc').value         = c.descripcion || '';
  document.getElementById('eNotas').value        = c.notas || '';
  if (IS_ADMIN) {
    document.getElementById('eMecanicoId').value     = c.usuario_asignado || '';
    document.getElementById('eMecanicoBuscar').value = c.mecanico_nombre  || '';
    document.getElementById('eMecanicoCheck').style.display = c.mecanico_nombre ? 'inline' : 'none';
    document.getElementById('eMecanicoSugs').style.display  = 'none';
  }
  document.getElementById('editAlert').innerHTML = '';
  openModal('modalEdit');
}

async function actualizar() {
  const fd   = new FormData(document.getElementById('formEdit'));
  const body = Object.fromEntries(fd);
  // Restaurar campos disabled del mecánico (no van en FormData)
  if (IS_MECANICO) {
    body.fecha_cita    = document.getElementById('eFecha').value;
    body.hora_cita     = document.getElementById('eHora').value;
    body.tipo_servicio = document.getElementById('eServicio').value;
    body.descripcion   = document.getElementById('eDesc').value;
  }
  const res = await api('ccitas.php', { action: 'update', id: body.id }, 'POST', body);
  document.getElementById('editAlert').innerHTML = res.success
    ? `<div class="alert alert-success">✓ ${res.message}</div>`
    : `<div class="alert alert-error">✗ ${res.message}</div>`;
  if (res.success) { closeModal('modalEdit'); loadData(); toast(res.message); }
}

// ── Cancelar / Eliminar ──
async function cancelarCita(id, clienteId) {
  openConfirm('Cancelar Cita', '¿Está seguro de que desea cancelar esta cita?', async () => {
    const res = await api('ccitas.php', { action: 'cancel', id }, 'POST', { id, cliente_id: clienteId });
    if (res.success) { loadData(); toast(res.message); } else toast(res.message, 'err');
  });
}
async function eliminarCita(id) {
  openConfirm('Eliminar Cita', '¿Eliminar permanentemente esta cita?', async () => {
    const res = await api('ccitas.php', { action: 'delete', id }, 'POST', { id });
    if (res.success) { loadData(); toast(res.message); } else toast(res.message, 'err');
  });
}

// ══════════════════════════════════════
// BUSCADORES
// ══════════════════════════════════════

// ── Buscar Cliente ──
let _tCliente = null;
function buscarCliente(q) {
  document.getElementById('cClienteId').value  = '';
  document.getElementById('cVehiculoId').value = '';
  document.getElementById('cClienteCheck').style.display = 'none';
  const sel = document.getElementById('cVehiculoSel');
  sel.innerHTML = '<option value="">— Primero seleccione un cliente —</option>';
  sel.disabled = true; sel.style.cursor = 'not-allowed'; sel.style.background = '#f9fafb';
  clearTimeout(_tCliente);
  const sugs = document.getElementById('cClienteSugs');
  if (q.length < 2) { sugs.style.display = 'none'; return; }
  document.getElementById('cClienteHint').textContent = 'Buscando...';
  _tCliente = setTimeout(async () => {
    const res = await api('cclientes.php', { action: 'search', q });
    if (!res.success || !res.data.length) {
      sugs.innerHTML = `<div class="ac-empty">Sin resultados para "${e(q)}"</div>`;
      sugs.style.display = 'block';
      document.getElementById('cClienteHint').textContent = 'No se encontró el cliente.'; return;
    }
    sugs.innerHTML = res.data.map(c =>
      `<div class="ac-item" onclick="seleccionarCliente(${c.id},'${e(c.nombre)} ${e(c.apellido)}','${e(c.numero_documento)}')">
        <strong>${e(c.nombre)} ${e(c.apellido)}</strong>
        <span style="color:#6b7280;font-size:.8rem">${e(c.numero_documento)}</span>
       </div>`).join('');
    sugs.style.display = 'block';
    document.getElementById('cClienteHint').textContent = `${res.data.length} resultado(s). Seleccione uno.`;
  }, 300);
}

async function seleccionarCliente(id, nombre, documento) {
  document.getElementById('cClienteId').value     = id;
  document.getElementById('cClienteBuscar').value = nombre;
  document.getElementById('cClienteCheck').style.display = 'inline';
  document.getElementById('cClienteSugs').style.display  = 'none';
  document.getElementById('cClienteHint').textContent    = `✓ Cliente seleccionado (Doc: ${documento})`;
  // Cargar vehículos del cliente
  const sel = document.getElementById('cVehiculoSel');
  document.getElementById('cVehiculoId').value = '';
  sel.innerHTML = '<option value="">Cargando vehículos...</option>';
  sel.disabled = true; sel.style.cursor = 'wait';
  document.getElementById('cVehiculoHint').textContent = 'Cargando...';
  const res = await api('cvehiculos.php', { action: 'getOwn', cliente_id: id });
  if (!res.success || !res.data.length) {
    sel.innerHTML = '<option value="">Sin vehículos registrados</option>';
    document.getElementById('cVehiculoHint').textContent = '⚠ El cliente no tiene vehículos. Regístrelo en el módulo Vehículos.';
    return;
  }
  sel.innerHTML = '<option value="">— Seleccione el vehículo —</option>' +
    res.data.map(v => `<option value="${v.id}">${e(v.placa)} — ${e(v.marca)} ${e(v.modelo)} ${e(v.anio)}</option>`).join('');
  sel.disabled = false; sel.style.cursor = 'pointer'; sel.style.background = '';
  document.getElementById('cVehiculoHint').textContent = `${res.data.length} vehículo(s) disponibles.`;
}

// ── Buscar Mecánico (crear) ──
let _tMec = null;
function buscarMecanico(q) {
  document.getElementById('cMecanicoId').value = '';
  document.getElementById('cMecanicoCheck').style.display = 'none';
  clearTimeout(_tMec);
  const sugs = document.getElementById('cMecanicoSugs');
  if (q.length < 2) { sugs.style.display = 'none'; return; }
  _tMec = setTimeout(async () => {
    const res = await api('cusers.php', { action: 'search', q, rol: 'mecanico' });
    if (!res.success || !res.data.length) {
      sugs.innerHTML = `<div class="ac-empty">Sin mecánicos con ese nombre</div>`;
      sugs.style.display = 'block'; return;
    }
    sugs.innerHTML = res.data.map(m =>
      `<div class="ac-item" onclick="seleccionarMecanico('create',${m.id},'${e(m.nombre)}')">
        <strong>${e(m.nombre)}</strong>
        <span style="color:#6b7280;font-size:.8rem">${e(m.email)}</span>
       </div>`).join('');
    sugs.style.display = 'block';
  }, 300);
}

// ── Buscar Mecánico (editar) ──
let _tMecEdit = null;
function buscarMecanicoEdit(q) {
  document.getElementById('eMecanicoId').value = '';
  document.getElementById('eMecanicoCheck').style.display = 'none';
  clearTimeout(_tMecEdit);
  const sugs = document.getElementById('eMecanicoSugs');
  if (q.length < 2) { sugs.style.display = 'none'; return; }
  _tMecEdit = setTimeout(async () => {
    const res = await api('cusers.php', { action: 'search', q, rol: 'mecanico' });
    if (!res.success || !res.data.length) {
      sugs.innerHTML = `<div class="ac-empty">Sin mecánicos con ese nombre</div>`;
      sugs.style.display = 'block'; return;
    }
    sugs.innerHTML = res.data.map(m =>
      `<div class="ac-item" onclick="seleccionarMecanico('edit',${m.id},'${e(m.nombre)}')">
        <strong>${e(m.nombre)}</strong>
        <span style="color:#6b7280;font-size:.8rem">${e(m.email)}</span>
       </div>`).join('');
    sugs.style.display = 'block';
  }, 300);
}

function seleccionarMecanico(ctx, id, nombre) {
  const prefix = ctx === 'create' ? 'c' : 'e';
  document.getElementById(prefix + 'MecanicoId').value     = id;
  document.getElementById(prefix + 'MecanicoBuscar').value = nombre;
  document.getElementById(prefix + 'MecanicoCheck').style.display = 'inline';
  document.getElementById(prefix + 'MecanicoSugs').style.display  = 'none';
}

// ── Cerrar dropdowns al clic fuera ──
document.addEventListener('click', ev => {
  ['cClienteSugs','cMecanicoSugs','eMecanicoSugs'].forEach(id => {
    const el = document.getElementById(id);
    if (el && !ev.target.closest(`#${id}`) && !ev.target.closest(`[oninput*="${id.replace('Sugs','Buscar').replace('c','buscarC').replace('e','buscarM')}"]`))
      el.style.display = 'none';
  });
});

// ── Si es cliente, cargar sus vehículos al abrir modal ──
<?php if ($isCliente): ?>
document.querySelector('[onclick="openModal(\'modalCreate\')"]').addEventListener('click', async () => {
  const sel = document.getElementById('cVehiculoSel');
  if (sel.options.length > 1) return; // ya cargado
  const res = await api('cvehiculos.php', { action: 'getOwn', cliente_id: MY_CLIENTE_ID });
  if (!res.success || !res.data.length) {
    sel.innerHTML = '<option value="">No tiene vehículos registrados</option>';
    document.getElementById('cVehiculoHint').textContent = 'Contacte al taller para registrar su vehículo.';
    return;
  }
  sel.innerHTML = '<option value="">— Seleccione su vehículo —</option>' +
    res.data.map(v => `<option value="${v.id}">${e(v.placa)} — ${e(v.marca)} ${e(v.modelo)} ${e(v.anio)}</option>`).join('');
  document.getElementById('cVehiculoHint').textContent = `${res.data.length} vehículo(s) disponibles.`;
});
<?php endif; ?>

function fDateOnly(d) {
  if (!d) return '—';
  const p = d.split(/[T ]/)[0].split('-');
  return p[2]+'/'+p[1]+'/'+p[0];
}

// ══════════════════════════════════════
// BÚSQUEDA EN TABLA
// ══════════════════════════════════════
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

  const prev = document.getElementById('filaNoResultados');
  if (prev) prev.remove();

  if (!q) { info.textContent = ''; return; }

  let reales = 0;
  document.querySelectorAll('#tbl tbody tr[data-busqueda]').forEach(tr => {
    if (tr.style.display !== 'none') reales++;
  });

  if (reales === 0) {
    info.innerHTML = `Sin resultados para "<strong>${q}</strong>"`;
    const tr = document.createElement('tr');
    tr.id = 'filaNoResultados';
    tr.innerHTML = `<td colspan="9" class="table-empty" style="color:#6b7280;padding:28px 0">
      🔍 No se encontraron citas con "<strong>${q}</strong>".
      Puede buscar por cliente, vehículo, servicio, fecha, estado o mecánico.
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

/* loadData() se llama DESPUÉS del footer para que api() ya esté definida */
</script>
<?php require_once 'crud_footer.php'; ?>
<script>
loadData();
</script>