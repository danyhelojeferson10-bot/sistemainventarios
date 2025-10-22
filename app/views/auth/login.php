<?php $title = 'Iniciar Sesión'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<style>
/* Ocultar elementos de admin pero mantener navbar público */
.sidebar,
.offcanvas,
.main-content,
.container-fluid > .row {
    display: none !important;
}

/* Ajustar navbar público */
body.login-body {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    background-attachment: fixed;
    min-height: 100vh;
}

/* Contenedor principal del login */
.login-page {
    min-height: calc(100vh - 56px);
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
}

.login-page {
    position: relative;
}

.login-page::before {
    content: '';
    position: fixed;
    top: 56px;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,138.7C960,139,1056,117,1152,106.7C1248,96,1344,96,1392,96L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
    background-size: cover;
    opacity: 0.5;
    pointer-events: none;
    z-index: 0;
}

.login-box {
    width: 100%;
    max-width: 420px;
    position: relative;
    z-index: 10;
}

.logo-icon {
    width: 70px;
    height: 70px;
    background: white;
    border-radius: 16px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    color: #667eea;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    margin: 0 auto;
}

.login-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: white;
    margin: 1rem 0 0.25rem;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.login-subtitle {
    font-size: 0.875rem;
    color: rgba(255, 255, 255, 0.9);
    margin: 0 0 2rem;
}

.login-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
    border: none;
}

.login-card .card-body {
    padding: 2rem;
}

.login-card .form-label {
    font-weight: 600;
    color: #374151;
    font-size: 0.875rem;
    margin-bottom: 0.5rem;
}

.login-card .input-group-text {
    background: white;
    border: 1px solid #e5e7eb;
    color: #6b7280;
}

.login-card .form-control {
    border: 1px solid #e5e7eb;
    padding: 0.625rem 0.875rem;
    font-size: 0.9375rem;
}

.login-card .form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.login-card .input-group:focus-within .input-group-text {
    border-color: #667eea;
    color: #667eea;
}

.btn-toggle-password {
    cursor: pointer;
    transition: all 0.2s;
}

.btn-toggle-password:hover {
    background: #f3f4f6;
    color: #667eea;
}

.login-card .form-check-input:checked {
    background-color: #667eea;
    border-color: #667eea;
}

.login-card .form-check-label {
    font-size: 0.875rem;
    color: #6b7280;
}

.login-card .btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    padding: 0.75rem;
    font-weight: 600;
    font-size: 0.9375rem;
    border-radius: 8px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
}

.login-card .btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 16px rgba(102, 126, 234, 0.4);
}

.login-card .btn-primary:active {
    transform: translateY(0);
}

.login-page .alert {
    border: none;
    border-radius: 10px;
    font-size: 0.875rem;
    padding: 0.875rem 1rem;
}

.login-footer {
    color: white;
    font-size: 0.8125rem;
    opacity: 0.9;
    margin-top: 1.5rem;
}

.login-footer p {
    margin: 0;
    text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
}

/* Animación */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.login-card {
    animation: fadeInUp 0.5s ease;
}

/* Responsive */
@media (max-width: 576px) {
    .login-page {
        padding: 15px;
    }

    .login-box {
        max-width: 100%;
    }

    .logo-icon {
        width: 60px;
        height: 60px;
        font-size: 1.75rem;
    }

    .login-title {
        font-size: 1.25rem;
    }

    .login-card .card-body {
        padding: 1.5rem;
    }

    .login-footer {
        font-size: 0.75rem;
    }
}
</style>

<script>
// Agregar clase al body para el estilo de login
document.body.classList.add('login-body');
</script>

<div class="login-page">
    <div class="login-box">
        <!-- Logo y Título -->
        <div class="text-center">
            <div class="logo-icon">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <h1 class="login-title"><?= CONFIG['app']['app_name'] ?? 'Sistema de Inventarios' ?></h1>
            <p class="login-subtitle">Panel de Administración</p>
        </div>

        <!-- Mensajes Flash -->
        <?php if (isset($_SESSION['flash']['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-circle-fill me-2"></i>
                <?= Security::escape($_SESSION['flash']['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['flash']['error']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['flash']['message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?= Security::escape($_SESSION['flash']['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['flash']['message']); ?>
        <?php endif; ?>

        <!-- Card de Login -->
        <div class="card login-card">
            <div class="card-body">
                <form method="POST" action="<?= url('/login') ?>" id="loginForm">
                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">

                    <!-- Usuario -->
                    <div class="mb-3">
                        <label class="form-label">Usuario</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-person"></i>
                            </span>
                            <input
                                type="text"
                                name="username"
                                id="username"
                                class="form-control"
                                placeholder="Ingrese su usuario"
                                required
                                autofocus>
                        </div>
                    </div>

                    <!-- Contraseña -->
                    <div class="mb-3">
                        <label class="form-label">Contraseña</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-lock"></i>
                            </span>
                            <input
                                type="password"
                                name="password"
                                id="password"
                                class="form-control"
                                placeholder="Ingrese su contraseña"
                                required>
                            <button
                                type="button"
                                class="input-group-text btn-toggle-password"
                                id="togglePassword">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Recordarme -->
                    <div class="form-check mb-3">
                        <input
                            type="checkbox"
                            class="form-check-input"
                            name="remember"
                            id="remember">
                        <label class="form-check-label" for="remember">
                            Mantener sesión iniciada
                        </label>
                    </div>

                    <!-- Botón -->
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Iniciar Sesión
                    </button>
                </form>
            </div>
        </div>

        <!-- Footer -->
        <div class="text-center login-footer">
            <p>© <?= date('Y') ?> <?= CONFIG['app']['company']['name'] ?? 'Sistema de Inventarios' ?></p>
            <p>Todos los derechos reservados</p>
        </div>
    </div>
</div>

</div> <!-- Cierra container-fluid del header público -->

<script>
// Toggle mostrar/ocultar contraseña
document.getElementById('togglePassword').addEventListener('click', function() {
    const passwordInput = document.getElementById('password');
    const icon = this.querySelector('i');

    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        passwordInput.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
});

// Efecto de carga al enviar
document.getElementById('loginForm').addEventListener('submit', function() {
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Ingresando...';
});

// Auto-focus
window.addEventListener('load', function() {
    document.getElementById('username').focus();
});
</script>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>
