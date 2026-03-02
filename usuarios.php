<?php
/**
 * AutoSync — Gestión de Usuarios
 * Vista CRUD: solo acceso ADMIN
 * Ruta: views/crud/usuarios.php
 */
$pageTitle    = 'Gestión de Usuarios';
$pageIcon     = '👥';
$iconBg       = 'rgba(61,126,255,0.12)';
$iconColor    = '#3d7eff';
$allowedRoles = ['admin'];
require_once 'crud_header.php';
?>

<?php /* ── FIX 1: var en vez de const — no lanza error si ya existe ── */ ?>
<script>
  if (typeof BASE_URL        === 'undefined') var BASE_URL        = '<?= $baseUrl ?>';
  if (typeof CURRENT_USER_ID === 'undefined') var CURRENT_USER_ID = <?= (int)$currentUser['id'] ?>;
</script>

<!-- BOTÓN DASHBOARD ESQUINA SUPERIOR IZQUIERDA -->
<a href="<?= $baseUrl ?>/admin/dashboard" style="
  position:fixed;
  top:16px;
  left:16px;
  z-index:9999;
  background:#fff;
  border:1.5px solid #e2e8f0;
  border-radius:8px;
  padding:7px 14px;
  font-size:.82rem;
  font-weight:600;
  color:#3d7eff;
  text-decoration:none;
  display:flex;
  align-items:center;
  gap:6px;
  box-shadow:0 2px 8px rgba(0,0,0,.08);
  transition:box-shadow .2s;
" onmouseover="this.style.boxShadow='0 4px 16px rgba(61,126,255,.18)'" onmouseout="this.style.boxShadow='0 2px 8px rgba(0,0,0,.08)'">
  🏠 Dashboard
</a>

<!-- STATS -->
<div class="stats-row">
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(61,126,255,0.12);color:#3d7eff">👥</div>
    <div class="stat-info"><div class="num" id="statTotal">—</div><div class="lbl">Total usuarios</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(34,197,94,0.12);color:#22c55e">✓</div>
    <div class="stat-info"><div class="num" id="statActivos">—</div><div class="lbl">Activos</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(245,158,11,0.12);color:#f59e0b">🔧</div>
    <div class="stat-info"><div class="num" id="statMec">—</div><div class="lbl">Mecánicos</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(239,68,68,0.12);color:#ef4444">🚗</div>
    <div class="stat-info"><div class="num" id="statCli">—</div><div class="lbl">Clientes</div></div>
  </div>
</div>

<!-- TOOLBAR -->
<div class="toolbar">
  <div class="search-wrap">
    <span class="ico">🔍</span>
    <input type="text" id="searchInput" placeholder="Buscar usuario...">
  </div>
  <div style="display:flex;gap:8px;align-items:center;">
    <select class="filter-select" id="filterRol">
      <option value="">Todos los roles</option>
      <option value="admin">👑 Admin</option>
      <option value="mecanico">🔧 Mecánico</option>
      <option value="cliente">🚗 Cliente</option>
    </select>
    <select class="filter-select" id="filterEstado">
      <option value="">Todos los estados</option>
      <option value="activo">Activo</option>
      <option value="inactivo">Inactivo</option>
      <option value="suspendido">Suspendido</option>
    </select>
    <button class="btn btn-primary" onclick="openModal('modalCreate')">+ Nuevo Usuario</button>
  </div>
</div>

<!-- TABLA -->
<div class="table-wrap">
  <table id="usersTable">
    <thead>
      <tr>
        <th>ID</th><th>Nombre</th><th>Email</th><th>Rol</th>
        <th>Estado</th><th>Teléfono</th><th>Creado</th><th>Acciones</th>
      </tr>
    </thead>
    <tbody id="usersBody">
      <tr><td colspan="8" class="table-loading">Cargando...</td></tr>
    </tbody>
  </table>
  <div class="pagination" id="pagination" style="display:none">
    <span id="paginationInfo"></span>
    <div class="page-btns" id="paginationBtns"></div>
  </div>
</div>

