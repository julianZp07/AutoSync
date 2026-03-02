<?php // views/crud/modals_repuestos.php ?>

<!-- ══════════════════════════════════════════════════════
     MODAL: CREAR / EDITAR REPUESTO
══════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalRepuesto" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="modalRepuestoLabel">Nuevo Repuesto</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="formRepuesto">
        <input type="hidden" id="repuestoId" name="id_repuesto">
        <div class="modal-body">
          <div class="row g-3">

            <!-- Código -->
            <div class="col-md-4">
              <label class="form-label fw-semibold">Código <span class="text-danger">*</span></label>
              <input type="text" id="rCodigo" name="codigo" class="form-control"
                     placeholder="EJ: FIL-ACE-001" required maxlength="50">
            </div>
            <!-- Categoría -->
            <div class="col-md-4">
              <label class="form-label fw-semibold">Categoría <span class="text-danger">*</span></label>
              <select id="rCategoria" name="id_categoria" class="form-select" required>
                <option value="">Seleccione...</option>
                <?php foreach ($categorias as $cat): ?>
                <option value="<?= $cat['id_categoria'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <!-- Estado (solo en edición) -->
            <div class="col-md-4" id="campoEstadoRepuesto">
              <label class="form-label fw-semibold">Estado</label>
              <select id="rEstado" name="estado" class="form-select">
                <option value="1">Activo</option>
                <option value="0">Inactivo</option>
              </select>
            </div>

            <!-- Nombre -->
            <div class="col-md-8">
              <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
              <input type="text" id="rNombre" name="nombre" class="form-control"
                     placeholder="Ej: Filtro de aceite Toyota" required maxlength="150">
            </div>
            <!-- Marca -->
            <div class="col-md-4">
              <label class="form-label fw-semibold">Marca</label>
              <input type="text" id="rMarca" name="marca" class="form-control"
                     placeholder="Ej: Mobil, WIX..." maxlength="100">
            </div>

            <!-- Descripción -->
            <div class="col-12">
              <label class="form-label fw-semibold">Descripción</label>
              <textarea id="rDescripcion" name="descripcion" class="form-control" rows="2"
                        placeholder="Características, compatibilidades, notas..."></textarea>
            </div>

            <!-- Unidad de medida -->
            <div class="col-md-3">
              <label class="form-label fw-semibold">Unidad de medida</label>
              <select id="rUnidad" name="unidad_medida" class="form-select">
                <option value="unidad">Unidad</option>
                <option value="litro">Litro</option>
                <option value="kg">Kilogramo</option>
                <option value="metro">Metro</option>
                <option value="par">Par</option>
                <option value="set">Set</option>
              </select>
            </div>

            <?php if ($esAdmin): ?>
            <!-- Precio costo -->
            <div class="col-md-3">
              <label class="form-label fw-semibold">Precio costo ($)</label>
              <input type="number" id="rPrecioCosto" name="precio_costo" class="form-control"
                     step="0.01" min="0" value="0" required>
            </div>
            <!-- Precio venta -->
            <div class="col-md-3">
              <label class="form-label fw-semibold">Precio venta ($)</label>
              <input type="number" id="rPrecioVenta" name="precio_venta" class="form-control"
                     step="0.01" min="0" value="0" required>
            </div>
            <!-- Stock mínimo -->
            <div class="col-md-3">
              <label class="form-label fw-semibold">Stock mínimo</label>
              <input type="number" id="rStockMin" name="stock_minimo" class="form-control"
                     min="0" value="5" required>
              <small class="text-muted">Alerta cuando stock llegue aquí</small>
            </div>

            <!-- Stock inicial (solo al crear) -->
            <div class="col-md-3" id="campoStockInicial">
              <label class="form-label fw-semibold">Stock inicial</label>
              <input type="number" id="rStockActual" name="stock_actual" class="form-control"
                     min="0" value="0">
            </div>
            <?php else: ?>
            <input type="hidden" id="rPrecioCosto" name="precio_costo" value="0">
            <input type="hidden" id="rPrecioVenta" name="precio_venta" value="0">
            <input type="hidden" id="rStockMin" name="stock_minimo" value="5">
            <input type="hidden" id="rStockActual" name="stock_actual" value="0">
            <?php endif; ?>

          </div>
        </div><!-- /modal-body -->
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <?php if ($esAdmin): ?>
          <button type="submit" id="btnGuardarRepuesto" class="btn btn-primary">
            <i class="bi bi-floppy me-1"></i>Guardar
          </button>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ══════════════════════════════════════════════════════
     MODAL: AJUSTAR STOCK
