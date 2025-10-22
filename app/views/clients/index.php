<?php $title = 'Clientes'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<h1 class="mb-4">Clientes</h1>

<!-- Filtros -->
<form method="GET" action="<?= url('/clientes') ?>" class="mb-3">
    <div class="row g-2">
        <div class="col-12 col-md-6">
            <input type="text" name="search" class="form-control" placeholder="Buscar por nombre o documento" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
        </div>
        <div class="col-6 col-md-3">
            <button type="submit" class="btn btn-primary w-100 w-md-auto">Buscar</button>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= url('/clientes/crear') ?>" class="btn btn-primary w-100 w-md-auto"><i class="bi bi-plus"></i> Nuevo Cliente</a>
        </div>
    </div>
</form>

<div class="table-responsive">
    <table class="table table-striped table-sm" id="dataTable">
        <thead class="table-light">
            <tr>
                <th scope="col" style="width: 25%;">Nombre</th>
                <th scope="col" style="width: 15%;">Tipo Documento</th>
                <th scope="col" style="width: 15%;">Número Documento</th>
                <th scope="col" style="width: 15%;">Teléfono</th>
                <th scope="col" style="width: 20%;">Correo</th>
                <th scope="col" style="width: 10%;">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($clients as $client): ?>
                <tr>
                    <td><?= htmlspecialchars($client['nombre']) ?></td>
                    <td><?= htmlspecialchars($client['tipo_documento']) ?></td>
                    <td><?= htmlspecialchars($client['numero_documento']) ?></td>
                    <td><?= htmlspecialchars($client['telefono']) ?></td>
                    <td><?= htmlspecialchars($client['correo']) ?></td>
                    <td>
                        <div class="btn-group btn-group-sm" role="group">
                            <a href="<?= url('/clientes/editar?id=' . $client['id_cliente']) ?>" class="btn btn-warning" title="Editar"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="<?= url('/clientes/eliminar') ?>" style="display:inline;" onsubmit="return confirmDelete(this)">
                                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                <input type="hidden" name="id" value="<?= $client['id_cliente'] ?>">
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
<nav aria-label="Paginación de clientes">
    <ul class="pagination justify-content-center justify-content-sm-start">
        <?php if ($pagination['has_prev']): ?>
            <li class="page-item"><a class="page-link" href="?page=<?= $pagination['prev_page'] ?>&search=<?= urlencode($_GET['search'] ?? '') ?>">Anterior</a></li>
        <?php endif; ?>
        <li class="page-item disabled"><span class="page-link">Pg. <?= $pagination['current_page'] ?> / <?= $pagination['total_pages'] ?></span></li>
        <?php if ($pagination['has_next']): ?>
            <li class="page-item"><a class="page-link" href="?page=<?= $pagination['next_page'] ?>&search=<?= urlencode($_GET['search'] ?? '') ?>">Siguiente</a></li>
        <?php endif; ?>
    </ul>
</nav>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>