<!-- MODAL CREAR -->
<div class="modal-overlay" id="modalCreate">
  <div class="modal">
    <div class="modal-header">
      <h2>➕ Crear Usuario</h2>
      <button class="modal-close" onclick="closeModal('modalCreate')">✕</button>
    </div>
    <div class="modal-body">
      <div id="createAlert"></div>
      <form id="formCreate" class="form-grid" onsubmit="return false">
        <div class="form-group">
          <label>Nombre completo *</label>
          <input id="cNombre" required placeholder="Ej. Juan Pérez">
        </div>
        <div class="form-group">
          <label>Correo electrónico *</label>
          <input id="cEmail" type="email" required placeholder="correo@ejemplo.com">
        </div>
        <div class="form-group">
          <label>Contraseña *</label>
          <input id="cPassword" type="password" required placeholder="Mínimo 8 caracteres">
        </div>
        <div class="form-group">
          <label>Teléfono</label>
          <input id="cTelefono" placeholder="Opcional">
        </div>
        <div class="form-group">
          <label>Rol *</label>
          <select id="cRol" required>
            <option value="cliente">🚗 Cliente</option>
            <option value="mecanico">🔧 Mecánico</option>
            <option value="admin">👑 Administrador</option>
          </select>
        </div>
        <div class="form-group">
          <label>Estado</label>
          <select id="cEstado">
            <option value="activo">✅ Activo</option>
            <option value="inactivo">⏸ Inactivo</option>
            <option value="suspendido">🚫 Suspendido</option>
          </select>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modalCreate')">Cancelar</button>
      <button class="btn btn-primary" id="btnCreate" onclick="crearUsuario()">Crear Usuario</button>
    </div>
  </div>
</div>

<!-- MODAL EDITAR -->
<div class="modal-overlay" id="modalEdit">
  <div class="modal">
    <div class="modal-header">
      <h2>✏️ Editar Usuario</h2>
      <button class="modal-close" onclick="closeModal('modalEdit')">✕</button>
    </div>
    <div class="modal-body">
      <div id="editAlert"></div>
      <form id="formEdit" class="form-grid" onsubmit="return false">
        <input type="hidden" id="editId">
        <div class="form-group">
          <label>Nombre completo *</label>
          <input id="editNombre" required>
        </div>
        <div class="form-group">
          <label>Correo electrónico *</label>
          <input id="editEmail" type="email" required>
        </div>
        <div class="form-group">
          <label>Teléfono</label>
          <input id="editTelefono" placeholder="Opcional">
        </div>
        <div class="form-group">
          <label>Rol *</label>
          <select id="editRol">
            <option value="cliente">🚗 Cliente</option>
            <option value="mecanico">🔧 Mecánico</option>
            <option value="admin">👑 Administrador</option>
          </select>
        </div>
        <div class="form-group">
          <label>Estado</label>
          <select id="editEstado">
            <option value="activo">✅ Activo</option>
            <option value="inactivo">⏸ Inactivo</option>
            <option value="suspendido">🚫 Suspendido</option>
          </select>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modalEdit')">Cancelar</button>
      <button class="btn btn-primary" id="btnEdit" onclick="actualizarUsuario()">Guardar Cambios</button>
    </div>
  </div>
</div>

<!-- MODAL VER DETALLE -->
<div class="modal-overlay" id="modalView">
  <div class="modal">
    <div class="modal-header">
      <h2>👁️ Detalle de Usuario</h2>
      <button class="modal-close" onclick="closeModal('modalView')">✕</button>
    </div>
    <div class="modal-body" id="viewBody" style="padding:0"></div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modalView')">Cerrar</button>
      <button class="btn btn-primary" id="btnViewEdit">✏ Editar</button>
    </div>
  </div>
</div>

<script>
/* ══════════════════════════════════════════════
   FIX 1 — helpers declarados con window.X
   Nunca lanza "already declared" porque no usa const/let
══════════════════════════════════════════════ */
window.esc   = str => String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
window.fDate = dt  => dt ? new Date(dt).toLocaleDateString('es-MX',{day:'2-digit',month:'short',year:'numeric'}) : '—';

window.rolBadge = function(rol) {
  const cfg = { admin:['badge-purple','👑 Admin'], mecanico:['badge-amber','🔧 Mecánico'], cliente:['badge-blue','🚗 Cliente'] };
  const [cls, lbl] = cfg[rol] ?? ['badge-blue', rol];
  return `<span class="badge ${cls}">${lbl}</span>`;
};
window.estadoBadge = function(estado) {
  const cfg = { activo:['badge-green','● Activo'], inactivo:['badge-gray','○ Inactivo'], suspendido:['badge-red','✕ Suspendido'] };
  const [cls, lbl] = cfg[estado] ?? ['badge-gray', estado];
  return `<span class="badge ${cls}">${lbl}</span>`;
};

