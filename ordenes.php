<?php
$pageTitle    = 'Órdenes de Trabajo';
$pageIcon     = '📋';
$iconBg       = 'rgba(139,92,246,0.12)';
$iconColor    = '#a78bfa';
$allowedRoles = ['admin', 'mecanico', 'cliente'];
require_once 'crud_header.php';
$isAdmin    = ($currentUser['rol'] === 'admin');
$isMecanico = ($currentUser['rol'] === 'mecanico');
$isCliente  = ($currentUser['rol'] === 'cliente');
?>

<!-- MODAL VER DETALLE ORDEN -->
<div class="modal-overlay" id="modalView">
  <div class="modal" style="max-width:720px">
    <div class="modal-header">
      <h2>👁 Detalle de Orden</h2>
      <button class="modal-close" onclick="closeModal('modalView')">✕</button>
    </div>
    <div class="modal-body">
      <div class="form-grid" id="viewBody"></div>

      <!-- ── SECCIÓN REPUESTOS EN ORDEN ─────────────────────────────── -->
      <div style="margin-top:20px;border-top:1px solid var(--border);padding-top:16px">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
          <h3 style="font-size:.95rem;font-weight:600;color:var(--text-primary);margin:0">🔩 Repuestos utilizados</h3>
          <?php if (!$isCliente): ?>
          <button class="btn btn-primary btn-sm" onclick="abrirSelectorRepuesto()">+ Agregar repuesto</button>
          <?php endif; ?>
        </div>
        <div class="table-wrap" style="margin-bottom:0">
          <table id="tablaOrdenRepuestos">
            <thead>
              <tr>
                <th>Código</th>
                <th>Repuesto</th>
                <th style="text-align:center">Cant.</th>
                <th style="text-align:right">P. Unitario</th>
                <th style="text-align:right">Subtotal</th>
                <?php if (!$isCliente): ?><th style="text-align:center">Acciones</th><?php endif; ?>
              </tr>
            </thead>
            <tbody id="bodyOrdenRepuestos">
              <tr id="trSinRepuestos">
                <td colspan="6" class="table-empty">Sin repuestos agregados</td>
              </tr>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="4" style="text-align:right;font-weight:600;padding:10px 12px">Total repuestos:</td>
                <td style="text-align:right;font-weight:700;color:var(--blue-400);padding:10px 12px" id="totalRepuestosOrden">$ 0</td>
                <?php if (!$isCliente): ?><td></td><?php endif; ?>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
      <!-- ── FIN SECCIÓN REPUESTOS ───────────────────────────────────── -->

    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modalView')">Cerrar</button>
      <?php if (!$isCliente && !$isMecanico): ?>
      <button class="btn btn-secondary" id="btnVerRecibo" onclick="verRecibo()">🧾 Ver Recibo</button>
      <?php endif; ?>
      <?php if (!$isCliente): ?><button class="btn btn-primary" id="btnViewEdit">✏ Editar</button><?php endif; ?>
    </div>
  </div>
</div>

<!-- Modal selector de repuesto (estilo nativo) -->
<div class="modal-overlay" id="modalSelectorRepuesto">
  <div class="modal">
    <div class="modal-header">
      <h2>🔩 Agregar repuesto a la orden</h2>
      <button class="modal-close" onclick="closeModal('modalSelectorRepuesto')">✕</button>
    </div>
    <div class="modal-body">
      <div id="selectorRepAlert"></div>
      <div class="form-grid">
        <div class="form-group full">
          <label>Repuesto *</label>
          <select id="selectRepuestoOrden" onchange="onSeleccionarRepuesto()">
            <option value="">— Seleccione un repuesto —</option>
          </select>
          <span id="infoStockRepuesto" style="font-size:.72rem;color:var(--text-muted);margin-top:4px"></span>
        </div>
        <div class="form-group">
          <label>Cantidad *</label>
          <input type="number" id="cantidadRepOrden" min="1" value="1">
        </div>
        <div class="form-group">
          <label>Precio unitario ($)</label>
          <input type="number" id="precioRepOrden" step="0.01" min="0" value="0">
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modalSelectorRepuesto')">Cancelar</button>
      <button class="btn btn-primary" onclick="confirmarAgregarRepuesto()">+ Agregar</button>
    </div>
  </div>
</div>

