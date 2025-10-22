<?php
/**
 * Modelo InventoryMovement
 * Maneja las operaciones relacionadas con movimientos de inventario
 */

class InventoryMovement {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Obtiene todos los movimientos de inventario
     */
    public function getAll($productId = null, $type = null, $dateFrom = null, $dateTo = null, $limit = null, $offset = null) {
        $sql = "SELECT m.*, p.codigo, p.nombre as producto_nombre, u.nombre as usuario_nombre
                FROM movimientos_inventario m
                INNER JOIN productos p ON m.id_producto = p.id_producto
                INNER JOIN usuarios u ON m.id_usuario = u.id_usuario
                WHERE m.estado = 'activo'";
        
        $params = [];
        
        if ($productId) {
            $sql .= " AND m.id_producto = ?";
            $params[] = $productId;
        }
        
        if ($type) {
            $sql .= " AND m.tipo = ?";
            $params[] = $type;
        }
        
        if ($dateFrom) {
            $sql .= " AND DATE(m.fecha_hora) >= ?";
            $params[] = $dateFrom;
        }
        
        if ($dateTo) {
            $sql .= " AND DATE(m.fecha_hora) <= ?";
            $params[] = $dateTo;
        }
        
        $sql .= " ORDER BY m.fecha_hora DESC";
        
        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
            if ($offset) {
                $sql .= " OFFSET " . (int)$offset;
            }
        }
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Cuenta el total de movimientos
     */
    public function count($productId = null, $type = null, $dateFrom = null, $dateTo = null) {
        $sql = "SELECT COUNT(*) FROM movimientos_inventario m WHERE m.estado = 'activo'";
        $params = [];
        
        if ($productId) {
            $sql .= " AND m.id_producto = ?";
            $params[] = $productId;
        }
        
        if ($type) {
            $sql .= " AND m.tipo = ?";
            $params[] = $type;
        }
        
        if ($dateFrom) {
            $sql .= " AND DATE(m.fecha_hora) >= ?";
            $params[] = $dateFrom;
        }
        
        if ($dateTo) {
            $sql .= " AND DATE(m.fecha_hora) <= ?";
            $params[] = $dateTo;
        }
        
        return $this->db->count($sql, $params);
    }
    
    /**
     * Obtiene un movimiento por ID
     */
    public function findById($id) {
        $sql = "SELECT m.*, p.codigo, p.nombre as producto_nombre, u.nombre as usuario_nombre
                FROM movimientos_inventario m
                INNER JOIN productos p ON m.id_producto = p.id_producto
                INNER JOIN usuarios u ON m.id_usuario = u.id_usuario
                WHERE m.id_movimiento = ?";
        
        return $this->db->fetchOne($sql, [$id]);
    }
    