/* ── Modal fallback (crud_footer los define; esto cubre si se carga antes) ── */
if (typeof openModal === 'undefined') {
  window.openModal  = id => { document.getElementById(id).classList.add('open'); document.body.style.overflow='hidden'; };
  window.closeModal = id => { document.getElementById(id).classList.remove('open'); document.body.style.overflow=''; };
  document.querySelectorAll('.modal-overlay').forEach(m => {
    m.addEventListener('click', ev => { if (ev.target===m) closeModal(m.id); });
  });
  document.addEventListener('keydown', ev => {
    if (ev.key==='Escape') document.querySelectorAll('.modal-overlay.open').forEach(m=>closeModal(m.id));
  });
}

/* ── Toast: usa #toast del header o crea uno flotante ── */
window.toast = function(msg, type='ok') {
  const el = document.getElementById('toast');
  if (el) {
    el.textContent = (type==='ok'?'✓ ':'✗ ') + msg;
    el.className   = 'toast show ' + type;
    clearTimeout(el._t);
    el._t = setTimeout(()=>{ el.className='toast'; }, 3500);
    return;
  }
  // Fallback dinámico
  let tc = document.getElementById('_tc');
  if (!tc) {
    tc = document.createElement('div');
    tc.id = '_tc';
    tc.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9999;display:flex;flex-direction:column;gap:8px';
    document.body.appendChild(tc);
  }
  const t = document.createElement('div');
  t.style.cssText = `padding:12px 18px;border-radius:10px;font-size:.83rem;font-weight:600;box-shadow:0 4px 20px rgba(0,0,0,.12);
    background:${type==='ok'?'#f0fdf4':'#fef2f2'};color:${type==='ok'?'#16a34a':'#dc2626'};
    border:1px solid ${type==='ok'?'#bbf7d0':'#fecaca'}`;
  t.textContent = (type==='ok'?'✓ ':'✗ ') + msg;
  tc.appendChild(t);
  setTimeout(()=>t.remove(), 3500);
};

/* ══════════════════════════════════════════════
   FIX 2 — API con FormData (PHP lee $_POST correctamente)
   JSON body NO funciona con $_POST nativo en PHP
══════════════════════════════════════════════ */
async function apiUsers(action, method='GET', body=null, extraParams={}) {
  try {
    const qs  = new URLSearchParams({ action, ...extraParams }).toString();
    const url = `${BASE_URL}/controllers/cusers.php?${qs}`;
    const opt = { method };
    if (body && method==='POST') {
      const fd = new FormData();
      Object.entries(body).forEach(([k,v]) => fd.append(k, v ?? ''));
      opt.body = fd;
      // NO poner Content-Type: el browser lo pone con el boundary correcto
    }
    const res = await fetch(url, { ...opt, credentials: 'include' });
    if (!res.ok) {
      const txt = await res.text();
      console.error('HTTP', res.status, txt);
      return { success:false, message:`Error ${res.status}: ${res.statusText}` };
    }
    return await res.json();
  } catch(err) {
    console.error('API Error:', err);
    return { success:false, message:'Error de conexión: '+err.message };
  }
}

/* ══════════════════════════════════════════════
   FIX 3 — Mapa de usuarios (evita JSON en onclick y XSS)
══════════════════════════════════════════════ */
const usuariosMap = {};

/* ── Estado ── */
let allData = [], currentPage = 1;
const PER_PAGE = 8;

/* ── Filtros ── */
function applyFilters() {
  const q   = document.getElementById('searchInput').value.toLowerCase();
  const rol = document.getElementById('filterRol').value;
  const est = document.getElementById('filterEstado').value;
  return allData.filter(u => {
    const mQ = !q   || u.nombre.toLowerCase().includes(q) || u.email.toLowerCase().includes(q) || String(u.id).includes(q);
    const mR = !rol || u.rol    === rol;
    const mE = !est || u.estado === est;
    return mQ && mR && mE;
  });
}
['searchInput','filterRol','filterEstado'].forEach(id => {
  document.getElementById(id).addEventListener('input', ()=>{ currentPage=1; renderTable(applyFilters()); });
});

/* ── Stats ── */
function updateStats(data) {
  document.getElementById('statTotal').textContent   = data.length;
  document.getElementById('statActivos').textContent = data.filter(u=>u.estado==='activo').length;
  document.getElementById('statMec').textContent     = data.filter(u=>u.rol==='mecanico').length;
  document.getElementById('statCli').textContent     = data.filter(u=>u.rol==='cliente').length;
}