══════════════════════════════════════════════════════ -->
<?php if ($esAdmin): ?>
<div class="modal fade" id="modalStock" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title"><i class="bi bi-arrow-left-right me-2"></i>Ajuste de Stock</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="formStock">
        <input type="hidden" id="stockRepuestoId" name="id_repuesto">
        <div class="modal-body">
          <div class="alert alert-info py-2">
            <strong id="stockNombreRepuesto">-</strong>
            <div class="small" id="stockActualInfo"></div>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold">Tipo de movimiento</label>
              <select name="tipo" class="form-select" required>
                <option value="entrada">📥 Entrada (compra / devolución)</option>
                <option value="salida">📤 Salida (daño / ajuste)</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Cantidad</label>
              <input type="number" name="cantidad" class="form-control" min="1" value="1" required>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Motivo / Referencia</label>
              <input type="text" name="motivo" class="form-control"
                     placeholder="Ej: Compra factura #123, deterioro, etc.">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-success">
            <i class="bi bi-check-circle me-1"></i>Aplicar ajuste
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ══════════════════════════════════════════════════════
     MODAL: GESTIÓN DE CATEGORÍAS
══════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalCategorias" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-secondary text-white">
        <h5 class="modal-title"><i class="bi bi-tags me-2"></i>Categorías de Repuestos</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <!-- Formulario de categoría -->
          <div class="col-md-5">
            <div class="card border">
              <div class="card-header fw-semibold bg-light">
                <span id="tituloCatForm">Nueva categoría</span>
              </div>
              <div class="card-body">
                <form id="formCategoria">
                  <input type="hidden" id="catId" name="id_categoria">
                  <div class="mb-2">
                    <label class="form-label">Nombre <span class="text-danger">*</span></label>
                    <input type="text" id="catNombre" name="nombre" class="form-control form-control-sm"
                           placeholder="Ej: Filtros" required maxlength="100">
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Descripción</label>
                    <textarea id="catDesc" name="descripcion" class="form-control form-control-sm"
                              rows="2" placeholder="Descripción opcional..."></textarea>
                  </div>
                  <div class="mb-3" id="campoEstadoCat" style="display:none">
                    <label class="form-label">Estado</label>
                    <select id="catEstado" name="estado" class="form-select form-select-sm">
                      <option value="1">Activo</option>
                      <option value="0">Inactivo</option>
                    </select>
                  </div>
                  <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary"
                            onclick="limpiarFormCat()">Cancelar</button>
                    <button type="button" class="btn btn-sm btn-primary"
                            onclick="guardarCategoria()">
                      <i class="bi bi-floppy me-1"></i>Guardar
                    </button>
                  </div>
                </form>
              </div>
            </div>
          </div>
          <!-- Lista de categorías -->
          <div class="col-md-7">
            <table class="table table-sm table-hover">
              <thead class="table-dark">
                <tr>
                  <th>Nombre</th>
                  <th>Estado</th>
                  <th class="text-center">Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($categorias as $cat): ?>
                <tr>
                  <td>
                    <div class="fw-semibold"><?= htmlspecialchars($cat['nombre']) ?></div>
                    <?php if ($cat['descripcion']): ?>
                    <small class="text-muted"><?= htmlspecialchars($cat['descripcion']) ?></small>
                    <?php endif; ?>
                  </td>
                  <td>
                    <span class="badge <?= $cat['estado'] ? 'bg-success' : 'bg-danger' ?>">
                      <?= $cat['estado'] ? 'Activa' : 'Inactiva' ?>
                    </span>
                  </td>
                  <td class="text-center">
                    <button class="btn btn-xs btn-outline-primary"
                            onclick="editarCategoria(<?= $cat['id_categoria'] ?>, '<?= htmlspecialchars(addslashes($cat['nombre'])) ?>', '<?= htmlspecialchars(addslashes($cat['descripcion'])) ?>', <?= $cat['estado'] ?>)">
                      <i class="bi bi-pencil"></i>
                    </button>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<script>
function editarCategoria(id, nombre, desc, estado) {
  document.getElementById('catId').value     = id;
  document.getElementById('catNombre').value = nombre;
  document.getElementById('catDesc').value   = desc;
  document.getElementById('catEstado').value = estado;
  document.getElementById('campoEstadoCat').style.display  = '';
  document.getElementById('tituloCatForm').textContent     = 'Editar categoría';
}

function limpiarFormCat() {
  document.getElementById('formCategoria').reset();
  document.getElementById('catId').value = '';
  document.getElementById('campoEstadoCat').style.display = 'none';
  document.getElementById('tituloCatForm').textContent    = 'Nueva categoría';
}
</script>
<?php endif; ?>