    /**
     * Crea un movimiento de inventario
     */
    public function create($data) {
        error_log('InventoryMovement@create - INICIO');
        error_log('InventoryMovement@create - Datos recibidos: ' . print_r($data, true));

        // Iniciar transacción
        error_log('InventoryMovement@create - Iniciando transacción...');
        $this->db->beginTransaction();
        error_log('InventoryMovement@create - Transacción iniciada');

        try {
            // Obtener el producto actual
            error_log('InventoryMovement@create - Obteniendo producto ID: ' . $data['id_producto']);
            $product = new Product();
            $currentProduct = $product->findById($data['id_producto']);
            error_log('InventoryMovement@create - Producto obtenido: ' . print_r($currentProduct, true));

            if (!$currentProduct) {
                error_log('InventoryMovement@create - ERROR: Producto no encontrado');
                throw new Exception('Producto no encontrado');
            }

            $currentStock = $currentProduct['stock'];
            $quantity = (int)$data['cantidad'];
            $type = $data['tipo'];
            error_log("InventoryMovement@create - Stock actual: $currentStock, Cantidad: $quantity, Tipo: $type");

            // Calcular nuevo stock
            if ($type === 'entrada') {
                $newStock = $currentStock + $quantity;
            } else { // salida
                $newStock = $currentStock - $quantity;

                // Validar que no sea negativo
                if ($newStock < 0) {
                    error_log('InventoryMovement@create - ERROR: Stock insuficiente');
                    throw new Exception('No hay suficiente stock disponible');
                }
            }
            error_log("InventoryMovement@create - Nuevo stock calculado: $newStock");

            // Crear el movimiento
            $movementData = [
                'id_producto' => $data['id_producto'],
                'id_usuario' => $data['id_usuario'],
                'tipo' => $type,
                'cantidad' => $quantity,
                'justificacion' => $data['justificacion'] ?? null
            ];
            error_log('InventoryMovement@create - Datos del movimiento: ' . print_r($movementData, true));

            error_log('InventoryMovement@create - Insertando movimiento...');
            $insertResult = $this->db->insert('movimientos_inventario', $movementData);
            error_log('InventoryMovement@create - Resultado insert: ' . ($insertResult ? 'TRUE' : 'FALSE'));

            if (!$insertResult) {
                error_log('InventoryMovement@create - ERROR: Falló insert del movimiento');
                throw new Exception('Error al crear el movimiento');
            }

            $movementId = $this->db->lastInsertId();
            error_log("InventoryMovement@create - Movimiento creado con ID: $movementId");

            // Actualizar stock del producto
            error_log("InventoryMovement@create - Actualizando stock del producto a $newStock...");
            $updateResult = $product->updateStock($data['id_producto'], $newStock);
            error_log('InventoryMovement@create - Resultado updateStock: ' . ($updateResult ? 'TRUE' : 'FALSE'));

            if (!$updateResult) {
                error_log('InventoryMovement@create - ERROR: Falló actualización de stock');
                throw new Exception('Error al actualizar el stock');
            }

            // Confirmar transacción
            error_log('InventoryMovement@create - Haciendo COMMIT de la transacción...');
            $this->db->commit();
            error_log('InventoryMovement@create - COMMIT exitoso');

            // Registrar en auditoría
            error_log('InventoryMovement@create - Registrando auditoría...');
            try {
                Security::logAudit(
                    current_user()['id'],
                    'CREATE',
                    'movimientos_inventario',
                    $movementId,
                    null,
                    array_merge($movementData, [
                        'stock_anterior' => $currentStock,
                        'stock_nuevo' => $newStock
                    ])
                );
                error_log('InventoryMovement@create - Auditoría registrada');
            } catch (Exception $e) {
                error_log('InventoryMovement@create - Error en auditoría (no crítico): ' . $e->getMessage());
            }

            error_log("InventoryMovement@create - FIN EXITOSO - Retornando ID: $movementId");
            return $movementId;

        } catch (Exception $e) {
            error_log('InventoryMovement@create - EXCEPCIÓN CAPTURADA: ' . $e->getMessage());
            error_log('InventoryMovement@create - Haciendo ROLLBACK...');
            $this->db->rollback();
            error_log('InventoryMovement@create - ROLLBACK completado');
            throw $e;
        }
    }
    