/* ── Render tabla ── */
function renderTable(data) {
  const tbody = document.getElementById('usersBody');
  if (!data.length) {
    tbody.innerHTML = '<tr><td colspan="8" class="table-empty">Sin usuarios encontrados</td></tr>';
    document.getElementById('pagination').style.display = 'none';
    return;
  }
  const total = data.length;
  const pages = Math.ceil(total/PER_PAGE);
  if (currentPage>pages) currentPage=pages;
  const start = (currentPage-1)*PER_PAGE;
  const slice = data.slice(start, start+PER_PAGE);

  // Guardar en mapa — acceso seguro, sin JSON en onclick
  slice.forEach(u => { usuariosMap[u.id]=u; });

  tbody.innerHTML = slice.map(u => `
    <tr>
      <td class="text-mono">#${u.id}</td>
      <td><strong>${esc(u.nombre)}</strong></td>
      <td class="text-muted">${esc(u.email)}</td>
      <td>${rolBadge(u.rol)}</td>
      <td>${estadoBadge(u.estado)}</td>
      <td class="text-muted">${esc(u.telefono)||'—'}</td>
      <td class="text-muted" style="font-size:.78rem">${fDate(u.created_at)}</td>
      <td>
        <div class="actions">
          <button class="btn btn-secondary btn-sm" onclick="openView(${u.id})" title="Ver">👁</button>
          <button class="btn btn-secondary btn-sm" onclick="openEdit(${u.id})" title="Editar">✏</button>
          ${u.id != CURRENT_USER_ID
            ? `<button class="btn btn-danger btn-sm" onclick="confirmarEliminar(${u.id})" title="Eliminar">🗑</button>`
            : `<span class="text-muted" style="font-size:.7rem;padding:0 6px">(tú)</span>`}
        </div>
      </td>
    </tr>`).join('');

  // Paginación
  const pag = document.getElementById('pagination');
  const info = document.getElementById('paginationInfo');
  const btns = document.getElementById('paginationBtns');
  if (pages>1) {
    pag.style.display = 'flex';
    info.textContent  = `Mostrando ${start+1}–${Math.min(start+PER_PAGE,total)} de ${total} usuarios`;
    btns.innerHTML    = '';
    const addBtn = (lbl, pg, active=false) => {
      const b = document.createElement('button');
      b.className = 'page-btn'+(active?' active':'');
      b.textContent = lbl;
      b.onclick = ()=>{ currentPage=pg; renderTable(applyFilters()); };
      btns.appendChild(b);
    };
    if (currentPage>1) addBtn('‹', currentPage-1);
    for (let i=1;i<=pages;i++) addBtn(i,i,i===currentPage);
    if (currentPage<pages) addBtn('›', currentPage+1);
  } else {
    pag.style.display = 'none';
  }
}

/* ── Load ── */
async function loadUsuarios() {
  document.getElementById('usersBody').innerHTML =
    '<tr><td colspan="8" class="table-loading">Cargando...</td></tr>';
  const res = await apiUsers('list');
  if (!res.success) { toast(res.message,'err'); return; }
  allData = res.data;
  allData.forEach(u=>{ usuariosMap[u.id]=u; });
  updateStats(allData);
  renderTable(applyFilters());
}

/* ── Create ── */
async function crearUsuario() {
  const btn = document.getElementById('btnCreate');
  btn.disabled=true; btn.innerHTML='<span class="spinner-sm"></span> Creando...';
  const body = {
    nombre:   document.getElementById('cNombre').value.trim(),
    email:    document.getElementById('cEmail').value.trim(),
    password: document.getElementById('cPassword').value,
    telefono: document.getElementById('cTelefono').value.trim(),
    rol:      document.getElementById('cRol').value,
    estado:   document.getElementById('cEstado').value,
  };
  const res = await apiUsers('create','POST',body);
  const al  = document.getElementById('createAlert');
  al.innerHTML = res.success
    ? `<div class="alert alert-success">✓ ${res.message}</div>`
    : `<div class="alert alert-error">✗ ${res.message}</div>`;
  if (res.success) {
    setTimeout(()=>{ closeModal('modalCreate'); document.getElementById('formCreate').reset(); al.innerHTML=''; },700);
    await loadUsuarios(); toast(res.message);
  }
  btn.disabled=false; btn.textContent='Crear Usuario';
}

