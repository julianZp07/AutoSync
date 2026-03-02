<?php
// views/crud/movimientos_inventario.php
// Requiere: $movimientos, $repuesto (opcional si se filtra por 1 repuesto)
?>
<?php include __DIR__ . '/crud_header.php'; ?>

<div class="container-fluid px-4">

  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h2 class="mb-0"><i class="bi bi-clock-history me-2"></i>Historial de Movimientos</h2>
      <?php if ($repuesto): ?>
      <small class="text-muted">Repuesto: <strong><?= htmlspecialchars($repuesto['nombre']) ?></strong>
        — Stock actual: <strong><?= $repuesto['stock_actual'] ?></strong></small>
      <?php else: ?>
      <small class="text-muted">Todos los movimientos de inventario</small>
      <?php endif; ?>
    </div>
    <a href="?controller=repuestos&action=index" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i>Volver al inventario
    </a>
  </div>

  <!-- Filtro rápido -->
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2">
      <div class="row g-2">
        <div class="col-md-4">
          <input type="text" id="buscarMov" class="form-control form-control-sm"
                 placeholder="Buscar por repuesto, motivo, referencia...">
        </div>
        <div class="col-md-2">
          <select id="filtroTipo" class="form-select form-select-sm">
            <option value="">Todos</option>
            <option value="entrada">📥 Entradas</option>
            <option value="salida">📤 Salidas</option>
          </select>
        </div>
      </div>
    </div>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="tablaMov">
          <thead class="table-dark">
            <tr>
              <th>Fecha</th>
              <th>Repuesto</th>
              <th class="text-center">Tipo</th>
              <th class="text-center">Cantidad</th>
              <th class="text-center">Stock anterior</th>
              <th class="text-center">Stock nuevo</th>
              <th>Referencia</th>
              <th>Motivo</th>
              <th>Usuario</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($movimientos as $m): ?>
            <tr data-tipo="<?= $m['tipo'] ?>">
              <td><small><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></small></td>
              <td>
                <div class="fw-semibold"><?= htmlspecialchars($m['repuesto']) ?></div>
                <small class="text-muted"><?= htmlspecialchars($m['codigo']) ?></small>
              </td>
              <td class="text-center">
                <?php if ($m['tipo'] === 'entrada'): ?>
                <span class="badge bg-success"><i class="bi bi-arrow-down me-1"></i>Entrada</span>
                <?php else: ?>
                <span class="badge bg-danger"><i class="bi bi-arrow-up me-1"></i>Salida</span>
                <?php endif; ?>
              </td>
              <td class="text-center fw-bold <?= $m['tipo'] === 'entrada' ? 'text-success' : 'text-danger' ?>">
                <?= $m['tipo'] === 'entrada' ? '+' : '-' ?><?= $m['cantidad'] ?>
              </td>
              <td class="text-center text-muted"><?= $m['stock_anterior'] ?></td>
              <td class="text-center fw-semibold"><?= $m['stock_nuevo'] ?></td>
              <td><small><?= htmlspecialchars($m['referencia'] ?? '-') ?></small></td>
              <td><small><?= htmlspecialchars($m['motivo'] ?? '-') ?></small></td>
              <td><small><?= htmlspecialchars($m['usuario'] ?? 'Sistema') ?></small></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($movimientos)): ?>
            <tr><td colspan="9" class="text-center text-muted py-4">No hay movimientos registrados</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<script>
const filasMov = document.querySelectorAll('#tablaMov tbody tr');
function filtrarMov() {
  const buscar = document.getElementById('buscarMov').value.toLowerCase();
  const tipo   = document.getElementById('filtroTipo').value;
  filasMov.forEach(tr => {
    const texto = tr.innerText.toLowerCase();
    let ok = true;
    if (buscar && !texto.includes(buscar)) ok = false;
    if (tipo && tr.dataset.tipo !== tipo) ok = false;
    tr.style.display = ok ? '' : 'none';
  });
}
document.getElementById('buscarMov').addEventListener('input', filtrarMov);
document.getElementById('filtroTipo').addEventListener('change', filtrarMov);
</script>

<?php include __DIR__ . '/crud_footer.php'; ?>