<!DOCTYPE html>
<html>
<head>
    <title>Cotizaciones por Estado/Fecha</title>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .badge { padding: 4px 8px; border-radius: 4px; color: white; }
        .pendiente { background-color: #ffc107; }
        .respondida { background-color: #28a745; }
        .rechazada { background-color: #dc3545; }
    </style>
</head>
<body>
    <h1>Cotizaciones por Estado/Fecha</h1>
    <p><strong>Generado el:</strong> <?= htmlspecialchars($data['generated_at']) ?></p>
    <p><strong>Período:</strong> <?= htmlspecialchars($data['date_from']) ?> a <?= htmlspecialchars($data['date_to']) ?></p>
    
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Cliente</th>
                <th>Estado</th>
                <th>Fecha</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($data['quotations'])): ?>
                <?php foreach ($data['quotations'] as $quotation): ?>
                    <tr>
                        <td><?= $quotation['id_cotizacion'] ?></td>
                        <td><?= htmlspecialchars($quotation['cliente_nombre']) ?></td>
                        <td>
                            <span class="badge <?= $quotation['estado'] ?>">
                                <?= ucfirst(htmlspecialchars($quotation['estado'])) ?>
                            </span>
                        </td>
                        <td><?= date('d/m/Y H:i', strtotime($quotation['fecha'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4">No hay cotizaciones en el período.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>