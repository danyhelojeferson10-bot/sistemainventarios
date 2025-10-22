<?php $title = 'Editar Producto'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<h1 class="mb-4">Editar Producto: <?= Security::escape($product['nombre']) ?></h1>

<?php 
$productModel = new Product();
$currentImageUrl = $productModel->getImageUrl($product);
$hasImage = !empty($product['imagen_principal']);
?>

<form method="POST" action="<?= url('/productos/actualizar') ?>" enctype="multipart/form-data"> <input type="hidden" name="id" value="<?= $product['id_producto'] ?>">
    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
    
    <div class="mb-3">
        <label class="form-label">Código *</label>
        <input type="text" name="codigo" class="form-control" value="<?= $formData['codigo'] ?? $product['codigo'] ?>" required>
        <?php if (isset($errors['codigo'])): ?><small class="text-danger"><?= $errors['codigo'] ?></small><?php endif; ?>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Nombre *</label>
        <input type="text" name="nombre" class="form-control" value="<?= $formData['nombre'] ?? $product['nombre'] ?>" required>
        <?php if (isset($errors['nombre'])): ?><small class="text-danger"><?= $errors['nombre'] ?></small><?php endif; ?>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Descripción</label>
        <textarea name="descripcion" class="form-control" rows="3"><?= $formData['descripcion'] ?? $product['descripcion'] ?></textarea>
    </div>
    
    <!-- Sección de imagen -->
    <div class="mb-3">
        <label class="form-label">Imagen del producto</label>
        
        <?php if ($hasImage): ?>
            <div class="mb-2">
                <img src="<?= $currentImageUrl ?>" alt="Imagen actual" class="img-thumbnail" style="max-width: 200px; max-height: 200px;">
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="eliminar_imagen" id="eliminar_imagen" value="1">
                    <label class="form-check-label" for="eliminar_imagen">
                        Eliminar imagen actual
                    </label>
                </div>
            </div>
        <?php endif; ?>
        
        <input type="file" name="imagen" class="form-control" accept="image/*">
        <small class="form-text text-muted">JPG, PNG, GIF, WEBP (máx 5MB). Deja vacío para mantener la imagen actual.</small>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Stock</label>
        <input type="number" name="stock" class="form-control" value="<?= $formData['stock'] ?? $product['stock'] ?>" min="0">
        <small class="form-text text-muted">El stock normalmente se actualiza desde movimientos de inventario</small>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Stock Mínimo *</label>
        <input type="number" name="stock_minimo" class="form-control" value="<?= $formData['stock_minimo'] ?? $product['stock_minimo'] ?>" min="0" required>
        <?php if (isset($errors['stock_minimo'])): ?><small class="text-danger"><?= $errors['stock_minimo'] ?></small><?php endif; ?>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Categoría *</label>
        <select name="id_categoria" class="form-control" required>
            <option value="">Seleccione</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= $category['id_categoria'] ?>" <?= (($formData['id_categoria'] ?? $product['id_categoria']) == $category['id_categoria']) ? 'selected' : '' ?>>
                    <?= Security::escape($category['nombre_categoria']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['id_categoria'])): ?><small class="text-danger"><?= $errors['id_categoria'] ?></small><?php endif; ?>
    </div>
    
    <div class="d-grid gap-2 d-md-flex justify-content-md-start">
        <a href="<?= url('/productos') ?>" class="btn btn-secondary me-md-2">Cancelar</a>
        <button type="submit" class="btn btn-primary">Actualizar Producto</button>
    </div>
</form>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>