<?php
/**
 * AutoSync — Pie de página compartido para vistas CRUD
 * Uso: require_once 'crud_footer.php'; al final de cada vista
 * Cierra los elementos abiertos por crud_header.php:
 *   .page-wrap → </div>
 *   body / html
 */
?>

</div><!-- /.page-wrap -->

<script>
/* ══════════════════════════════════════════
   MODALES — openModal / closeModal / openConfirm
══════════════════════════════════════════ */
function openModal(id) {
  const el = document.getElementById(id);
  if (el) { el.classList.add('open'); document.body.style.overflow = 'hidden'; }
}
function closeModal(id) {
  const el = document.getElementById(id);
  if (el) { el.classList.remove('open'); document.body.style.overflow = ''; }
}

// Cerrar modal al hacer clic fuera
document.addEventListener('click', function(e) {
  if (e.target.classList.contains('modal-overlay')) {
    closeModal(e.target.id);
  }
});

// Cerrar con Escape
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.open').forEach(m => closeModal(m.id));
    closeConfirm();
  }
});

/* ══════════════════════════════════════════
   CONFIRM OVERLAY — usado por confirmarEliminar()
══════════════════════════════════════════ */
let _confirmCallback = null;

function openConfirm(title, msg, onConfirm) {
  document.getElementById('confirmTitle').textContent = title;
  document.getElementById('confirmMsg').textContent   = msg;
  _confirmCallback = onConfirm;
  document.getElementById('confirmOverlay').classList.add('open');
  document.body.style.overflow = 'hidden';
}

function closeConfirm() {
  document.getElementById('confirmOverlay').classList.remove('open');
  document.body.style.overflow = '';
  _confirmCallback = null;
}

document.getElementById('confirmBtn').addEventListener('click', function() {
  if (typeof _confirmCallback === 'function') _confirmCallback();
  closeConfirm();
});

/* ══════════════════════════════════════════
   API — función global para llamadas AJAX
══════════════════════════════════════════ */
async function api(controller, params = {}, method = "GET", body = null) {
  try {
    const qs  = new URLSearchParams(params).toString();
    const url = BASE_URL + "/controllers/" + controller + "?" + qs;
    const opt = { method, credentials: "include" };
    if (body && method === "POST") {
      const fd = new FormData();
      Object.entries(body).forEach(([k, v]) => fd.append(k, v ?? ""));
      opt.body = fd;
    }
    const res = await fetch(url, opt);
    const txt = await res.text();

    // Intentar parsear como JSON
    try {
      return JSON.parse(txt);
    } catch (_) {
      // El servidor devolvió HTML/texto (error PHP) — mostrarlo en consola
      console.error("Respuesta no-JSON del servidor:", txt);
      // Extraer mensaje de error PHP si existe
      const match = txt.match(/<b>(?:Fatal error|Warning|Notice|Parse error)<\/b>:\s*(.*?)\s+in/i);
      const phpMsg = match ? match[1] : "El servidor devolvió una respuesta inesperada";
      return { success: false, message: phpMsg + " (ver consola F12 para detalles)" };
    }
  } catch (err) {
    console.error("API Error:", err);
    return { success: false, message: "Error de conexión: " + err.message };
  }
}

/* ══════════════════════════════════════════
   HELPERS globales
══════════════════════════════════════════ */
window.e = str => String(str ?? "").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;");

window.estadoBadge = function(estado) {
  const cfg = { activo:["badge-green","● Activo"], inactivo:["badge-gray","○ Inactivo"], suspendido:["badge-red","✕ Suspendido"] };
  const [cls, lbl] = cfg[estado] ?? ["badge-gray", estado];
  return '<span class="badge ' + cls + '">' + lbl + '</span>';
};

window.filterTable = function(inputId, tableId) {
  const q    = document.getElementById(inputId).value.toLowerCase();
  const rows = document.querySelectorAll("#" + tableId + " tbody tr");
  rows.forEach(row => {
    row.style.display = row.textContent.toLowerCase().includes(q) ? "" : "none";
  });
};

/* ══════════════════════════════════════════
   TOAST — #toast definido en crud_header.php
══════════════════════════════════════════ */
function toast(msg, type = 'ok') {
  const el = document.getElementById('toast');
  if (!el) return;
  el.textContent = (type === 'ok' ? '✓ ' : '✗ ') + msg;
  el.className   = 'toast show ' + type;
  clearTimeout(el._timer);
  el._timer = setTimeout(() => { el.className = 'toast'; }, 3500);
}
</script>

<!-- Bootstrap 5 JS (necesario para modals, toasts, dropdowns de repuestos y otras vistas) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>