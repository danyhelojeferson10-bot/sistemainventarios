<?php $title = 'Desbloquear Cuenta'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">

            <!-- Mensajes flash -->
            <?php if (isset($_SESSION['flash']['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <?= Security::escape($_SESSION['flash']['error']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['flash']['error']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['flash']['message'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i>
                    <?= Security::escape($_SESSION['flash']['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['flash']['message']); ?>
            <?php endif; ?>

            <div class="card">
                <div class="card-body">
                    <div class="text-center mb-4">
                        <i class="bi bi-lock-fill text-warning" style="font-size: 3rem;"></i>
                        <h3 class="card-title mt-3">Cuenta Bloqueada</h3>
                        <p class="text-muted">Responda la pregunta de seguridad para desbloquear su cuenta</p>
                    </div>

                    <form method="POST" action="<?= url('/unlock-account') ?>">
                        <input type="hidden" name="_token" value="<?= csrf_token() ?>">

                        <div class="mb-3">
                            <label class="form-label fw-bold">Pregunta de Seguridad:</label>
                            <p class="form-control-plaintext bg-light p-2 rounded">
                                <?= Security::escape($question) ?>
                            </p>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Su Respuesta</label>
                            <input type="text" name="answer" class="form-control" required autofocus placeholder="Ingrese su respuesta">
                            <small class="text-muted">La respuesta distingue entre mayúsculas y minúsculas</small>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-unlock-fill me-2"></i>Desbloquear Cuenta
                        </button>

                        <div class="text-center mt-3">
                            <a href="<?= url('/login') ?>" class="text-muted">
                                <i class="bi bi-arrow-left me-1"></i>Volver al inicio de sesión
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="text-center mt-3">
                <small class="text-muted">
                    <i class="bi bi-info-circle me-1"></i>
                    Si no recuerda la respuesta, contacte al administrador del sistema
                </small>
            </div>
        </div>
    </div>
</div>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>
