<?php $title = 'Crear Usuario'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<div class="mb-4">
    <h2>Crear Nuevo Usuario</h2>
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= url('/dashboard') ?>">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?= url('/usuarios') ?>">Usuarios</a></li>
            <li class="breadcrumb-item active">Crear</li>
        </ol>
    </nav>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="<?= url('/usuarios/crear') ?>" id="createUserForm">
                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="nombre" class="form-label">Nombre Completo <span class="text-danger">*</span></label>
                            <input type="text"
                                   class="form-control"
                                   id="nombre"
                                   name="nombre"
                                   required
                                   maxlength="100"
                                   value="<?= isset($_POST['nombre']) ? Security::escape($_POST['nombre']) : '' ?>">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="correo" class="form-label">Correo Electrónico <span class="text-danger">*</span></label>
                            <input type="email"
                                   class="form-control"
                                   id="correo"
                                   name="correo"
                                   required
                                   maxlength="100"
                                   value="<?= isset($_POST['correo']) ? Security::escape($_POST['correo']) : '' ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="usuario" class="form-label">Nombre de Usuario <span class="text-danger">*</span></label>
                            <input type="text"
                                   class="form-control"
                                   id="usuario"
                                   name="usuario"
                                   required
                                   maxlength="50"
                                   pattern="[a-zA-Z0-9_]+"
                                   title="Solo letras, números y guión bajo"
                                   value="<?= isset($_POST['usuario']) ? Security::escape($_POST['usuario']) : '' ?>">
                            <small class="text-muted">Solo letras, números y guión bajo</small>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="id_rol" class="form-label">Rol <span class="text-danger">*</span></label>
                            <select class="form-select" id="id_rol" name="id_rol" required>
                                <option value="">Seleccionar rol...</option>
                                <?php foreach ($roles as $rol): ?>
                                    <option value="<?= $rol['id_rol'] ?>"
                                            <?= (isset($_POST['id_rol']) && $_POST['id_rol'] == $rol['id_rol']) ? 'selected' : '' ?>>
                                        <?= Security::escape($rol['nombre_rol']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Contraseña <span class="text-danger">*</span></label>
                            <input type="password"
                                   class="form-control"
                                   id="password"
                                   name="password"
                                   required
                                   minlength="<?= CONFIG['app']['security']['password_min_length'] ?>">
                            <small class="text-muted">
                                Mínimo <?= CONFIG['app']['security']['password_min_length'] ?> caracteres
                            </small>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="password_confirm" class="form-label">Confirmar Contraseña <span class="text-danger">*</span></label>
                            <input type="password"
                                   class="form-control"
                                   id="password_confirm"
                                   name="password_confirm"
                                   required
                                   minlength="<?= CONFIG['app']['security']['password_min_length'] ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="estado" class="form-label">Estado <span class="text-danger">*</span></label>
                        <select class="form-select" id="estado" name="estado" required>
                            <option value="activo" selected>Activo</option>
                            <option value="inactivo">Inactivo</option>
                        </select>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="<?= url('/usuarios') ?>" class="btn btn-secondary">
                            <i class="bi bi-arrow-left me-1"></i> Cancelar
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Guardar Usuario
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-info-circle me-2"></i> Información
            </div>
            <div class="card-body">
                <h6>Roles disponibles:</h6>
                <ul>
                    <li><strong>Administrador:</strong> Acceso completo al sistema</li>
                    <li><strong>Empleado:</strong> Acceso limitado a funciones operativas</li>
                </ul>

                <hr>

                <h6>Requisitos de contraseña:</h6>
                <ul>
                    <li>Mínimo <?= CONFIG['app']['security']['password_min_length'] ?> caracteres</li>
                    <li>Se recomienda usar mayúsculas, minúsculas y números</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
// Validar que las contraseñas coincidan
document.getElementById('createUserForm').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('password_confirm').value;

    if (password !== confirmPassword) {
        e.preventDefault();
        alert('Las contraseñas no coinciden. Por favor, verifique.');
        document.getElementById('password_confirm').focus();
    }
});
</script>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>
