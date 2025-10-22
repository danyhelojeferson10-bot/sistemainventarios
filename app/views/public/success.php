<?php $title = 'Cotización Enviada'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<h1 class="mb-4">Cotización Enviada</h1>

<p>Tu cotización ha sido enviada exitosamente. El administrador te contactará pronto.</p>

<a href="<?= $whatsappUrl ?>" class="btn btn-success" target="_blank">Enviar por WhatsApp al Administrador</a>

<a href="<?= url('/') ?>" class="btn btn-primary">Volver al Catálogo</a>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>