/* ── Edit — recibe ID, busca en mapa ── */
function openEdit(id) {
  const u = usuariosMap[id];
  if (!u) return;
  document.getElementById('editId').value       = u.id;
  document.getElementById('editNombre').value   = u.nombre;
  document.getElementById('editEmail').value    = u.email;
  document.getElementById('editTelefono').value = u.telefono||'';
  document.getElementById('editRol').value      = u.rol;
  document.getElementById('editEstado').value   = u.estado;
  document.getElementById('editAlert').innerHTML= '';
  closeModal('modalView');
  openModal('modalEdit');
}

async function actualizarUsuario() {
  const btn = document.getElementById('btnEdit');
  btn.disabled=true; btn.innerHTML='<span class="spinner-sm"></span> Guardando...';
  const id  = document.getElementById('editId').value;
  const body = {
    id,
    nombre:   document.getElementById('editNombre').value.trim(),
    email:    document.getElementById('editEmail').value.trim(),
    telefono: document.getElementById('editTelefono').value.trim(),
    rol:      document.getElementById('editRol').value,
    estado:   document.getElementById('editEstado').value,
  };
  const res = await apiUsers('update','POST',body,{id});
  const al  = document.getElementById('editAlert');
  al.innerHTML = res.success
    ? `<div class="alert alert-success">✓ ${res.message}</div>`
    : `<div class="alert alert-error">✗ ${res.message}</div>`;
  if (res.success) { setTimeout(()=>closeModal('modalEdit'),700); await loadUsuarios(); toast(res.message); }
  btn.disabled=false; btn.textContent='Guardar Cambios';
}

/* ── View ── */
function openView(id) {
  const u = usuariosMap[id];
  if (!u) return;
  const iconRol = {admin:'👑',mecanico:'🔧',cliente:'🚗'};
  document.getElementById('viewBody').innerHTML = `
    <div style="padding:20px 24px;display:grid;gap:16px">
      <div style="display:flex;align-items:center;gap:14px;padding-bottom:16px;border-bottom:1px solid #f1f5f9">
        <div style="width:52px;height:52px;border-radius:50%;background:#dbeafe;border:2px solid #2563eb;
                    display:grid;place-items:center;font-size:1.5rem;flex-shrink:0">${iconRol[u.rol]??'👤'}</div>
        <div>
          <div style="font-size:1.05rem;font-weight:700;color:#111827">${esc(u.nombre)}</div>
          <div style="font-size:.8rem;color:#6b7280;margin-top:2px">${esc(u.email)}</div>
          <div style="margin-top:6px;display:flex;gap:6px">${rolBadge(u.rol)} ${estadoBadge(u.estado)}</div>
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;font-size:.85rem">
        <div><div style="font-size:.7rem;color:#9ca3af;font-weight:600;text-transform:uppercase;margin-bottom:3px">ID</div>
          <div style="font-family:monospace;color:#6b7280">#${u.id}</div></div>
        <div><div style="font-size:.7rem;color:#9ca3af;font-weight:600;text-transform:uppercase;margin-bottom:3px">Teléfono</div>
          <div style="color:#6b7280">${esc(u.telefono)||'—'}</div></div>
        <div><div style="font-size:.7rem;color:#9ca3af;font-weight:600;text-transform:uppercase;margin-bottom:3px">Creado</div>
          <div style="color:#6b7280">${fDate(u.created_at)}</div></div>
        <div><div style="font-size:.7rem;color:#9ca3af;font-weight:600;text-transform:uppercase;margin-bottom:3px">Último acceso</div>
          <div style="color:#6b7280">${fDate(u.ultimo_acceso)||'—'}</div></div>
      </div>
    </div>`;
  document.getElementById('btnViewEdit').onclick = ()=>openEdit(u.id);
  openModal('modalView');
}

/* ── Delete — solo pasa ID al confirm, nombre se busca en mapa ── */
function confirmarEliminar(id) {
  const u = usuariosMap[id];
  const nombre = u ? u.nombre : 'este usuario';
  if (typeof openConfirm === 'function') {
    openConfirm('Eliminar Usuario',
      `¿Eliminar a "${nombre}"? Se eliminarán sus citas y vehículos.`,
      ()=>ejecutarEliminar(id));
  } else {
    if (confirm(`¿Eliminar a "${nombre}"? Esta acción no se puede deshacer.`)) ejecutarEliminar(id);
  }
}

async function ejecutarEliminar(id) {
  const res = await apiUsers('delete','POST',{id},{id});
  if (res.success) { await loadUsuarios(); toast(res.message); }
  else toast(res.message,'err');
}

/* ── Init ── */
loadUsuarios();
</script>

<?php require_once 'crud_footer.php'; ?>