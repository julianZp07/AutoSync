<!-- ===================================== -->
<!-- MODALS CRUD - GESTIÓN DE USUARIOS -->
<!-- ===================================== -->

<!-- ============================= -->
<!-- MODAL CREAR USUARIO -->
<!-- ============================= -->
<div class="modal" id="modalCreate">
    <div class="modal-content">
        <h3>Nuevo Usuario</h3>

        <form id="formCreateUser">

            <div class="form-row">
                <label>Nombre completo</label>
                <input type="text" name="nombre" required>
            </div>

            <div class="form-row">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>

            <div class="form-row">
                <label>Teléfono</label>
                <input type="text" name="telefono">
            </div>

            <div class="form-row">
                <label>Rol</label>
                <select name="rol" required>
                    <option value="admin">Administrador</option>
                    <option value="mecanico">Mecánico</option>
                    <option value="cliente">Cliente</option>
                </select>
            </div>

            <div class="form-row">
                <label>Estado</label>
                <select name="estado">
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                </select>
            </div>

            <div class="form-row">
                <label>Contraseña</label>
                <input type="password" name="password" required>
            </div>

            <div class="modal-actions">
                <button type="button" onclick="closeModal('modalCreate')">
                    Cancelar
                </button>

                <button type="submit" class="btn btn-primary">
                    Crear Usuario
                </button>
            </div>

        </form>
    </div>
</div>



<!-- ============================= -->
<!-- MODAL EDITAR USUARIO -->
<!-- ============================= -->
<div class="modal" id="modalEdit">
    <div class="modal-content">
        <h3>Editar Usuario</h3>

        <form id="formEditUser">

            <input type="hidden" name="id" id="editUserId">

            <div class="form-row">
                <label>Nombre completo</label>
                <input type="text" name="nombre" id="editNombre" required>
            </div>

            <div class="form-row">
                <label>Email</label>
                <input type="email" name="email" id="editEmail" required>
            </div>

            <div class="form-row">
                <label>Teléfono</label>
                <input type="text" name="telefono" id="editTelefono">
            </div>

            <div class="form-row">
                <label>Rol</label>
                <select name="rol" id="editRol" required>
                    <option value="admin">Administrador</option>
                    <option value="mecanico">Mecánico</option>
                    <option value="cliente">Cliente</option>
                </select>
            </div>

            <div class="form-row">
                <label>Estado</label>
                <select name="estado" id="editEstado">
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                </select>
            </div>

            <div class="form-row">
                <label>Nueva contraseña (opcional)</label>
                <input type="password" name="password">
            </div>

            <div class="modal-actions">
                <button type="button" onclick="closeModal('modalEdit')">
                    Cancelar
                </button>

                <button type="submit" class="btn btn-primary">
                    Guardar Cambios
                </button>
            </div>

        </form>
    </div>
</div>



<!-- ============================= -->
<!-- MODAL ELIMINAR USUARIO -->
<!-- ============================= -->
<div class="modal" id="modalDelete">
    <div class="modal-content small">
        <h3>Eliminar Usuario</h3>

        <p>¿Estás seguro de que deseas eliminar este usuario?</p>

        <input type="hidden" id="deleteUserId">

        <div class="modal-actions">
            <button onclick="closeModal('modalDelete')">
                Cancelar
            </button>

            <button class="btn btn-danger" onclick="deleteUserConfirmed()">
                Eliminar
            </button>
        </div>
    </div>
</div>



<!-- ============================= -->
<!-- MODAL VER DETALLE USUARIO -->
<!-- ============================= -->
<div class="modal" id="modalView">
    <div class="modal-content">
        <h3>Detalle del Usuario</h3>

        <div class="user-detail">

            <div class="detail-row">
                <strong>Nombre:</strong>
                <span id="viewNombre"></span>
            </div>

            <div class="detail-row">
                <strong>Email:</strong>
                <span id="viewEmail"></span>
            </div>

            <div class="detail-row">
                <strong>Teléfono:</strong>
                <span id="viewTelefono"></span>
            </div>

            <div class="detail-row">
                <strong>Rol:</strong>
                <span id="viewRol"></span>
            </div>

            <div class="detail-row">
                <strong>Estado:</strong>
                <span id="viewEstado"></span>
            </div>

            <div class="detail-row">
                <strong>Fecha Registro:</strong>
                <span id="viewRegistro"></span>
            </div>

            <div class="detail-row">
                <strong>Último Acceso:</strong>
                <span id="viewUltimoAcceso"></span>
            </div>

        </div>

        <div class="modal-actions">
            <button onclick="closeModal('modalView')">
                Cerrar
            </button>

            <button class="btn btn-primary"
                    onclick="openEditFromView()">
                Editar
            </button>
        </div>
    </div>
</div>