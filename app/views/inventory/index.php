<?php $title = 'Movimientos de Inventario'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<h1 class="mb-4">Movimientos de Inventario</h1>

<a href="<?= url('/inventario/movimiento') ?>" class="btn btn-primary mb-3"><i class="bi bi-plus"></i> Nuevo Movimiento</a>

<div class="table-responsive">
    <table class="table table-striped table-sm" id="dataTable">
        <thead class="table-light">
            <tr>
                <th scope="col" style="width: 20%;">Fecha</th>
                <th scope="col" style="width: 25%;">Producto</th>
                <th scope="col" style="width: 10%;">Tipo</th>
                <th scope="col" style="width: 10%;">Cantidad</th>
                <th scope="col" style="width: 25%;">Usuario</th>
                <th scope="col" style="width: 10%;">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($movements as $movement): ?>
                <tr>
                    <td><?= date('d/m/Y H:i', strtotime($movement['fecha_hora'])) ?></td>
                    <td><?= htmlspecialchars($movement['codigo']) ?></td>
                    <td><?= ucfirst(htmlspecialchars($movement['tipo'])) ?></td>
                    <td><?= $movement['cantidad'] ?></td>
                    <td><?= htmlspecialchars($movement['usuario_nombre']) ?></td>
                    <td>
                        <form method="POST" action="<?= url('/inventario/anular') ?>" style="display:inline;" onsubmit="return confirm('¿Anular movimiento?')">
                            <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="id" value="<?= $movement['id_movimiento'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger" title="Anular"><i class="bi bi-x"></i> Anular</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Paginación -->
<nav aria-label="Paginación de movimientos">
    <ul class="pagination justify-content-center justify-content-sm-start">
        <?php if ($pagination['has_prev']): ?>
            <li class="page-item"><a class="page-link" href="?page=<?= $pagination['prev_page'] ?>">Anterior</a></li>
        <?php endif; ?>
        <li class="page-item disabled"><span class="page-link">Pg. <?= $pagination['current_page'] ?> / <?= $pagination['total_pages'] ?></span></li>
        <?php if ($pagination['has_next']): ?>
            <li class="page-item"><a class="page-link" href="?page=<?= $pagination['next_page'] ?>">Siguiente</a></li>
        <?php endif; ?>
    </ul>
</nav>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>