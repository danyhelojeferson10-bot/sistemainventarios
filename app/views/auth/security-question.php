<?php $title = 'Configurar Pregunta de Seguridad'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-shield-lock me-2"></i>Configurar Pregunta de Seguridad</h2>
    <a href="<?= url('/dashboard') ?>" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-2"></i>Volver
    </a>
</div>

<?php
$userModel = new User();
$currentUser = $userModel->findById(current_user()['id']);
$hasQuestion = !empty($currentUser['pregunta_seguridad']);
?>

<?php if ($hasQuestion): ?>
    <div class="alert alert-info mb-4">
        <i class="bi bi-info-circle me-2"></i>
        <strong>Pregunta actual:</strong> <?= Security::escape($currentUser['pregunta_seguridad']) ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-pencil-square me-2"></i>
            <?= $hasQuestion ? 'Actualizar' : 'Configurar' ?> Pregunta de Seguridad
        </h5>
    </div>
    <div class="card-body">
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <strong>Importante:</strong> Esta pregunta le permitirá desbloquear su cuenta si se bloquea por intentos fallidos de login. Elija una respuesta que solo usted conozca.
        </div>

        <form method="POST" action="<?= url('/security-question') ?>" id="securityForm">
            <input type="hidden" name="_token" value="<?= csrf_token() ?>">

            <!-- Pregunta -->
            <div class="mb-4">
                <label class="form-label fw-bold">Pregunta de Seguridad</label>
                <select class="form-select mb-3" id="predefinedQuestions">
                    <option value="">-- Seleccione una pregunta o escriba la suya --</option>
                    <option value="¿Cuál es el nombre de tu primera mascota?">¿Cuál es el nombre de tu primera mascota?</option>
                    <option value="¿En qué ciudad naciste?">¿En qué ciudad naciste?</option>
                    <option value="¿Cuál es el nombre de soltera de tu madre?">¿Cuál es el nombre de soltera de tu madre?</option>
                    <option value="¿Cuál fue el nombre de tu escuela primaria?">¿Cuál fue el nombre de tu escuela primaria?</option>
                    <option value="¿Cuál es tu libro favorito?">¿Cuál es tu libro favorito?</option>
                    <option value="¿Cuál es tu película favorita?">¿Cuál es tu película favorita?</option>
                    <option value="¿Cuál es tu comida favorita?">¿Cuál es tu comida favorita?</option>
                    <option value="¿En qué calle viviste de niño/a?">¿En qué calle viviste de niño/a?</option>
                </select>

                <textarea
                    name="question"
                    id="questionInput"
                    class="form-control"
                    rows="2"
                    required
                    placeholder="Escriba su pregunta de seguridad"><?= $hasQuestion ? Security::escape($currentUser['pregunta_seguridad']) : '' ?></textarea>
                <small class="text-muted">Mínimo 10 caracteres</small>
            </div>

            <!-- Respuesta -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <label class="form-label fw-bold">Respuesta</label>
                    <input
                        type="password"
                        name="answer"
                        id="answerInput"
                        class="form-control"
                        required
                        placeholder="Ingrese su respuesta">
                    <small class="text-muted">Mínimo 3 caracteres (distingue mayúsculas)</small>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Confirmar Respuesta</label>
                    <input
                        type="password"
                        name="confirm_answer"
                        id="confirmAnswerInput"
                        class="form-control"
                        required
                        placeholder="Repita su respuesta">
                    <small class="text-muted">Debe coincidir exactamente</small>
                </div>
            </div>

            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" id="showAnswers">
                <label class="form-check-label" for="showAnswers">
                    Mostrar respuestas
                </label>
            </div>

            <div class="d-flex gap-2 justify-content-end">
                <a href="<?= url('/dashboard') ?>" class="btn btn-secondary">
                    <i class="bi bi-x-circle me-2"></i>Cancelar
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-2"></i><?= $hasQuestion ? 'Actualizar' : 'Guardar' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Ayuda -->
<div class="card mt-4">
    <div class="card-header">
        <h6 class="mb-0"><i class="bi bi-question-circle me-2"></i>Preguntas Frecuentes</h6>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <p class="mb-2"><strong>¿Qué pasa si olvido la respuesta?</strong></p>
                <p class="text-muted small mb-3">Deberá contactar a otro administrador para desbloquear su cuenta.</p>
            </div>
            <div class="col-md-6">
                <p class="mb-2"><strong>¿Es segura mi respuesta?</strong></p>
                <p class="text-muted small mb-3">Sí, se guarda encriptada. Nadie puede verla.</p>
            </div>
            <div class="col-md-6">
                <p class="mb-2"><strong>¿Puedo cambiarla después?</strong></p>
                <p class="text-muted small mb-0">Sí, puede actualizarla en cualquier momento.</p>
            </div>
            <div class="col-md-6">
                <p class="mb-2"><strong>¿Cuándo se usa?</strong></p>
                <p class="text-muted small mb-0">Cuando su cuenta se bloquee por intentos fallidos de login.</p>
            </div>
        </div>
    </div>
</div>

<script>
// Autocompletar pregunta
document.getElementById('predefinedQuestions').addEventListener('change', function() {
    if (this.value) {
        document.getElementById('questionInput').value = this.value;
        document.getElementById('questionInput').focus();
    }
});

// Mostrar/ocultar respuestas
document.getElementById('showAnswers').addEventListener('change', function() {
    const type = this.checked ? 'text' : 'password';
    document.getElementById('answerInput').type = type;
    document.getElementById('confirmAnswerInput').type = type;
});

// Validación visual
document.getElementById('confirmAnswerInput').addEventListener('input', function() {
    const answer = document.getElementById('answerInput').value;
    const confirmAnswer = this.value;

    if (confirmAnswer.length > 0) {
        if (answer === confirmAnswer) {
            this.classList.remove('is-invalid');
            this.classList.add('is-valid');
        } else {
            this.classList.remove('is-valid');
            this.classList.add('is-invalid');
        }
    } else {
        this.classList.remove('is-valid', 'is-invalid');
    }
});

// Validación del formulario
document.getElementById('securityForm').addEventListener('submit', function(e) {
    const question = document.getElementById('questionInput').value.trim();
    const answer = document.getElementById('answerInput').value;
    const confirmAnswer = document.getElementById('confirmAnswerInput').value;

    if (question.length < 10) {
        e.preventDefault();
        alert('La pregunta debe tener al menos 10 caracteres.');
        document.getElementById('questionInput').focus();
        return false;
    }

    if (answer.length < 3) {
        e.preventDefault();
        alert('La respuesta debe tener al menos 3 caracteres.');
        document.getElementById('answerInput').focus();
        return false;
    }

    if (answer !== confirmAnswer) {
        e.preventDefault();
        alert('Las respuestas no coinciden. Recuerde que distingue entre mayúsculas y minúsculas.');
        document.getElementById('confirmAnswerInput').focus();
        return false;
    }

    if (!confirm('¿Está seguro de guardar esta configuración? Asegúrese de recordar su respuesta.')) {
        e.preventDefault();
        return false;
    }

    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Guardando...';
});
</script>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>