<div class="stats-row">
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(245,158,11,0.12);color:#f59e0b">⏳</div>
    <div class="stat-info"><div class="num" id="statPend">—</div><div class="lbl">Pendientes</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(139,92,246,0.12);color:#a78bfa">🔧</div>
    <div class="stat-info"><div class="num" id="statProc">—</div><div class="lbl">En proceso</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(34,197,94,0.12);color:#22c55e">✅</div>
    <div class="stat-info"><div class="num" id="statComp">—</div><div class="lbl">Completadas</div></div>
  </div>
  <?php if ($isAdmin): ?>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(61,126,255,0.12);color:#3d7eff">💰</div>
    <div class="stat-info"><div class="num" id="statTotal">—</div><div class="lbl">Total facturado</div></div>
  </div>
  <?php endif; ?>
</div>

<div class="toolbar">
  <div style="display:flex;flex-direction:column;gap:4px">
    <div class="search-wrap" style="position:relative;display:flex;align-items:center">
      <span class="ico">🔍</span>
      <input type="text" id="searchInput"
             placeholder="Buscar por N° orden, cliente, placa, estado, mecánico..."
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
  <?php if (!$isCliente): ?>
  <button class="btn btn-primary" onclick="openModal('modalCreate')">+ Nueva Orden</button>
  <?php endif; ?>
</div>

<?php if ($isCliente): ?>
<div class="alert alert-warning" style="margin-bottom:16px">📋 Mostrando sus órdenes de trabajo con resumen de costos.</div>
<?php elseif ($isMecanico): ?>
<div class="alert alert-warning" style="margin-bottom:16px">🔧 Mostrando solo las órdenes asignadas a usted. Puede actualizar estado y diagnóstico.</div>
<?php endif; ?>

<div class="table-wrap">
  <table id="tbl">
    <thead>
      <tr>
        <th>N° Orden</th><th>Cliente</th><th>Vehículo</th><th>Ingreso</th>
        <th>Trabajos</th><th>Estado</th>
        <?php if (!$isMecanico): ?><th>Total</th><?php endif; ?>
        <?php if ($isAdmin): ?><th>Mecánico</th><?php endif; ?>
        <th>Acciones</th>
      </tr>
    </thead>
    <tbody id="tbody"><tr><td colspan="9" class="table-loading">Cargando...</td></tr></tbody>
  </table>
</div>

<!-- MODAL CREAR (admin/mecánico) -->
<?php if (!$isCliente): ?>
<div class="modal-overlay" id="modalCreate">
  <div class="modal" style="max-width:720px">
    <div class="modal-header">
      <h2>Nueva Orden de Trabajo</h2>
      <button class="modal-close" onclick="closeModal('modalCreate')">✕</button>
    </div>
    <div class="modal-body">
      <div id="createAlert"></div>
      <form id="formCreate" class="form-grid">
        <input type="hidden" name="cliente_id"  id="cClienteId">
        <input type="hidden" name="vehiculo_id" id="cVehiculoId">

        <!-- Buscador de Cliente -->
        <div class="form-group full" style="position:relative">
          <label>Cliente *</label>
          <input type="text" id="cClienteBuscar" autocomplete="off"
                 placeholder="Buscar por nombre o número de documento..."
                 oninput="buscarClienteOrd(this.value)">
          <span id="cClienteCheck" style="position:absolute;right:12px;top:36px;font-size:1.1rem;display:none">✅</span>
          <div id="cClienteSugs" style="
            position:absolute;top:100%;left:0;right:0;z-index:999;
            background:var(--bg-card);border:1px solid var(--border-hover);border-radius:10px;
            box-shadow:0 8px 24px rgba(0,0,0,0.3);max-height:220px;
            overflow-y:auto;display:none;"></div>
          <span style="font-size:.72rem;color:var(--text-muted);margin-top:4px" id="cClienteHint">Escriba al menos 2 caracteres para buscar.</span>
        </div>

        <!-- Selector de Vehículo (se carga al elegir cliente) -->
        <div class="form-group full">
          <label>Vehículo *</label>
          <select id="cVehiculoSel" disabled
                  onchange="document.getElementById('cVehiculoId').value=this.value"
                  style="opacity:0.6;cursor:not-allowed">
            <option value="">— Primero seleccione un cliente —</option>
          </select>
          <span style="font-size:.72rem;color:var(--text-muted);margin-top:4px" id="cVehiculoHint">Los vehículos aparecerán al seleccionar un cliente.</span>
        </div>

        <div class="form-group"><label>ID Cita (opcional)</label><input name="cita_id" type="number" placeholder="ID de cita relacionada"></div>
        <div class="form-group"><label>Fecha Ingreso *</label><input name="fecha_ingreso" type="datetime-local" required></div>
        <div class="form-group"><label>Fecha Estimada Salida</label><input name="fecha_estimada_salida" type="datetime-local"></div>
        <div class="form-group"><label>Kilometraje</label><input name="kilometraje_ingreso" type="number" placeholder="Km al ingreso"></div>
        <div class="form-group full"><label>Trabajos a Realizar *</label><textarea name="trabajos_realizar" required placeholder="Descripción detallada de los trabajos..."></textarea></div>
        <div class="form-group full"><label>Diagnóstico</label><textarea name="diagnostico" placeholder="Diagnóstico inicial..."></textarea></div>
        <?php if ($isAdmin): ?>

        <!-- Buscador de Mecánico -->
        <div class="form-group full" style="position:relative">
          <label>Mecánico Asignado <span style="color:var(--text-muted);font-weight:400">(opcional)</span></label>
          <input type="hidden" name="mecanico_asignado" id="cMecanicoId">
          <input type="text" id="cMecanicoBuscar" autocomplete="off"
                 placeholder="Buscar mecánico por nombre..."
                 oninput="buscarMecanicoOrd(this.value)">
          <span id="cMecanicoCheck" style="position:absolute;right:12px;top:36px;font-size:1.1rem;display:none">✅</span>
          <div id="cMecanicoSugs" style="
            position:absolute;top:100%;left:0;right:0;z-index:999;
            background:var(--bg-card);border:1px solid var(--border-hover);border-radius:10px;
            box-shadow:0 8px 24px rgba(0,0,0,0.3);max-height:200px;
            overflow-y:auto;display:none;"></div>
        </div>

        <div class="form-group">
          <label>Estado</label>
          <select name="estado"><option value="pendiente">Pendiente</option><option value="en_proceso">En Proceso</option></select>
        </div>
        <div class="form-group"><label>Subtotal ($)</label><input name="subtotal" type="number" step="0.01" placeholder="0.00" value="0"></div>
        <div class="form-group"><label>Descuento ($)</label><input name="descuento" type="number" step="0.01" placeholder="0.00" value="0"></div>
        <div class="form-group"><label>Impuestos ($)</label><input name="impuestos" type="number" step="0.01" placeholder="0.00" value="0"></div>
        <div class="form-group"><label>Total ($)</label><input name="total" type="number" step="0.01" placeholder="0.00" value="0"></div>
        <?php endif; ?>
      </form>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modalCreate')">Cancelar</button>
      <button class="btn btn-primary" onclick="crear()">Crear Orden</button>
    </div>
  </div>
