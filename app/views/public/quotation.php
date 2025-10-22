<?php $title = 'Cotizar Productos'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<div class="container-fluid p-4">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white d-flex align-items-center">
                    <i class="bi bi-cart-check me-2 fs-4"></i>
                    <h2 class="mb-0 fs-4">Cotizar Productos</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="<?= url('/cotizar') ?>" id="quotationForm" class="needs-validation" novalidate>
                        <input type="hidden" name="_token" value="<?= csrf_token() ?>">

                        <!-- Datos del cliente -->
                        <h4 class="mb-4 mt-2 text-primary">
                            <i class="bi bi-person-badge me-2"></i>Datos del Cliente
                        </h4>
                        
                        <!-- Tipo y Número de Documento -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="tipo_documento" class="form-label">Tipo de Documento <span class="text-danger">*</span></label>
                                <select name="tipo_documento" id="tipo_documento" class="form-select" required>
                                    <option value="" disabled <?= empty($formData['tipo_documento']) ? 'selected' : '' ?>>Seleccione...</option>
                                    <option value="DNI" <?= ($formData['tipo_documento'] ?? '') === 'DNI' ? 'selected' : '' ?>>DNI</option>
                                    <option value="RUC" <?= ($formData['tipo_documento'] ?? '') === 'RUC' ? 'selected' : '' ?>>RUC</option>
                                </select>
                                <div class="invalid-feedback">Seleccione el tipo de documento.</div>
                                <?php if (isset($errors['tipo_documento'])): ?>
                                    <div class="text-danger small"><?= Security::escape($errors['tipo_documento']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="numero_documento" class="form-label">Número de Documento <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="text" name="numero_documento" id="numero_documento" class="form-control"
                                           value="<?= Security::escape($formData['numero_documento'] ?? '') ?>"
                                           pattern="\d*" maxlength="11" required>
                                    <button type="button" id="retry-btn" class="btn btn-outline-secondary d-none" title="Reintentar consulta">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </button>
                                </div>
                                <div id="document-feedback" class="small mt-1"></div>
                                <div class="invalid-feedback">Ingrese un número de documento válido.</div>
                                <?php if (isset($errors['numero_documento'])): ?>
                                    <div class="text-danger small"><?= Security::escape($errors['numero_documento']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Nombre Autocompletado -->
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="nombre" class="form-label">Nombre <span class="text-danger">*</span></label>
                                <input type="text" name="nombre" id="nombre" class="form-control"
                                       value="<?= Security::escape($formData['nombre'] ?? '') ?>" required>
                                <div class="invalid-feedback">El nombre es obligatorio.</div>
                                <?php if (isset($errors['nombre'])): ?>
                                    <div class="text-danger small"><?= Security::escape($errors['nombre']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Teléfono y Correo -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="telefono" class="form-label">Teléfono <span class="text-danger">*</span></label>
                                <input type="text" name="telefono" id="telefono" class="form-control"
                                       value="<?= Security::escape($formData['telefono'] ?? '') ?>"
                                       pattern="\d{9}" required>
                                <div class="invalid-feedback">Ingrese un número válido (9 dígitos).</div>
                                <?php if (isset($errors['telefono'])): ?>
                                    <div class="text-danger small"><?= Security::escape($errors['telefono']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="correo" class="form-label">Correo (opcional)</label>
                                <input type="email" name="correo" id="correo" class="form-control"
                                       value="<?= Security::escape($formData['correo'] ?? '') ?>">
                                <div class="invalid-feedback">Ingrese un correo válido.</div>
                                <?php if (isset($errors['correo'])): ?>
                                    <div class="text-danger small"><?= Security::escape($errors['correo']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Dirección -->
                        <div class="row">
                            <div class="col-md-12 mb-4">
                                <label for="direccion" class="form-label">Dirección (opcional)</label>
                                <input type="text" name="direccion" id="direccion" class="form-control"
                                       value="<?= Security::escape($formData['direccion'] ?? '') ?>">
                                <?php if (isset($errors['direccion'])): ?>
                                    <div class="text-danger small"><?= Security::escape($errors['direccion']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Productos -->
                        <h4 class="mb-4 text-primary"><i class="bi bi-box-seam me-2"></i>Productos Seleccionados</h4>
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Código</th>
                                        <th>Nombre</th>
                                        <th>Cantidad</th>
                                        <th>Stock Disponible</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($validatedProducts as $product): ?>
                                        <tr>
                                            <td><code><?= Security::escape($product['codigo']) ?></code></td>
                                            <td><?= Security::escape($product['nombre']) ?></td>
                                            <td><?= Security::escape($product['cantidad']) ?></td>
                                            <td>
                                                <span class="badge bg-<?= $product['stock_disponible'] > 10 ? 'success' : ($product['stock_disponible'] > 0 ? 'warning' : 'danger') ?>">
                                                    <?= Security::escape($product['stock_disponible']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="2" class="text-end"><strong>Total items:</strong></td>
                                        <td><strong><?= array_sum(array_column($validatedProducts, 'cantidad')) ?></strong></td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <!-- Botones -->
                        <div class="d-flex justify-content-between mt-4">
                            <a href="<?= url('/') ?>" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-2"></i>Volver al Catálogo
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-whatsapp me-2"></i>Enviar Cotización
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    const form = document.getElementById('quotationForm');
    const tipoSelect = document.getElementById('tipo_documento');
    const numeroInput = document.getElementById('numero_documento');
    const nombreInput = document.getElementById('nombre');
    const retryBtn = document.getElementById('retry-btn');

    // Validación Bootstrap
    form.addEventListener('submit', function (event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        form.classList.add('was-validated');
    }, false);

    // Reset de campos cuando cambia el tipo de documento
    tipoSelect.addEventListener('change', function () {
        numeroInput.value = '';
        nombreInput.value = '';
        nombreInput.readOnly = false;
        retryBtn.classList.add('d-none');
        clearFeedback();
    });

    // Consultar API
    function consultDocument() {
        const tipo = tipoSelect.value;
        const numero = numeroInput.value.trim();

        if (!tipo || !numero || !/^\d+$/.test(numero)) {
            clearFeedback();
            return;
        }

        const expectedLength = tipo === 'DNI' ? 8 : 11;
        if (numero.length !== expectedLength) {
            showFeedback(`El ${tipo} debe tener ${expectedLength} dígitos.`, 'danger');
            retryBtn.classList.add('d-none');
            return;
        }

        showFeedback('Consultando datos...', 'info');
        numeroInput.disabled = true;
        retryBtn.classList.add('d-none');

        fetch(`/consult-document?tipo=${tipo}&numero=${numero}`)
            .then(res => {
                if (!res.ok) throw new Error(`Error HTTP ${res.status}`);
                return res.json();
            })
            .then(data => {
                if (data.success && data.nombre) {
                    // Si encuentra datos, llena y bloquea el campo
                    nombreInput.value = data.nombre;
                    nombreInput.readOnly = true;
                    showFeedback(`Datos cargados: ${data.nombre}`, 'success');
                    retryBtn.classList.add('d-none');
                } else {
                    // Si no encuentra, deja el campo editable
                    nombreInput.value = '';
                    nombreInput.readOnly = false;
                    showFeedback('No se encontraron datos. Ingrese el nombre manualmente.', 'warning');
                    retryBtn.classList.remove('d-none');
                }
            })
            .catch(err => {
                console.error('Error:', err);
                nombreInput.value = '';
                nombreInput.readOnly = false;
                retryBtn.classList.remove('d-none');
                showFeedback('Error al consultar la API. Intenta de nuevo.', 'danger');
            })
            .finally(() => {
                numeroInput.disabled = false;
            });
    }

    numeroInput.addEventListener('blur', consultDocument);
    retryBtn.addEventListener('click', consultDocument);

    function showFeedback(message, type) {
        const feedback = document.getElementById('document-feedback');
        feedback.textContent = message;
        feedback.className = `small mt-1 text-${type}`;
    }

    function clearFeedback() {
        const feedback = document.getElementById('document-feedback');
        feedback.textContent = '';
        feedback.className = 'small mt-1';
    }
})();
</script>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>
