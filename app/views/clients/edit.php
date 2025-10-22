<?php $title = 'Editar Cliente'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<h1 class="mb-4">Editar Cliente</h1>

<form method="POST" action="<?= url('/clientes/editar') ?>">
    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
    <input type="hidden" name="id" value="<?= $formData['id_cliente'] ?>">
    
    <div class="mb-3">
        <label class="form-label">Nombre</label>
        <input type="text" name="nombre" class="form-control" value="<?= $formData['nombre'] ?? '' ?>" required>
        <?php if (isset($errors['nombre'])): ?><small class="text-danger"><?= $errors['nombre'] ?></small><?php endif; ?>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Tipo de Documento</label>
        <select name="tipo_documento" class="form-control" required>
            <option value="DNI" <?= ($formData['tipo_documento'] ?? '') === 'DNI' ? 'selected' : '' ?>>DNI</option>
            <option value="RUC" <?= ($formData['tipo_documento'] ?? '') === 'RUC' ? 'selected' : '' ?>>RUC</option>
        </select>
        <?php if (isset($errors['tipo_documento'])): ?><small class="text-danger"><?= $errors['tipo_documento'] ?></small><?php endif; ?>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Número de Documento</label>
        <input type="text" name="numero_documento" class="form-control" value="<?= $formData['numero_documento'] ?? '' ?>" required>
        <?php if (isset($errors['numero_documento'])): ?><small class="text-danger"><?= $errors['numero_documento'] ?></small><?php endif; ?>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Dirección</label>
        <input type="text" name="direccion" class="form-control" value="<?= $formData['direccion'] ?? '' ?>">
    </div>
    
    <div class="mb-3">
        <label class="form-label">Teléfono</label>
        <input type="text" name="telefono" class="form-control" value="<?= $formData['telefono'] ?? '' ?>" required>
        <?php if (isset($errors['telefono'])): ?><small class="text-danger"><?= $errors['telefono'] ?></small><?php endif; ?>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Correo</label>
        <input type="email" name="correo" class="form-control" value="<?= $formData['correo'] ?? '' ?>">
        <?php if (isset($errors['correo'])): ?><small class="text-danger"><?= $errors['correo'] ?></small><?php endif; ?>
    </div>
    
    <button type="submit" class="btn btn-primary">Actualizar</button>
</form>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>