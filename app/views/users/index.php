<?php $title = 'Gestión de Usuarios'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Gestión de Usuarios</h2>
    <?php if (has_role('Administrador')): ?>
        <a href="<?= url('/usuarios/crear') ?>" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Nuevo Usuario
        </a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover" id="usuariosTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Usuario</th>
                        <th>Correo</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Bloqueo</th>
                        <th>Último Acceso</th>
                        <?php if (has_role('Administrador')): ?>
                            <th>Acciones</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= $user['id_usuario'] ?></td>
                            <td><?= Security::escape($user['nombre']) ?></td>
                            <td><?= Security::escape($user['usuario']) ?></td>
                            <td><?= Security::escape($user['correo']) ?></td>
                            <td>
                                <span class="badge bg-<?= $user['nombre_rol'] === 'Administrador' ? 'danger' : 'primary' ?>">
                                    <?= Security::escape($user['nombre_rol']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?= $user['estado'] === 'activo' ? 'success' : 'secondary' ?>">
                                    <?= ucfirst($user['estado']) ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $isLocked = false;
                                $lockReason = '';
                                if ($user['bloqueo_hasta'] && strtotime($user['bloqueo_hasta']) > time()) {
                                    $isLocked = true;
                                    $lockReason = 'Bloqueado hasta ' . date('d/m/Y H:i', strtotime($user['bloqueo_hasta']));
                                } elseif ($user['intentos_fallidos'] >= 3) {
                                    $isLocked = true;
                                    $lockReason = 'Bloqueado permanentemente';
                                }

                                if ($isLocked): ?>
                                    <span class="badge bg-danger" title="<?= $lockReason ?>">
                                        <i class="bi bi-lock-fill"></i> Bloqueado
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success">
                                        <i class="bi bi-unlock-fill"></i> Desbloqueado
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= $user['ultimo_acceso'] ? date('d/m/Y H:i', strtotime($user['ultimo_acceso'])) : 'Nunca' ?>
                            </td>
                            <?php if (has_role('Administrador')): ?>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="<?= url('/usuarios/editar?id=' . $user['id_usuario']) ?>"
                                           class="btn btn-sm btn-warning"
                                           title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php
                                        // Mostrar botón de desbloqueo si el usuario está bloqueado
                                        if ($isLocked): ?>
                                            <button type="button"
                                                    class="btn btn-sm btn-info"
                                                    onclick="confirmarDesbloquear(<?= $user['id_usuario'] ?>, '<?= Security::escape($user['nombre']) ?>')"
                                                    title="Desbloquear">
                                                <i class="bi bi-unlock"></i>
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($user['id_usuario'] != current_user()['id']): ?>
                                            <button type="button"
                                                    class="btn btn-sm btn-danger"
                                                    onclick="confirmarDesactivar(<?= $user['id_usuario'] ?>, '<?= Security::escape($user['nombre']) ?>')"
                                                    title="Desactivar">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal para confirmar eliminación -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmar Desactivación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>¿Está seguro que desea desactivar al usuario <strong id="deleteUserName"></strong>?</p>
                <p class="text-muted">El usuario no podrá iniciar sesión pero sus datos se mantendrán en el sistema.</p>
            </div>
            <div class="modal-footer">
                <form method="POST" action="<?= url('/usuarios/eliminar') ?>">
                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="id" id="deleteUserId">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger">Desactivar</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal para confirmar desbloqueo -->
<div class="modal fade" id="unlockModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">
                    <i class="bi bi-unlock-fill me-2"></i>Confirmar Desbloqueo
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>¿Está seguro que desea desbloquear al usuario <strong id="unlockUserName"></strong>?</p>
                <p class="text-muted">El usuario podrá intentar iniciar sesión nuevamente y sus intentos fallidos serán reiniciados a cero.</p>
            </div>
            <div class="modal-footer">
                <form method="POST" action="<?= url('/usuarios/desbloquear') ?>">
                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="id" id="unlockUserId">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-info">
                        <i class="bi bi-unlock me-1"></i>Desbloquear
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmarDesactivar(id, nombre) {
    document.getElementById('deleteUserId').value = id;
    document.getElementById('deleteUserName').textContent = nombre;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

function confirmarDesbloquear(id, nombre) {
    document.getElementById('unlockUserId').value = id;
    document.getElementById('unlockUserName').textContent = nombre;
    new bootstrap.Modal(document.getElementById('unlockModal')).show();
}

// Inicializar DataTable
$(document).ready(function() {
    $('#usuariosTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/es-ES.json'
        },
        order: [[0, 'desc']],
        pageLength: 25
    });
});
</script>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>
