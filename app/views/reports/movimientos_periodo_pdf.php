<!DOCTYPE html>
<html>
<head>
    <title>Movimientos de Inventario en Periodo</title>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <h1>Movimientos de Inventario en Período</h1>
    <p><strong>Generado el:</strong> <?= htmlspecialchars($data['generated_at']) ?></p>
    <p><strong>Período:</strong> <?= htmlspecialchars($data['date_from']) ?> a <?= htmlspecialchars($data['date_to']) ?></p>
    
    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Producto (Código)</th>
                <th>Tipo</th>
                <th>Cantidad</th>
                <th>Usuario</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($data['movements'])): ?>
                <?php foreach ($data['movements'] as $movement): ?>
                    <tr>
                        <td><?= date('d/m/Y H:i', strtotime($movement['fecha_hora'])) ?></td>
                        <td><?= htmlspecialchars($movement['codigo']) ?></td>
                        <td><?= ucfirst(htmlspecialchars($movement['tipo'])) ?></td>
                        <td><?= $movement['cantidad'] ?></td>
                        <td><?= htmlspecialchars($movement['usuario_nombre']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="5">No hay movimientos en el período.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>