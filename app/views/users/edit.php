<?php $title = 'Editar Usuario'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<div class="mb-4">
    <h2>Editar Usuario</h2>
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= url('/dashboard') ?>">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?= url('/usuarios') ?>">Usuarios</a></li>
            <li class="breadcrumb-item active">Editar</li>
        </ol>
    </nav>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="<?= url('/usuarios/actualizar') ?>" id="editUserForm">
                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="id" value="<?= $user['id_usuario'] ?>">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="nombre" class="form-label">Nombre Completo <span class="text-danger">*</span></label>
                            <input type="text"
                                   class="form-control"
                                   id="nombre"
                                   name="nombre"
                                   required
                                   maxlength="100"
                                   value="<?= Security::escape($user['nombre']) ?>">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="correo" class="form-label">Correo Electrónico <span class="text-danger">*</span></label>
                            <input type="email"
                                   class="form-control"
                                   id="correo"
                                   name="correo"
                                   required
                                   maxlength="100"
                                   value="<?= Security::escape($user['correo']) ?>">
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
                                   value="<?= Security::escape($user['usuario']) ?>">
                            <small class="text-muted">Solo letras, números y guión bajo</small>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="id_rol" class="form-label">Rol <span class="text-danger">*</span></label>
                            <select class="form-select" id="id_rol" name="id_rol" required>
                                <?php foreach ($roles as $rol): ?>
                                    <option value="<?= $rol['id_rol'] ?>"
                                            <?= $user['id_rol'] == $rol['id_rol'] ? 'selected' : '' ?>>
                                        <?= Security::escape($rol['nombre_rol']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <hr>

                    <h5 class="mb-3">Cambiar Contraseña (opcional)</h5>
                    <p class="text-muted">Deja estos campos vacíos si no deseas cambiar la contraseña.</p>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Nueva Contraseña</label>
                            <input type="password"
                                   class="form-control"
                                   id="password"
                                   name="password"
                                   minlength="<?= CONFIG['app']['security']['password_min_length'] ?>">
                            <small class="text-muted">
                                Mínimo <?= CONFIG['app']['security']['password_min_length'] ?> caracteres
                            </small>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="password_confirm" class="form-label">Confirmar Nueva Contraseña</label>
                            <input type="password"
                                   class="form-control"
                                   id="password_confirm"
                                   name="password_confirm"
                                   minlength="<?= CONFIG['app']['security']['password_min_length'] ?>">
                        </div>
                    </div>

                    <hr>

                    <div class="mb-3">
                        <label for="estado" class="form-label">Estado <span class="text-danger">*</span></label>
                        <select class="form-select" id="estado" name="estado" required>
                            <option value="activo" <?= $user['estado'] === 'activo' ? 'selected' : '' ?>>Activo</option>
                            <option value="inactivo" <?= $user['estado'] === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
                        </select>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="<?= url('/usuarios') ?>" class="btn btn-secondary">
                            <i class="bi bi-arrow-left me-1"></i> Cancelar
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Actualizar Usuario
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-info-circle me-2"></i> Información del Usuario
            </div>
            <div class="card-body">
                <p><strong>ID:</strong> <?= $user['id_usuario'] ?></p>
                <p><strong>Creado:</strong> <?= date('d/m/Y', strtotime($user['fecha_creacion'] ?? 'now')) ?></p>
                <p><strong>Último acceso:</strong><br>
                    <?= $user['ultimo_acceso'] ? date('d/m/Y H:i', strtotime($user['ultimo_acceso'])) : 'Nunca' ?>
                </p>

                <hr>

                <h6>Nota:</h6>
                <ul class="mb-0">
                    <li>Si cambias el rol, los permisos se actualizarán inmediatamente</li>
                    <li>Solo completa los campos de contraseña si deseas cambiarla</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
// Validar que las contraseñas coincidan si se proporcionan
document.getElementById('editUserForm').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('password_confirm').value;

    // Solo validar si se proporcionó una contraseña
    if (password || confirmPassword) {
        if (password !== confirmPassword) {
            e.preventDefault();
            alert('Las contraseñas no coinciden. Por favor, verifique.');
            document.getElementById('password_confirm').focus();
            return false;
        }
    }
});
</script>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>
