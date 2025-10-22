<?php $title = 'Cotización PDF'; ?>
<!DOCTYPE html>
<html>
<head>
    <title>Cotizacion #<?= $quotation['id_cotizacion'] ?></title>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #333; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { color: #007bff; margin-bottom: 10px; }
        .client-info { background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .client-info h3 { margin-top: 0; color: #007bff; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #007bff; color: white; }
        .total { font-weight: bold; font-size: 14px; text-align: right; }
        .footer { margin-top: 30px; text-align: center; font-size: 10px; color: #666; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Sistema de Cotizaciones</h1>
        <p>Cotización #<?= $quotation['id_cotizacion'] ?></p>
        <p>Fecha: <?= date('d/m/Y H:i', strtotime($quotation['fecha'])) ?></p>
    </div>
    
    <div class="client-info">
        <h3>Datos del Cliente</h3>
        <p><strong>Nombre:</strong> <?= htmlspecialchars($client['nombre']) ?></p>
        <p><strong>Documento:</strong> <?= htmlspecialchars($client['tipo_documento']) ?> <?= htmlspecialchars($client['numero_documento']) ?></p>
        <p><strong>Telefono:</strong> <?= htmlspecialchars($client['telefono']) ?></p>
        <?php if (!empty($client['correo'])): ?>
            <p><strong>Correo:</strong> <?= htmlspecialchars($client['correo']) ?></p>
        <?php endif; ?>
        <?php if (!empty($client['direccion'])): ?>
            <p><strong>Direccion:</strong> <?= htmlspecialchars($client['direccion']) ?></p>
        <?php endif; ?>
    </div>
    
    <h3>Productos Solicitados</h3>
    <table>
        <thead>
            <tr>
                <th>Código</th>
                <th>Nombre</th>
                <th>Cantidad</th>
                <th>Stock Disponible</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td><?= htmlspecialchars($product['codigo']) ?></td>
                    <td><?= htmlspecialchars($product['nombre']) ?></td>
                    <td><?= $product['cantidad'] ?></td>
                    <td><?= $product['stock_disponible'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" class="total">Total Items:</td>
                <td colspan="2" class="total"><?= array_sum(array_column($products, 'cantidad')) ?></td>
            </tr>
        </tfoot>
    </table>
    
    <div class="footer">
        <p>Generado automáticamente por el Sistema de Inventarios</p>
        <p>Para más detalles, contactar al administrador.</p>
    </div>
</body>
</html>