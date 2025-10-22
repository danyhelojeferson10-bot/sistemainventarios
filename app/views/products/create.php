<?php $title = 'Crear Producto'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<h1 class="mb-4">Crear Producto</h1>

<form method="POST" action="<?= url('/productos/crear') ?>" enctype="multipart/form-data">
    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
    
    <div class="mb-3">
        <label class="form-label">Código *</label>
        <input type="text" name="codigo" class="form-control" value="<?= $formData['codigo'] ?? '' ?>" required>
        <?php if (isset($errors['codigo'])): ?><small class="text-danger"><?= $errors['codigo'] ?></small><?php endif; ?>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Nombre *</label>
        <input type="text" name="nombre" class="form-control" value="<?= $formData['nombre'] ?? '' ?>" required>
        <?php if (isset($errors['nombre'])): ?><small class="text-danger"><?= $errors['nombre'] ?></small><?php endif; ?>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Descripción</label>
        <textarea name="descripcion" class="form-control" rows="3"><?= $formData['descripcion'] ?? '' ?></textarea>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Imagen del producto</label>
        <input type="file" name="imagen" class="form-control" accept="image/*">
        <small class="form-text text-muted">Formatos: JPG, PNG, GIF, WEBP (máx 5MB)</small>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Stock Inicial *</label>
        <input type="number" name="stock" class="form-control" value="<?= $formData['stock'] ?? 0 ?>" min="0" required>
        <?php if (isset($errors['stock'])): ?><small class="text-danger"><?= $errors['stock'] ?></small><?php endif; ?>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Stock Mínimo *</label>
        <input type="number" name="stock_minimo" class="form-control" value="<?= $formData['stock_minimo'] ?? 0 ?>" min="0" required>
        <?php if (isset($errors['stock_minimo'])): ?><small class="text-danger"><?= $errors['stock_minimo'] ?></small><?php endif; ?>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Categoría *</label>
        <select name="id_categoria" class="form-control" required>
            <option value="">Seleccione</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= $category['id_categoria'] ?>" <?= ($formData['id_categoria'] ?? '') == $category['id_categoria'] ? 'selected' : '' ?>>
                    <?= Security::escape($category['nombre_categoria']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['id_categoria'])): ?><small class="text-danger"><?= $errors['id_categoria'] ?></small><?php endif; ?>
    </div>
    
    <div class="d-grid gap-2 d-md-flex justify-content-md-start">
        <a href="<?= url('/productos') ?>" class="btn btn-secondary me-md-2">Cancelar</a>
        <button type="submit" class="btn btn-primary">Crear Producto</button>
    </div>
</form>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>