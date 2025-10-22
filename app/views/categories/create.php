<?php $title = 'Crear Categoría'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<h1 class="mb-4">Crear Categoría</h1>

<form method="POST" action="<?= url('/categorias/crear') ?>">
    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
    
    <div class="mb-3">
        <label class="form-label">Nombre</label>
        <input type="text" name="nombre_categoria" class="form-control" value="<?= $formData['nombre_categoria'] ?? '' ?>" required>
        <?php if (isset($errors['nombre_categoria'])): ?><small class="text-danger"><?= $errors['nombre_categoria'] ?></small><?php endif; ?>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Descripción</label>
        <textarea name="descripcion" class="form-control"><?= $formData['descripcion'] ?? '' ?></textarea>
    </div>
    
    <button type="submit" class="btn btn-primary">Crear</button>
</form>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>