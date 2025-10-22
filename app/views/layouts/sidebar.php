<div class="p-3 bg-light" style="min-height: 100vh; overflow-y: auto;">
    <ul class="nav nav-pills flex-column mb-3">
        <li class="nav-item">
            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/dashboard') !== false ? 'active' : '' ?>" href="<?= url('/dashboard') ?>">
                <i class="bi bi-speedometer2 me-2"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/productos') !== false ? 'active' : '' ?>" href="<?= url('/productos') ?>">
                <i class="bi bi-box me-2"></i> Productos
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/categorias') !== false ? 'active' : '' ?>" href="<?= url('/categorias') ?>">
                <i class="bi bi-tags me-2"></i> Categorías
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/inventario') !== false ? 'active' : '' ?>" href="<?= url('/inventario') ?>">
                <i class="bi bi-arrow-left-right me-2"></i> Inventario
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/clientes') !== false ? 'active' : '' ?>" href="<?= url('/clientes') ?>">
                <i class="bi bi-people me-2"></i> Clientes
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/cotizaciones') !== false ? 'active' : '' ?>" href="<?= url('/cotizaciones') ?>">
                <i class="bi bi-clipboard-check me-2"></i> Cotizaciones
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/reportes') !== false ? 'active' : '' ?>" href="<?= url('/reportes') ?>">
                <i class="bi bi-graph-up me-2"></i> Reportes
            </a>
        </li>

        <?php if (has_role('Administrador')): ?>
        <li class="nav-item">
            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/usuarios') !== false ? 'active' : '' ?>" href="<?= url('/usuarios') ?>">
                <i class="bi bi-person-gear me-2"></i> Usuarios
            </a>
        </li>
        <?php endif; ?>
    </ul>

    <!-- Sección de notificaciones y usuario: solo visible en móvil (d-lg-none), al final del sidebar -->
    <hr class="d-lg-none"> <!-- Separador visible solo en móvil -->
    <div class="px-0 d-lg-none"> <!-- Contenedor para móvil -->
        <!-- Notificaciones en sidebar móvil -->
        <?php
        $totalNotifications = NotificationHelper::getTotalNotifications();
        $notifications = NotificationHelper::getAllNotifications();
        ?>
        <div class="dropdown mb-3">
            <a class="nav-link dropdown-toggle text-dark d-flex align-items-center p-2" href="#" id="sidebarNotificationsDropdown" role="button" data-bs-toggle="dropdown">
                <i class="bi bi-bell me-2"></i>
                Notificaciones
                <?php if ($totalNotifications > 0): ?>
                    <span class="badge bg-danger ms-auto"><?= $totalNotifications ?></span>
                <?php endif; ?>
            </a>
            <ul class="dropdown-menu">
                <li><h6 class="dropdown-header">Notificaciones</h6></li>
                <?php if (empty($notifications)): ?>
                    <li><span class="dropdown-item text-muted">No hay notificaciones</span></li>
                <?php else: ?>
                    <?php foreach ($notifications as $notification): ?>
                        <li><a class="dropdown-item" href="<?= $notification['url'] ?>">
                            <i class="<?= $notification['icon'] ?> text-<?= $notification['type'] ?> me-2"></i>
                            <?= $notification['message'] ?>
                        </a></li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>
        
        <!-- Usuario en sidebar móvil -->
        <div class="dropdown">
            <a class="nav-link dropdown-toggle text-dark d-flex align-items-center p-2" href="#" id="sidebarUserDropdown" role="button" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle me-2"></i>
                <?= Security::escape(current_user()['name'] ?? 'Usuario') ?>
            </a>
            <ul class="dropdown-menu">
                <li><h6 class="dropdown-header">
                    <?= Security::escape(current_user()['role'] ?? 'Usuario') ?>
                </h6></li>
                <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                    <i class="bi bi-key me-2"></i> Cambiar contraseña
                </a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= url('/logout') ?>">
                    <i class="bi bi-box-arrow-right me-2"></i> Cerrar sesión
                </a></li>
            </ul>
        </div>
    </div>
</div>