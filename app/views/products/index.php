<?php $title = 'Productos'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<h1 class="mb-4">Productos</h1>

<a href="<?= url('/productos/crear') ?>" class="btn btn-primary mb-3"><i class="bi bi-plus"></i> Nuevo Producto</a>

<div class="table-responsive">
    <table class="table table-striped table-sm" id="dataTable">
        <thead class="table-light">
            <tr>
                <th scope="col" style="width: 10%;">Imagen</th>
                <th scope="col" style="width: 15%;">Código</th>
                <th scope="col" style="width: 30%;">Nombre</th>
                <th scope="col" style="width: 15%;">Stock</th>
                <th scope="col" style="width: 25%;">Categoría</th>
                <th scope="col" style="width: 5%;">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $productModel = new Product(); // Para getImageUrl
            foreach ($products as $product): 
                $imageUrl = $productModel->getImageUrl($product);
                $hasImage = !empty($product['imagen_principal']);
                error_log("Admin index: URL imagen para {$product['nombre']}: $imageUrl"); // Debug
            ?>
                <tr>
                    <td>
                        <?php if ($hasImage): ?>
                            <img src="<?= $imageUrl ?>" alt="Thumbnail" class="img-thumbnail" style="width: 50px; height: 50px; object-fit: cover;"
                                 onerror="this.style.display='none'; console.error('Error admin img:', this.src);">
                        <?php else: ?>
                            <span class="text-muted small">Sin img</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($product['codigo']) ?></td>
                    <td><?= htmlspecialchars($product['nombre']) ?></td>
                    <td><?= $product['stock'] ?></td>
                    <td><?= htmlspecialchars($product['nombre_categoria']) ?></td>
                    <td>
                        <div class="btn-group btn-group-sm" role="group">
                            <a href="<?= url('/productos/editar?id=' . $product['id_producto']) ?>" class="btn btn-warning" title="Editar"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="<?= url('/productos/eliminar') ?>" style="display:inline;" onsubmit="return confirmDelete(this)">
                                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                <input type="hidden" name="id" value="<?= $product['id_producto'] ?>">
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
<nav aria-label="Paginación de productos">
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