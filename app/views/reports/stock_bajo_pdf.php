<!DOCTYPE html>
<html>
<head>
    <title>Productos con Stock Bajo</title>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <h1>Productos con Stock Bajo</h1>
    <p><strong>Generado el:</strong> <?= htmlspecialchars($data['generated_at']) ?></p>
    <p><strong>Período:</strong> <?= htmlspecialchars($data['date_from']) ?> a <?= htmlspecialchars($data['date_to']) ?></p>
    
    <table>
        <thead>
            <tr>
                <th>Código</th>
                <th>Nombre</th>
                <th>Stock</th>
                <th>Categoría</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($data['products'])): ?>
                <?php foreach ($data['products'] as $product): ?>
                    <tr>
                        <td><?= htmlspecialchars($product['codigo']) ?></td>
                        <td><?= htmlspecialchars($product['nombre']) ?></td>
                        <td><?= $product['stock'] ?></td>
                        <td><?= htmlspecialchars($product['nombre_categoria']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4">No hay productos con stock bajo.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>