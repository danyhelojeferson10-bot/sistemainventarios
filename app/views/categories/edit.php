<?php $title = 'Editar Categoría'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<h1 class="mb-4">Editar Categoría</h1>

<form method="POST" action="<?= url('/categorias/editar') ?>">
    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
    <input type="hidden" name="id" value="<?= $formData['id_categoria'] ?>">
    
    <div class="mb-3">
        <label class="form-label">Nombre</label>
        <input type="text" name="nombre_categoria" class="form-control" value="<?= $formData['nombre_categoria'] ?? '' ?>" required>
        <?php if (isset($errors['nombre_categoria'])): ?><small class="text-danger"><?= $errors['nombre_categoria'] ?></small><?php endif; ?>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Descripción</label>
        <textarea name="descripcion" class="form-control"><?= $formData['descripcion'] ?? '' ?></textarea>
    </div>
    
    <button type="submit" class="btn btn-primary">Actualizar</button>
</form>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>