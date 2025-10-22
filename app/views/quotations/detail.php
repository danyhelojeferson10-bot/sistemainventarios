<?php $title = 'Detalle de Cotización'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<h1 class="mb-4">Cotización #<?= $quotation['id_cotizacion'] ?></h1>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        Información de la Cotización
        <?php if (!empty($quotation['pdf_filename'])): ?>
            <a href="<?= url('/pdf?file=' . urlencode($quotation['pdf_filename'])) ?>" class="btn btn-outline-primary btn-sm" target="_blank">
                <i class="bi bi-file-earmark-pdf me-1"></i>Ver PDF
            </a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <p><strong>Cliente:</strong> <?= htmlspecialchars($quotation['cliente_nombre']) ?></p>
        <p><strong>Tipo de Documento:</strong> <?= htmlspecialchars($quotation['tipo_documento']) ?></p>
        <p><strong>Número de Documento:</strong> <?= htmlspecialchars($quotation['numero_documento']) ?></p>
        <p><strong>Teléfono:</strong> <?= htmlspecialchars($quotation['telefono']) ?></p>
        <p><strong>Correo:</strong> <?= htmlspecialchars($quotation['correo']) ?></p>
        <p><strong>Estado:</strong>
            <span class="badge bg-<?= $quotation['estado'] === 'pendiente' ? 'warning' : ($quotation['estado'] === 'respondida' ? 'success' : 'danger') ?>">
                <?= ucfirst($quotation['estado']) ?>
            </span>
        </p>
        <p><strong>Fecha:</strong> <?= $quotation['fecha_formateada'] ?></p>
        <p><strong>Canal de Envío:</strong> <?= ucfirst($quotation['canal_envio']) ?></p>
        <?php if ($quotation['notas']): ?>
            <p><strong>Notas:</strong> <?= htmlspecialchars($quotation['notas']) ?></p>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">
        Productos Cotizados
    </div>
    <div class="card-body">
        <?php if (!empty($quotation['productos_array'])): ?>
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Nombre del Producto</th>
                        <th class="text-center">Cantidad</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($quotation['productos_array'] as $producto): ?>
                        <tr>
                            <td><?= htmlspecialchars($producto['codigo']) ?></td>
                            <td><?= htmlspecialchars($producto['nombre']) ?></td>
                            <td class="text-center"><?= (int)$producto['cantidad'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div class="mt-3">
                <small class="text-muted">
                    Total de productos diferentes: <?= count($quotation['productos_array']) ?>
                </small>
            </div>
        <?php else: ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                No se encontraron productos en esta cotización.
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Cambiar estado -->
<div class="card">
    <div class="card-header">
        <i class="fas fa-edit"></i> Cambiar Estado
    </div>
    <div class="card-body">
        <form method="POST" action="<?= url('/cotizaciones/cambiar-estado') ?>">
            <input type="hidden" name="_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="id" value="<?= $quotation['id_cotizacion'] ?>">
           
            <div class="mb-3">
                <label class="form-label">Estado</label>
                <select name="estado" class="form-control" required>
                    <option value="pendiente" <?= $quotation['estado'] === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                    <option value="respondida" <?= $quotation['estado'] === 'respondida' ? 'selected' : '' ?>>Respondida</option>
                    <option value="rechazada" <?= $quotation['estado'] === 'rechazada' ? 'selected' : '' ?>>Rechazada</option>
                </select>
            </div>
           
            <div class="mb-3">
                <label class="form-label">Notas</label>
                <textarea name="notas" class="form-control" rows="3" placeholder="Agregar notas sobre el cambio de estado..."><?= htmlspecialchars($quotation['notas'] ?? '') ?></textarea>
            </div>
           
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Actualizar Estado
                </button>
                <a href="<?= url('/cotizaciones') ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver a la Lista
                </a>
            </div>
        </form>
    </div>
</div>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>