</div>

<!-- MODAL EDITAR -->
<div class="modal-overlay" id="modalEdit">
  <div class="modal" style="max-width:720px">
    <div class="modal-header">
      <h2 id="editModalTitle">Editar Orden</h2>
      <button class="modal-close" onclick="closeModal('modalEdit')">✕</button>
    </div>
    <div class="modal-body">
      <div id="editAlert"></div>
      <form id="formEdit" class="form-grid">
        <input type="hidden" name="id" id="eId">
        <div class="form-group full" id="estadoWrap">
          <label>Estado *</label>
          <select name="estado" id="eEstado">
            <option value="pendiente">Pendiente</option>
            <option value="en_proceso">En Proceso</option>
            <option value="esperando_repuestos">Esperando Repuestos</option>
            <option value="completada">Completada</option>
            <option value="entregada">Entregada</option>
            <option value="cancelada">Cancelada</option>
          </select>
        </div>
        <div class="form-group full"><label>Diagnóstico</label><textarea name="diagnostico" id="eDiag"></textarea></div>
        <?php if ($isAdmin): ?>
        <input type="hidden" name="cliente_id" id="eClienteId">
        <input type="hidden" name="vehiculo_id" id="eVehiculoId">
        <div class="form-group full"><label>Trabajos a Realizar *</label><textarea name="trabajos_realizar" id="eTrabajos" required></textarea></div>
        <div class="form-group"><label>Mecánico Asignado</label><input name="mecanico_asignado" id="eMecanico" type="number"></div>
        <div class="form-group"><label>Fecha Salida</label><input name="fecha_salida" id="eFSalida" type="datetime-local"></div>
        <div class="form-group"><label>Subtotal ($)</label><input name="subtotal" id="eSubtotal" type="number" step="0.01"></div>
        <div class="form-group"><label>Descuento ($)</label><input name="descuento" id="eDescuento" type="number" step="0.01"></div>
        <div class="form-group"><label>Impuestos ($)</label><input name="impuestos" id="eImpuestos" type="number" step="0.01"></div>
        <div class="form-group"><label>Total ($)</label><input name="total" id="eTotal" type="number" step="0.01"></div>
        <?php endif; ?>
      </form>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modalEdit')">Cancelar</button>
      <button class="btn btn-primary" onclick="actualizar()">Guardar Cambios</button>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