    /**
     * Anula un movimiento de inventario
     */
    public function cancel($id, $reason = null) {
        // Iniciar transacción
        $this->db->beginTransaction();
        
        try {
            // Obtener el movimiento actual
            $movement = $this->findById($id);
            if (!$movement || $movement['estado'] !== 'activo') {
                throw new Exception('Movimiento no válido para anular');
            }
            
            // Obtener producto actual
            $product = new Product();
            $currentProduct = $product->findById($movement['id_producto']);
            $currentStock = $currentProduct['stock'];
            
            // Calcular stock después de anular (operación inversa)
            if ($movement['tipo'] === 'entrada') {
                $newStock = $currentStock - $movement['cantidad'];
            } else { // era salida
                $newStock = $currentStock + $movement['cantidad'];
            }
            
            // Validar que no sea negativo
            if ($newStock < 0) {
                throw new Exception('No se puede anular: resultaría en stock negativo');
            }
            
            // Marcar movimiento como anulado
            $updateData = [
                'estado' => 'anulado',
                'justificacion' => ($movement['justificacion'] ? $movement['justificacion'] . ' | ' : '') . 
                                  'ANULADO: ' . ($reason ?? 'Sin especificar')
            ];
            
            if (!$this->db->update('movimientos_inventario', $updateData, 'id_movimiento = ?', [$id])) {
                throw new Exception('Error al anular el movimiento');
            }
            
            // Actualizar stock del producto
            if (!$product->updateStock($movement['id_producto'], $newStock)) {
                throw new Exception('Error al actualizar el stock');
            }
            
            // Confirmar transacción
            $this->db->commit();
            
            // Registrar en auditoría
            Security::logAudit(
                current_user()['id'],
                'CANCEL',
                'movimientos_inventario',
                $id,
                $movement,
                array_merge($updateData, [
                    'stock_anterior' => $currentStock,
                    'stock_nuevo' => $newStock
                ])
            );
            
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Obtiene movimientos de un producto específico
     */
    public function getByProduct($productId, $limit = 20) {
        $sql = "SELECT m.*, u.nombre as usuario_nombre
                FROM movimientos_inventario m
                INNER JOIN usuarios u ON m.id_usuario = u.id_usuario
                WHERE m.id_producto = ? AND m.estado = 'activo'
                ORDER BY m.fecha_hora DESC
                LIMIT ?";
        
        return $this->db->fetchAll($sql, [$productId, $limit]);
    }
    
    /**
     * Obtiene resumen de movimientos por periodo
     */
    public function getSummaryByPeriod($dateFrom, $dateTo) {
        $sql = "SELECT 
                    tipo,
                    COUNT(*) as total_movimientos,
                    SUM(cantidad) as cantidad_total,
                    COUNT(DISTINCT id_producto) as productos_afectados
                FROM movimientos_inventario 
                WHERE estado = 'activo' 
                AND DATE(fecha_hora) BETWEEN ? AND ?
                GROUP BY tipo";
        
        return $this->db->fetchAll($sql, [$dateFrom, $dateTo]);
    }
    
    /**
     * Obtiene productos con más movimientos
     */
    public function getMostMovedProducts($dateFrom = null, $dateTo = null, $limit = 10) {
        $sql = "SELECT p.codigo, p.nombre, 
                       COUNT(m.id_movimiento) as total_movimientos,
                       SUM(CASE WHEN m.tipo = 'entrada' THEN m.cantidad ELSE 0 END) as entradas,
                       SUM(CASE WHEN m.tipo = 'salida' THEN m.cantidad ELSE 0 END) as salidas
                FROM productos p
                INNER JOIN movimientos_inventario m ON p.id_producto = m.id_producto
                WHERE m.estado = 'activo'";
        
        $params = [];
        
        if ($dateFrom) {
            $sql .= " AND DATE(m.fecha_hora) >= ?";
            $params[] = $dateFrom;
        }
        
        if ($dateTo) {
            $sql .= " AND DATE(m.fecha_hora) <= ?";
            $params[] = $dateTo;
        }
        
        $sql .= " GROUP BY p.id_producto 
                  ORDER BY total_movimientos DESC 
                  LIMIT ?";
        
        $params[] = $limit;
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Obtiene estadísticas de movimientos
     */
    public function getStats($dateFrom = null, $dateTo = null) {
        $stats = [];
        $params = [];
        $dateCondition = "";
        
        if ($dateFrom && $dateTo) {
            $dateCondition = " AND DATE(fecha_hora) BETWEEN ? AND ?";
            $params = [$dateFrom, $dateTo];
        }
        
        // Total de movimientos
        $stats['total'] = $this->db->count(
            "SELECT COUNT(*) FROM movimientos_inventario WHERE estado = 'activo'" . $dateCondition,
            $params
        );
        
        // Entradas y salidas
        $stats['entradas'] = $this->db->count(
            "SELECT COUNT(*) FROM movimientos_inventario WHERE estado = 'activo' AND tipo = 'entrada'" . $dateCondition,
            $params
        );
        
        $stats['salidas'] = $this->db->count(
            "SELECT COUNT(*) FROM movimientos_inventario WHERE estado = 'activo' AND tipo = 'salida'" . $dateCondition,
            $params
        );
        
        // Cantidad total movida
        $stats['cantidad_entradas'] = $this->db->count(
            "SELECT COALESCE(SUM(cantidad), 0) FROM movimientos_inventario WHERE estado = 'activo' AND tipo = 'entrada'" . $dateCondition,
            $params
        );
        
        $stats['cantidad_salidas'] = $this->db->count(
            "SELECT COALESCE(SUM(cantidad), 0) FROM movimientos_inventario WHERE estado = 'activo' AND tipo = 'salida'" . $dateCondition,
            $params
        );
        
        // Últimos movimientos
        $stats['ultimos_movimientos'] = $this->db->fetchAll(
            "SELECT m.tipo, m.cantidad, p.codigo, p.nombre, m.fecha_hora
             FROM movimientos_inventario m
             INNER JOIN productos p ON m.id_producto = p.id_producto
             WHERE m.estado = 'activo'" . $dateCondition . "
             ORDER BY m.fecha_hora DESC 
             LIMIT 5",
            $params
        );
        
        return $stats;
    }
    
    /**
     * Verifica la consistencia del inventario
     */
    public function checkInventoryConsistency() {
        $sql = "SELECT p.id_producto, p.codigo, p.nombre, p.stock as stock_sistema,
                       COALESCE(SUM(CASE WHEN m.tipo = 'entrada' THEN m.cantidad ELSE -m.cantidad END), 0) as stock_calculado
                FROM productos p
                LEFT JOIN movimientos_inventario m ON p.id_producto = m.id_producto AND m.estado = 'activo'
                GROUP BY p.id_producto
                HAVING stock_sistema != stock_calculado";
        
        return $this->db->fetchAll($sql);
    }
}