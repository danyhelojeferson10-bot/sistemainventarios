<?php $title = 'Categorías'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<h1 class="mb-4">Categorías</h1>

<a href="<?= url('/categorias/crear') ?>" class="btn btn-primary mb-3"><i class="bi bi-plus"></i> Nueva Categoría</a>

<div class="table-responsive">
    <table class="table table-striped table-sm" id="dataTable">
        <thead class="table-light">
            <tr>
                <th scope="col" style="width: 30%;">Nombre</th>
                <th scope="col" style="width: 40%;">Descripción</th>
                <th scope="col" style="width: 10%;">Total Productos</th>
                <th scope="col" style="width: 20%;">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $category): ?>
                <tr>
                    <td><?= htmlspecialchars($category['nombre_categoria']) ?></td>
                    <td><?= htmlspecialchars($category['descripcion']) ?></td>
                    <td><?= $category['total_productos'] ?></td>
                    <td>
                        <div class="btn-group btn-group-sm" role="group">
                            <a href="<?= url('/categorias/editar?id=' . $category['id_categoria']) ?>" class="btn btn-warning" title="Editar"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="<?= url('/categorias/eliminar') ?>" style="display:inline;" onsubmit="return confirmDelete(this)">
                                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                <input type="hidden" name="id" value="<?= $category['id_categoria'] ?>">
                                <button type="submit" class="btn btn-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Paginación -->
<nav aria-label="Paginación de categorías">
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