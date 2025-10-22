<?php $title = 'Registrar Movimiento'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<h1 class="mb-4">Registrar Movimiento</h1>

<form method="POST" action="<?= url('/inventario/movimiento') ?>">
    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
    
    <div class="mb-3">
        <label class="form-label">Producto</label>
        <select name="id_producto" class="form-control" required>
            <option value="">Seleccione</option>
            <?php foreach ($products as $product): ?>
                <option value="<?= $product['id_producto'] ?>" <?= ($formData['id_producto'] ?? '') == $product['id_producto'] ? 'selected' : '' ?>>
                    <?= $product['codigo'] ?> - <?= $product['nombre'] ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Tipo</label>
        <select name="tipo" class="form-control" required>
            <option value="entrada">Entrada</option>
            <option value="salida">Salida</option>
        </select>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Cantidad</label>
        <input type="number" name="cantidad" class="form-control" min="1" required>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Justificación</label>
        <textarea name="justificacion" class="form-control"></textarea>
    </div>
    
    <button type="submit" class="btn btn-primary">Registrar</button>
</form>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>