const IS_ADMIN    = <?= $isAdmin ? 'true' : 'false' ?>;
const IS_CLIENTE  = <?= $isCliente ? 'true' : 'false' ?>;
const IS_MECANICO = <?= $isMecanico ? 'true' : 'false' ?>;

function fCurrency(n) {
  if (n == null) return '—';
  return '$ ' + Number(n).toLocaleString('es-CO', { minimumFractionDigits: 0 });
}

function fDate(d) {
  if (!d) return '—';
  try {
    const dt = new Date(d.replace(' ', 'T'));
    return dt.toLocaleDateString('es-CO', { day:'2-digit', month:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit' });
  } catch(_) { return d; }
}

// Override estadoBadge para estados de órdenes
window.estadoBadge = function(estado) {
  const cfg = {
    pendiente:           ['badge-amber',  '⏳ Pendiente'],
    en_proceso:          ['badge-purple', '🔧 En Proceso'],
    esperando_repuestos: ['badge-blue',   '📦 Esp. Repuestos'],
    completada:          ['badge-green',  '✅ Completada'],
    entregada:           ['badge-green',  '✔ Entregada'],
    cancelada:           ['badge-red',    '✕ Cancelada'],
    activo:              ['badge-green',  '● Activo'],
    inactivo:            ['badge-gray',   '○ Inactivo'],
  };
  const [cls, lbl] = cfg[estado] ?? ['badge-gray', estado];
  return '<span class="badge ' + cls + '">' + lbl + '</span>';
};

function openView(o) {
  const field = (lbl, val) => `
    <div class="form-group">
      <label>${lbl}</label>
      <input type="text" value="${e(String(val || '—'))}" disabled style="opacity:.8">
    </div>`;
  let html =
    field('N° Orden', o.numero_orden) +
    field('Cliente', o.cliente_nombre) +
    field('Vehículo', (o.placa || '') + (o.vehiculo_desc ? ' — ' + o.vehiculo_desc : '')) +
    field('Fecha Ingreso', fDate(o.fecha_ingreso)) +
    field('Fecha Est. Salida', fDate(o.fecha_estimada_salida)) +
    field('Kilometraje Ingreso', o.kilometraje_ingreso ? Number(o.kilometraje_ingreso).toLocaleString() + ' km' : '—') +
    `<div class="form-group full"><label>Trabajos a Realizar</label>
      <textarea disabled style="opacity:.8;resize:none;min-height:60px">${e(o.trabajos_realizar || '')}</textarea></div>` +
    `<div class="form-group full"><label>Diagnóstico</label>
      <textarea disabled style="opacity:.8;resize:none;min-height:60px">${e(o.diagnostico || '')}</textarea></div>` +
    field('Mecánico', o.mecanico_nombre || 'Sin asignar') +
    `<div class="form-group"><label>Estado</label><div style="margin-top:6px">${estadoBadge(o.estado)}</div></div>`;
  if (!IS_MECANICO) {
    html +=
      field('Subtotal', fCurrency(o.subtotal)) +
      field('Descuento', fCurrency(o.descuento)) +
      field('Impuestos', fCurrency(o.impuestos)) +
      `<div class="form-group"><label>Total</label>
        <input type="text" value="${e(fCurrency(o.total))}" disabled style="opacity:.8;font-weight:700;color:var(--blue-400)"></div>`;
  }
  document.getElementById('viewBody').innerHTML = html;
  const btnEdit = document.getElementById('btnViewEdit');
  if (btnEdit) btnEdit.onclick = () => { closeModal('modalView'); openEdit(o); };
  window.ordenActiva = o.id;
  cargarRepuestosDeOrden(o.id);
  openModal('modalView');
}

async function loadData() {
  let res;
  try {
    if (IS_CLIENTE)       res = await api('cordenes.php', { action: 'getOwn', cliente_id: CURRENT_USER_ID });
    else if (IS_MECANICO) res = await api('cordenes.php', { action: 'listMecanico' });
    else                  res = await api('cordenes.php', { action: 'list' });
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
        ✗ ${res.message || 'Error al cargar las órdenes'}
      </td></tr>`;
    toast(res.message || 'Error al cargar', 'err');
    return;
  }

  const data = res.data || [];

  document.getElementById('statPend').textContent = data.filter(o => o.estado === 'pendiente').length;
  document.getElementById('statProc').textContent = data.filter(o => o.estado === 'en_proceso').length;
  document.getElementById('statComp').textContent = data.filter(o => o.estado === 'completada' || o.estado === 'entregada').length;
  if (IS_ADMIN) {
    const total = data.reduce((sum, o) => sum + (parseFloat(o.total) || 0), 0);
    document.getElementById('statTotal').textContent = fCurrency(total);
  }

  const tbody = document.getElementById('tbody');
  if (!data.length) { tbody.innerHTML = '<tr><td colspan="9" class="table-empty">Sin órdenes registradas</td></tr>'; return; }

  tbody.innerHTML = data.map(o => {
    const busqueda = [
      o.numero_orden, o.cliente_nombre, o.cliente_telefono,
      o.placa, o.vehiculo_desc, o.trabajos_realizar,
      o.diagnostico, o.estado, o.mecanico_nombre,
      fDate(o.fecha_ingreso)
    ].join(' ').toLowerCase();

    return `
    <tr data-busqueda="${e(busqueda)}">
      <td class="text-mono">${e(o.numero_orden)}</td>
      <td><strong>${e(o.cliente_nombre)}</strong></td>
      <td><span class="text-mono">${e(o.placa)}</span><br><span class="text-muted" style="font-size:.72rem">${e(o.vehiculo_desc)}</span></td>
      <td class="text-muted">${fDate(o.fecha_ingreso)}</td>
      <td class="truncate">${e(o.trabajos_realizar)}</td>
      <td>${estadoBadge(o.estado)}</td>
      ${!IS_MECANICO ? `<td><strong>${fCurrency(o.total)}</strong></td>` : ''}
      ${IS_ADMIN ? `<td class="text-muted">${e(o.mecanico_nombre)}</td>` : ''}
      <td>
        <div class="actions">
          <button class="btn btn-secondary btn-sm" onclick='openView(${JSON.stringify(o)})'>👁</button>
          ${!IS_MECANICO ? `<a class="btn btn-secondary btn-sm" href="${BASE_URL}/views/crud/recibo.php?id=${o.id}" target="_blank">🧾 Recibo</a>` : ''}
          ${!IS_CLIENTE ? `<button class="btn btn-secondary btn-sm" onclick='openEdit(${JSON.stringify(o)})'>✏ ${IS_MECANICO ? 'Estado' : 'Editar'}</button>` : ''}
          ${IS_ADMIN ? `<button class="btn btn-danger btn-sm" onclick="eliminar(${o.id},'${e(o.numero_orden)}')">🗑</button>` : ''}
        </div>
      </td>
    </tr>`;
  }).join('');

  // Re-aplicar filtro si hay búsqueda activa
  const q = document.getElementById('searchInput').value;
  if (q) { buscarEnTabla(q); actualizarContador(); }
}

async function crear() {
  if (!document.getElementById('cClienteId').value) {
    document.getElementById('createAlert').innerHTML = `<div class="alert alert-error">✗ Debe seleccionar un cliente de la lista</div>`;
    document.getElementById('cClienteBuscar').focus(); return;
  }
  if (!document.getElementById('cVehiculoId').value) {
    document.getElementById('createAlert').innerHTML = `<div class="alert alert-error">✗ Debe seleccionar un vehículo</div>`;
    document.getElementById('cVehiculoSel').focus(); return;
  }
  const fd = new FormData(document.getElementById('formCreate'));
  const res = await api('cordenes.php', { action: 'create' }, 'POST', Object.fromEntries(fd));
  document.getElementById('createAlert').innerHTML = res.success
    ? `<div class="alert alert-success">✓ ${res.message}</div>`
    : `<div class="alert alert-error">✗ ${res.message}</div>`;
  if (res.success) {
    closeModal('modalCreate');
    // Reset buscadores
    document.getElementById('cClienteId').value  = '';
    document.getElementById('cVehiculoId').value = '';
    document.getElementById('cClienteBuscar').value = '';
    document.getElementById('cClienteCheck').style.display = 'none';
    const sel = document.getElementById('cVehiculoSel');
    sel.innerHTML = '<option value="">— Primero seleccione un cliente —</option>';
    sel.disabled = true;
    document.getElementById('formCreate').reset();
    loadData(); toast(res.message);
  }
}

// ── Buscador de Cliente ──
let _tClienteOrd = null;
function buscarClienteOrd(q) {
  document.getElementById('cClienteId').value  = '';
  document.getElementById('cVehiculoId').value = '';
  document.getElementById('cClienteCheck').style.display = 'none';
  const sel = document.getElementById('cVehiculoSel');
  sel.innerHTML = '<option value="">— Primero seleccione un cliente —</option>';
  sel.disabled = true;
  clearTimeout(_tClienteOrd);
  const sugs = document.getElementById('cClienteSugs');
  if (q.length < 2) { sugs.style.display = 'none'; return; }
  document.getElementById('cClienteHint').textContent = 'Buscando...';
  _tClienteOrd = setTimeout(async () => {
    const res = await api('cclientes.php', { action: 'search', q });
    if (!res.success || !res.data.length) {
      sugs.innerHTML = `<div style="padding:12px 16px;color:var(--text-muted);font-size:.83rem">Sin resultados para "${e(q)}"</div>`;
      sugs.style.display = 'block';
      document.getElementById('cClienteHint').textContent = 'No se encontró el cliente.'; return;
    }
    sugs.innerHTML = res.data.map(c => `
      <div onclick="seleccionarClienteOrd(${c.id},'${e(c.nombre)} ${e(c.apellido)}','${e(c.numero_documento)}')"
           style="padding:10px 16px;cursor:pointer;border-bottom:1px solid var(--border);
                  display:flex;justify-content:space-between;align-items:center;font-size:.83rem;
                  transition:background .15s"
           onmouseover="this.style.background='rgba(59,130,246,0.08)'"
           onmouseout="this.style.background=''">
        <strong style="color:var(--text-primary)">${e(c.nombre)} ${e(c.apellido)}</strong>
        <span style="color:var(--text-muted);font-size:.75rem">${e(c.numero_documento)}</span>
      </div>`).join('');
    sugs.style.display = 'block';
    document.getElementById('cClienteHint').textContent = `${res.data.length} cliente(s) encontrado(s).`;
  }, 300);
}

async function seleccionarClienteOrd(id, nombre, documento) {
  document.getElementById('cClienteId').value     = id;
  document.getElementById('cClienteBuscar').value = nombre;
  document.getElementById('cClienteCheck').style.display = 'inline';
  document.getElementById('cClienteSugs').style.display  = 'none';
  document.getElementById('cClienteHint').textContent    = `✓ Seleccionado (Doc: ${documento})`;
  // Cargar vehículos
  const sel = document.getElementById('cVehiculoSel');
  document.getElementById('cVehiculoId').value = '';
  sel.innerHTML = '<option value="">Cargando vehículos...</option>';
  sel.disabled = true;
  document.getElementById('cVehiculoHint').textContent = 'Cargando...';
  const res = await api('cvehiculos.php', { action: 'getOwn', cliente_id: id });
  if (!res.success || !res.data.length) {
    sel.innerHTML = '<option value="">Sin vehículos registrados</option>';
    document.getElementById('cVehiculoHint').textContent = '⚠ El cliente no tiene vehículos.';
    return;
  }
  sel.innerHTML = '<option value="">— Seleccione el vehículo —</option>' +
    res.data.map(v => `<option value="${v.id}">${e(v.placa)} — ${e(v.marca)} ${e(v.modelo)} ${e(v.anio)}</option>`).join('');
  sel.disabled = false;
  document.getElementById('cVehiculoHint').textContent = `${res.data.length} vehículo(s) disponibles.`;
}

// ── Buscador de Mecánico ──
let _tMecOrd = null;
function buscarMecanicoOrd(q) {
  document.getElementById('cMecanicoId').value = '';
  document.getElementById('cMecanicoCheck').style.display = 'none';
  clearTimeout(_tMecOrd);
  const sugs = document.getElementById('cMecanicoSugs');
  if (q.length < 2) { sugs.style.display = 'none'; return; }
  _tMecOrd = setTimeout(async () => {
    const res = await api('cusers.php', { action: 'search', q, rol: 'mecanico' });
    if (!res.success || !res.data.length) {
      sugs.innerHTML = `<div style="padding:12px 16px;color:var(--text-muted);font-size:.83rem">Sin mecánicos encontrados</div>`;
      sugs.style.display = 'block'; return;
    }
    sugs.innerHTML = res.data.map(m => `
      <div onclick="seleccionarMecanicoOrd(${m.id},'${e(m.nombre)}')"
           style="padding:10px 16px;cursor:pointer;border-bottom:1px solid var(--border);
                  display:flex;justify-content:space-between;align-items:center;font-size:.83rem;
                  transition:background .15s"
           onmouseover="this.style.background='rgba(59,130,246,0.08)'"
           onmouseout="this.style.background=''">
        <strong style="color:var(--text-primary)">${e(m.nombre)}</strong>
        <span style="color:var(--text-muted);font-size:.75rem">${e(m.email)}</span>
      </div>`).join('');
    sugs.style.display = 'block';
  }, 300);
}
function seleccionarMecanicoOrd(id, nombre) {
  document.getElementById('cMecanicoId').value     = id;
  document.getElementById('cMecanicoBuscar').value = nombre;
  document.getElementById('cMecanicoCheck').style.display = 'inline';
  document.getElementById('cMecanicoSugs').style.display  = 'none';
}

// Cerrar dropdowns al clic fuera
document.addEventListener('click', ev => {
  ['cClienteSugs','cMecanicoSugs'].forEach(id => {
    const el = document.getElementById(id);
    if (el && !ev.target.closest('#'+id) && !ev.target.closest('#'+id.replace('Sugs','Buscar')))
      el.style.display = 'none';
  });
});

function openEdit(o) {
  document.getElementById('eId').value    = o.id;
  document.getElementById('eEstado').value= o.estado;
  document.getElementById('eDiag').value  = o.diagnostico || '';
  if (IS_ADMIN) {
    document.getElementById('eClienteId').value  = o.cliente_id;
    document.getElementById('eVehiculoId').value = o.vehiculo_id;
    document.getElementById('eTrabajos').value   = o.trabajos_realizar;
    document.getElementById('eMecanico').value   = o.mecanico_asignado || '';
    document.getElementById('eFSalida').value    = o.fecha_salida ? o.fecha_salida.replace(' ','T') : '';
    document.getElementById('eSubtotal').value   = o.subtotal || 0;
    document.getElementById('eDescuento').value  = o.descuento || 0;
    document.getElementById('eImpuestos').value  = o.impuestos || 0;
    document.getElementById('eTotal').value      = o.total || 0;
  }
  document.getElementById('editAlert').innerHTML = '';
  document.getElementById('editModalTitle').textContent = IS_MECANICO ? 'Actualizar Estado / Diagnóstico' : 'Editar Orden #' + o.numero_orden;
  openModal('modalEdit');
}

async function actualizar() {
  const fd = new FormData(document.getElementById('formEdit'));
  const body = Object.fromEntries(fd);
  const res = await api('cordenes.php', { action: 'update', id: body.id }, 'POST', body);
  document.getElementById('editAlert').innerHTML = res.success
    ? `<div class="alert alert-success">✓ ${res.message}</div>`
    : `<div class="alert alert-error">✗ ${res.message}</div>`;
  if (res.success) { closeModal('modalEdit'); loadData(); toast(res.message); }
}

async function eliminar(id, num) {
  openConfirm('Eliminar Orden', `¿Eliminar la orden "${num}"?`, async () => {
    const res = await api('cordenes.php', { action: 'delete', id }, 'POST', { id });
    if (res.success) { loadData(); toast(res.message); }
    else toast(res.message, 'err');
  });
}

loadData();

function verRecibo() {
  if (!window.ordenActiva) return;
  window.open(BASE_URL + '/views/crud/recibo.php?id=' + window.ordenActiva, '_blank');
}

// ── JAVASCRIPT PARA MANEJAR REPUESTOS EN ORDEN ──────────────────
let repuestosDisponibles = [];

async function cargarRepuestosSelect() {
  if (repuestosDisponibles.length) return;
  const r = await fetch(BASE_URL + '/controllers/crepuestos.php?action=repuestos_activos', { credentials: 'include' });
  const d = await r.json();
  repuestosDisponibles = d.data || [];

  const sel = document.getElementById('selectRepuestoOrden');
  const grupos = {};
  repuestosDisponibles.forEach(rep => {
    if (!grupos[rep.categoria]) grupos[rep.categoria] = [];
    grupos[rep.categoria].push(rep);
  });

  Object.keys(grupos).sort().forEach(cat => {
    const optGroup = document.createElement('optgroup');
    optGroup.label = cat;
    grupos[cat].forEach(rep => {
      const opt = document.createElement('option');
      opt.value = rep.id_repuesto;
      opt.textContent = `[${rep.codigo}] ${rep.nombre} — Stock: ${rep.stock_actual}`;
      opt.dataset.precio = rep.precio_venta;
      opt.dataset.stock  = rep.stock_actual;
      opt.dataset.unidad = rep.unidad_medida;
      if (rep.stock_actual === 0) opt.disabled = true;
      optGroup.appendChild(opt);
    });
    sel.appendChild(optGroup);
  });
}

function abrirSelectorRepuesto() {
  if (!window.ordenActiva) { toast('No hay una orden activa seleccionada', 'err'); return; }
  cargarRepuestosSelect();
  document.getElementById('selectRepuestoOrden').value = '';
  document.getElementById('infoStockRepuesto').textContent = '';
  document.getElementById('cantidadRepOrden').value = 1;
  document.getElementById('precioRepOrden').value = 0;
  document.getElementById('selectorRepAlert').innerHTML = '';
  openModal('modalSelectorRepuesto');
}

function onSeleccionarRepuesto() {
  const sel = document.getElementById('selectRepuestoOrden');
  const opt = sel.options[sel.selectedIndex];
  if (!opt || !opt.value) return;
  const stock = parseInt(opt.dataset.stock);
  const precio = parseFloat(opt.dataset.precio);
  const unidad = opt.dataset.unidad;
  document.getElementById('precioRepOrden').value = precio.toFixed(2);
  document.getElementById('cantidadRepOrden').max = stock;
  document.getElementById('infoStockRepuesto').innerHTML =
    `Stock disponible: <strong>${stock} ${unidad}</strong>` +
    (stock <= 5 ? ' <span style="color:#f59e0b;font-weight:700">⚠ Stock bajo</span>' : '');
}

async function confirmarAgregarRepuesto() {
  const idRep  = document.getElementById('selectRepuestoOrden').value;
  const cant   = parseInt(document.getElementById('cantidadRepOrden').value);
  const precio = parseFloat(document.getElementById('precioRepOrden').value);
  if (!idRep)     { alert('Seleccione un repuesto'); return; }
  if (cant < 1)   { alert('La cantidad debe ser al menos 1'); return; }
  if (precio < 0) { alert('El precio no puede ser negativo'); return; }
  const fd = new FormData();
  fd.append('id_orden',        window.ordenActiva);
  fd.append('id_repuesto',     idRep);
  fd.append('cantidad',        cant);
  fd.append('precio_unitario', precio);
  const r = await fetch(BASE_URL + '/controllers/crepuestos.php?action=agregar_repuesto_orden', { method: 'POST', body: fd, credentials: 'include' });
  const d = await r.json();
  if (d.ok) {
    closeModal('modalSelectorRepuesto');
    cargarRepuestosDeOrden(window.ordenActiva);
    toast(d.msg);
  } else {
    document.getElementById('selectorRepAlert').innerHTML = `<div class="alert alert-error">✗ ${d.msg}</div>`;
  }
}

async function cargarRepuestosDeOrden(idOrden) {
  const r = await fetch(BASE_URL + `/controllers/crepuestos.php?action=get_repuestos_orden&id_orden=${idOrden}`, { credentials: 'include' });
  const d = await r.json();
  const tbody = document.getElementById('bodyOrdenRepuestos');
  tbody.innerHTML = '';
  if (!d.items || d.items.length === 0) {
    tbody.innerHTML = `<tr id="trSinRepuestos">
      <td colspan="6" class="table-empty">Sin repuestos agregados</td></tr>`;
  } else {
    d.items.forEach(item => {
      tbody.innerHTML += `
        <tr>
          <td class="text-mono">${item.codigo}</td>
          <td><strong>${item.repuesto}</strong><br><span class="text-muted" style="font-size:.72rem">${item.unidad_medida}</span></td>
          <td style="text-align:center">${item.cantidad}</td>
          <td style="text-align:right">${fCurrency(item.precio_unitario)}</td>
          <td style="text-align:right"><strong>${fCurrency(item.subtotal)}</strong></td>
          <td style="text-align:center">
            <button class="btn btn-danger btn-sm"
                    onclick="quitarRepuestoOrden(${item.id_orden_repuesto})">🗑</button>
          </td>
        </tr>`;
    });
  }
  document.getElementById('totalRepuestosOrden').textContent = `$${parseFloat(d.total).toFixed(2)}`;
}

async function quitarRepuestoOrden(idOrdenRepuesto) {
  if (!confirm('¿Quitar este repuesto de la orden? El stock será repuesto automáticamente.')) return;
  const fd = new FormData();
  fd.append('id_orden_repuesto', idOrdenRepuesto);
  const r = await fetch(BASE_URL + '/controllers/crepuestos.php?action=eliminar_repuesto_orden', { method: 'POST', body: fd, credentials: 'include' });
  const d = await r.json();
  mostrarToastOrden(d.msg, d.ok ? 'success' : 'danger');
  if (d.ok) cargarRepuestosDeOrden(window.ordenActiva);
}

function mostrarToastOrden(msg, tipo) {
  if (typeof toast === 'function') { toast(msg, tipo === 'danger' ? 'err' : undefined); return; }
  alert(msg);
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
      🔍 No se encontraron órdenes con "<strong>${q}</strong>".
      Puede buscar por N° orden, cliente, placa, estado o mecánico.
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