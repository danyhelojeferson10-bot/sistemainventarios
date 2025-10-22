<?php $title = 'Dashboard'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<h1 class="mb-4">Dashboard</h1>

<?php
// Verificar si el usuario administrador tiene pregunta de seguridad configurada
if (has_role('Administrador')) {
    $userModel = new User();
    $currentUser = $userModel->findById(current_user()['id']);
    if (empty($currentUser['pregunta_seguridad'])):
?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="bi bi-shield-exclamation me-2"></i>
        <strong>Importante:</strong> Configure una pregunta de seguridad para poder desbloquear su cuenta en caso de que sea bloqueada por intentos fallidos de inicio de sesión.
        <a href="<?= url('/security-question') ?>" class="alert-link">Configurar ahora</a>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php
    endif;
}
?>

<!-- Estadísticas -->
<div class="row">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h5 class="card-title">Productos Totales</h5>
                <h2><?= $stats['productos']['total'] ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <h5 class="card-title">Stock Bajo</h5>
                <h2><?= $stats['productos']['stock_bajo'] ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h5 class="card-title">Cotizaciones Pendientes</h5>
                <h2><?= $stats['cotizaciones']['pendientes'] ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h5 class="card-title">Clientes Totales</h5>
                <h2><?= $stats['clientes']['total'] ?></h2>
            </div>
        </div>
    </div>
</div>

<!-- Gráficos -->
<div class="row mt-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">Cotizaciones por Estado</div>
            <div class="card-body">
                <canvas id="quotationsChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">Cotizaciones Mensuales</div>
            <div class="card-body">
                <canvas id="monthlyChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Actividad reciente -->
<div class="card mt-4">
    <div class="card-header">Actividad Reciente</div>
    <div class="card-body">
        <ul class="list-group">
            <?php foreach ($recentActivity as $activity): ?>
                <li class="list-group-item">
                    <i class="bi bi-<?= $activity['icon'] ?> text-<?= $activity['color'] ?> me-2"></i>
                    <?= $activity['description'] ?> - <?= $activity['time'] ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<script>
    // Gráfico de cotizaciones
    new Chart(document.getElementById('quotationsChart'), {
        type: 'pie',
        data: {
            labels: <?= json_encode($chartData['cotizaciones_estado']['labels']) ?>,
            datasets: [{
                data: <?= json_encode($chartData['cotizaciones_estado']['data']) ?>,
                backgroundColor: <?= json_encode($chartData['cotizaciones_estado']['colors']) ?>
            }]
        }
    });

    // Gráfico mensual
    new Chart(document.getElementById('monthlyChart'), {
        type: 'line',
        data: {
            labels: <?= json_encode($chartData['cotizaciones_mensuales']['labels']) ?>,
            datasets: [{
                label: 'Cotizaciones',
                data: <?= json_encode($chartData['cotizaciones_mensuales']['data']) ?>,
                borderColor: '#667eea',
                fill: false
            }]
        }
    });
</script>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>