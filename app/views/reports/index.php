<?php $title = 'Reportes'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <h1 class="mb-4 text-center">Reportes</h1>

        <div class="card">
            <div class="card-body">
                <form method="POST" action="<?= url('/reportes/generar') ?>">
                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Tipo de Reporte</label>
                        <select name="tipo" class="form-control" required>
                            <?php foreach ($reportTypes as $key => $name): ?>
                                <option value="<?= $key ?>"><?= $name ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Fecha Desde (opcional)</label>
                        <input type="date" name="fecha_desde" class="form-control">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Fecha Hasta (opcional)</label>
                        <input type="date" name="fecha_hasta" class="form-control">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Formato</label>
                        <select name="formato" class="form-control">
                            <option value="pdf">PDF</option>
                            <option value="excel">Excel</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">Generar Reporte</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>