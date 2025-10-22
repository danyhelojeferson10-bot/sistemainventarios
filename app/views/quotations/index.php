<?php $title = 'Cotizaciones'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<h1 class="mb-4">Cotizaciones</h1>

<!-- Filtros -->
<form method="GET" action="<?= url('/cotizaciones') ?>" class="mb-3">
    <div class="row g-2">
        <div class="col-12 col-md-3">
            <label class="form-label">Estado</label>
            <select name="estado" class="form-control">
                <option value="">Todos</option>
                <option value="pendiente" <?= (isset($_GET['estado']) && $_GET['estado'] === 'pendiente') ? 'selected' : '' ?>>Pendiente</option>
                <option value="respondida" <?= (isset($_GET['estado']) && $_GET['estado'] === 'respondida') ? 'selected' : '' ?>>Respondida</option>
                <option value="rechazada" <?= (isset($_GET['estado']) && $_GET['estado'] === 'rechazada') ? 'selected' : '' ?>>Rechazada</option>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label">Fecha Desde</label>
            <input type="date" name="fecha_desde" class="form-control" value="<?= htmlspecialchars($_GET['fecha_desde'] ?? '') ?>">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label">Fecha Hasta</label>
            <input type="date" name="fecha_hasta" class="form-control" value="<?= htmlspecialchars($_GET['fecha_hasta'] ?? '') ?>">
        </div>
        <div class="col-12 col-md-3">
            <button type="submit" class="btn btn-primary w-100 w-md-auto mt-2 mt-md-4">Filtrar</button>
        </div>
    </div>
</form>

<div class="table-responsive">
    <table class="table table-striped table-sm" id="dataTable">
        <thead class="table-light">
            <tr>
                <th scope="col" style="width: 10%;">ID</th>
                <th scope="col" style="width: 30%;">Cliente</th>
                <th scope="col" style="width: 15%;">Estado</th>
                <th scope="col" style="width: 25%;">Fecha</th>
                <th scope="col" style="width: 20%;">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($quotations as $quotation): ?>
                <tr>
                    <td><?= $quotation['id_cotizacion'] ?></td>
                    <td><?= htmlspecialchars($quotation['cliente_nombre']) ?></td>
                    <td>
                        <span class="badge bg-<?= $quotation['estado'] === 'pendiente' ? 'warning' : ($quotation['estado'] === 'respondida' ? 'success' : 'danger') ?>">
                            <?= ucfirst(htmlspecialchars($quotation['estado'])) ?>
                        </span>
                    </td>
                    <td><?= date('d/m/Y H:i', strtotime($quotation['fecha'])) ?></td>
                    <td>
                        <div class="btn-group btn-group-sm" role="group">
                            <a href="<?= url('/cotizaciones/detalle?id=' . $quotation['id_cotizacion']) ?>" class="btn btn-info" title="Ver detalle"><i class="bi bi-eye"></i></a>
                            <?php if (!empty($quotation['pdf_filename'])): ?>
                                <a href="<?= url('/pdf?file=' . urlencode($quotation['pdf_filename'])) ?>" class="btn btn-success" title="Ver PDF" target="_blank"><i class="bi bi-file-earmark-pdf"></i></a>
                            <?php endif; ?>
                            <?php if (has_role('Administrador')): ?>
                                <button type="button"
                                        class="btn btn-danger"
                                        onclick="confirmarEliminar(<?= $quotation['id_cotizacion'] ?>, '<?= Security::escape($quotation['cliente_nombre']) ?>')"
                                        title="Eliminar">
                                    <i class="bi bi-trash"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Paginación -->
<nav aria-label="Paginación de cotizaciones">
    <ul class="pagination justify-content-center justify-content-sm-start">
        <?php if ($pagination['has_prev']): ?>
            <li class="page-item"><a class="page-link" href="?page=<?= $pagination['prev_page'] ?>&estado=<?= urlencode($_GET['estado'] ?? '') ?>&fecha_desde=<?= urlencode($_GET['fecha_desde'] ?? '') ?>&fecha_hasta=<?= urlencode($_GET['fecha_hasta'] ?? '') ?>">Anterior</a></li>
        <?php endif; ?>
        <li class="page-item disabled"><span class="page-link">Pg. <?= $pagination['current_page'] ?> / <?= $pagination['total_pages'] ?></span></li>
        <?php if ($pagination['has_next']): ?>
            <li class="page-item"><a class="page-link" href="?page=<?= $pagination['next_page'] ?>&estado=<?= urlencode($_GET['estado'] ?? '') ?>&fecha_desde=<?= urlencode($_GET['fecha_desde'] ?? '') ?>&fecha_hasta=<?= urlencode($_GET['fecha_hasta'] ?? '') ?>">Siguiente</a></li>
        <?php endif; ?>
    </ul>
</nav>

<!-- Modal para confirmar eliminación -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmar Eliminación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>¿Está seguro que desea eliminar la cotización del cliente <strong id="deleteQuotationClient"></strong>?</p>
                <p class="text-danger">Esta acción no se puede deshacer.</p>
            </div>
            <div class="modal-footer">
                <form method="POST" action="<?= url('/cotizaciones/eliminar') ?>">
                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="id" id="deleteQuotationId">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger">Eliminar</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmarEliminar(id, cliente) {
    document.getElementById('deleteQuotationId').value = id;
    document.getElementById('deleteQuotationClient').textContent = cliente;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>