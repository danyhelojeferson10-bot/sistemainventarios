<?php
/**
 * Modelo Quotation
 * Maneja las operaciones relacionadas con cotizaciones
 */

class Quotation {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Obtiene todas las cotizaciones
     */
    public function getAll($status = null, $dateFrom = null, $dateTo = null, $clientId = null, $limit = null, $offset = null) {
        $sql = "SELECT cot.*, c.nombre as cliente_nombre, c.numero_documento, c.telefono,
                       DATE_FORMAT(cot.fecha, '%d/%m/%Y %H:%i') as fecha_formateada
                FROM cotizaciones cot
                INNER JOIN clientes c ON cot.id_cliente = c.id_cliente
                WHERE 1=1";
        
        $params = [];
        
        if ($status) {
            $sql .= " AND cot.estado = ?";
            $params[] = $status;
        }
        
        if ($dateFrom) {
            $sql .= " AND DATE(cot.fecha) >= ?";
            $params[] = $dateFrom;
        }
        
        if ($dateTo) {
            $sql .= " AND DATE(cot.fecha) <= ?";
            $params[] = $dateTo;
        }
        
        if ($clientId) {
            $sql .= " AND cot.id_cliente = ?";
            $params[] = $clientId;
        }
        
        $sql .= " ORDER BY cot.fecha DESC";
        
        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
            if ($offset) {
                $sql .= " OFFSET " . (int)$offset;
            }
        }
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Cuenta el total de cotizaciones
     */
    public function count($status = null, $dateFrom = null, $dateTo = null, $clientId = null) {
        $sql = "SELECT COUNT(*) FROM cotizaciones cot WHERE 1=1";
        $params = [];
        
        if ($status) {
            $sql .= " AND cot.estado = ?";
            $params[] = $status;
        }
        
        if ($dateFrom) {
            $sql .= " AND DATE(cot.fecha) >= ?";
            $params[] = $dateFrom;
        }
        
        if ($dateTo) {
            $sql .= " AND DATE(cot.fecha) <= ?";
            $params[] = $dateTo;
        }
        
        if ($clientId) {
            $sql .= " AND cot.id_cliente = ?";
            $params[] = $clientId;
        }
        
        return $this->db->count($sql, $params);
    }
    
    /**
     * Obtiene una cotización por ID
     */
    public function findById($id) {
        $sql = "SELECT cot.*, c.nombre as cliente_nombre, c.tipo_documento, c.numero_documento, 
                       c.direccion, c.telefono, c.correo,
                       DATE_FORMAT(cot.fecha, '%d/%m/%Y %H:%i') as fecha_formateada
                FROM cotizaciones cot
                INNER JOIN clientes c ON cot.id_cliente = c.id_cliente
                WHERE cot.id_cotizacion = ?";
        
        $quotation = $this->db->fetchOne($sql, [$id]);
        
        if ($quotation) {
            // Decodificar productos JSON
            $quotation['productos_array'] = json_decode($quotation['productos'], true) ?? [];
        }
        
        return $quotation;
    }
    
    /**
     * Crea una nueva cotización
     */
    public function create($clientId, $products, $channel = 'whatsapp', $notes = null) {
        // Validar y procesar productos
        $processedProducts = [];
        foreach ($products as $product) {
            $processedProducts[] = [
                'codigo' => $product['codigo'],
                'nombre' => $product['nombre'],
                'cantidad' => (int)$product['cantidad']
            ];
        }
        
        $quotationData = [
            'id_cliente' => $clientId,
            'productos' => json_encode($processedProducts),
            'estado' => 'pendiente',
            'canal_envio' => $channel,
            'notas' => $notes,
            'pdf_filename' => null
        ];
        
        if ($this->db->insert('cotizaciones', $quotationData)) {
            $quotationId = $this->db->lastInsertId();
            
            // Registrar en auditoría
            Security::logAudit(
                current_user()['id'] ?? null,
                'CREATE',
                'cotizaciones',
                $quotationId,
                null,
                $quotationData
            );
            
            return $quotationId;
        }
        
        return false;
    }
    
    /**
     * Actualiza el estado de una cotización
     */
    public function updateStatus($id, $status, $notes = null) {
        // Obtener datos actuales para auditoría
        $oldData = $this->findById($id);
        
        $updateData = ['estado' => $status];
        
        if ($notes !== null) {
            $updateData['notas'] = $notes;
        }
        
        if ($this->db->update('cotizaciones', $updateData, 'id_cotizacion = ?', [$id])) {
            // Registrar en auditoría
            Security::logAudit(
                current_user()['id'],
                'UPDATE_STATUS',
                'cotizaciones',
                $id,
                $oldData,
                $updateData
            );
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Actualiza la ruta del PDF de una cotización
     */
    public function updatePdfPath($id, $filename) {
        $updateData = ['pdf_filename' => $filename];
        
        if ($this->db->update('cotizaciones', $updateData, 'id_cotizacion = ?', [$id])) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Obtiene cotizaciones recientes
     */
    public function getRecent($limit = 10) {
        $sql = "SELECT cot.*, c.nombre as cliente_nombre, c.telefono,
                       DATE_FORMAT(cot.fecha, '%d/%m/%Y %H:%i') as fecha_formateada
                FROM cotizaciones cot
                INNER JOIN clientes c ON cot.id_cliente = c.id_cliente
                ORDER BY cot.fecha DESC
                LIMIT ?";
        
        return $this->db->fetchAll($sql, [$limit]);
    }
    
    /**
     * Obtiene cotizaciones pendientes
     */
    public function getPending($limit = null) {
        $sql = "SELECT cot.*, c.nombre as cliente_nombre, c.telefono,
                       DATE_FORMAT(cot.fecha, '%d/%m/%Y %H:%i') as fecha_formateada
                FROM cotizaciones cot
                INNER JOIN clientes c ON cot.id_cliente = c.id_cliente
                WHERE cot.estado = 'pendiente'
                ORDER BY cot.fecha ASC";
        
        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
        }
        
        return $this->db->fetchAll($sql);
    }
    
    /**
     * Obtiene estadísticas de cotizaciones
     */
    public function getStats($dateFrom = null, $dateTo = null) {
        $stats = [];
        $params = [];
        $dateCondition = "";
        
        if ($dateFrom && $dateTo) {
            $dateCondition = " AND DATE(fecha) BETWEEN ? AND ?";
            $params = [$dateFrom, $dateTo];
        }
        
        // Total de cotizaciones
        $stats['total'] = $this->db->count(
            "SELECT COUNT(*) FROM cotizaciones WHERE 1=1" . $dateCondition,
            $params
        );
        
        // Por estado
        $stats['pendientes'] = $this->db->count(
            "SELECT COUNT(*) FROM cotizaciones WHERE estado = 'pendiente'" . $dateCondition,
            $params
        );
        
        $stats['respondidas'] = $this->db->count(
            "SELECT COUNT(*) FROM cotizaciones WHERE estado = 'respondida'" . $dateCondition,
            $params
        );
        
        $stats['rechazadas'] = $this->db->count(
            "SELECT COUNT(*) FROM cotizaciones WHERE estado = 'rechazada'" . $dateCondition,
            $params
        );
        
        // Por canal
        $stats['por_canal'] = $this->db->fetchAll(
            "SELECT canal_envio, COUNT(*) as total FROM cotizaciones WHERE 1=1" . $dateCondition . " GROUP BY canal_envio",
            $params
        );
        
        // Cotizaciones de hoy
        $stats['hoy'] = $this->db->count(
            "SELECT COUNT(*) FROM cotizaciones WHERE DATE(fecha) = CURDATE()"
        );
        
        // Cotizaciones esta semana
        $stats['esta_semana'] = $this->db->count(
            "SELECT COUNT(*) FROM cotizaciones WHERE WEEK(fecha) = WEEK(NOW()) AND YEAR(fecha) = YEAR(NOW())"
        );
        
        // Cotizaciones este mes
        $stats['este_mes'] = $this->db->count(
            "SELECT COUNT(*) FROM cotizaciones WHERE MONTH(fecha) = MONTH(NOW()) AND YEAR(fecha) = YEAR(NOW())"
        );
        
        return $stats;
    }
    
    /**
     * Obtiene productos más cotizados
     */
    public function getMostQuotedProducts($dateFrom = null, $dateTo = null, $limit = 10) {
        // Esta consulta es compleja porque los productos están en JSON
        // Por simplicidad, haremos un procesamiento en PHP
        
        $sql = "SELECT productos FROM cotizaciones WHERE 1=1";
        $params = [];
        
        if ($dateFrom && $dateTo) {
            $sql .= " AND DATE(fecha) BETWEEN ? AND ?";
            $params = [$dateFrom, $dateTo];
        }
        
        $quotations = $this->db->fetchAll($sql, $params);
        
        $productCount = [];
        
        foreach ($quotations as $quotation) {
            $products = json_decode($quotation['productos'], true) ?? [];
            
            foreach ($products as $product) {
                $key = $product['codigo'];
                if (!isset($productCount[$key])) {
                    $productCount[$key] = [
                        'codigo' => $product['codigo'],
                        'nombre' => $product['nombre'],
                        'veces_cotizado' => 0,
                        'cantidad_total' => 0
                    ];
                }
                $productCount[$key]['veces_cotizado']++;
                $productCount[$key]['cantidad_total'] += $product['cantidad'];
            }
        }
        
        // Ordenar por veces cotizado
        uasort($productCount, function($a, $b) {
            return $b['veces_cotizado'] - $a['veces_cotizado'];
        });
        
        return array_slice(array_values($productCount), 0, $limit);
    }
    
    /**
     * Obtiene resumen mensual de cotizaciones
     */
    public function getMonthlySummary($year = null) {
        if (!$year) {
            $year = date('Y');
        }
        
        $sql = "SELECT 
                    MONTH(fecha) as mes,
                    MONTHNAME(fecha) as nombre_mes,
                    COUNT(*) as total,
                    SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
                    SUM(CASE WHEN estado = 'respondida' THEN 1 ELSE 0 END) as respondidas,
                    SUM(CASE WHEN estado = 'rechazada' THEN 1 ELSE 0 END) as rechazadas
                FROM cotizaciones 
                WHERE YEAR(fecha) = ?
                GROUP BY MONTH(fecha)
                ORDER BY MONTH(fecha)";
        
        return $this->db->fetchAll($sql, [$year]);
    }
    
    /**
     * Busca cotizaciones por cliente o ID
     */
    public function search($term, $limit = 20) {
        $sql = "SELECT cot.*, c.nombre as cliente_nombre, c.numero_documento,
                       DATE_FORMAT(cot.fecha, '%d/%m/%Y %H:%i') as fecha_formateada
                FROM cotizaciones cot
                INNER JOIN clientes c ON cot.id_cliente = c.id_cliente
                WHERE cot.id_cotizacion LIKE ? 
                   OR c.nombre LIKE ? 
                   OR c.numero_documento LIKE ?
                ORDER BY cot.fecha DESC
                LIMIT ?";
        
        $searchTerm = "%{$term}%";
        return $this->db->fetchAll($sql, [$searchTerm, $searchTerm, $searchTerm, $limit]);
    }
    
    /**
     * Obtiene cotizaciones para exportar
     */
    public function getForExport($filters = []) {
        $sql = "SELECT cot.id_cotizacion, cot.fecha, cot.estado, cot.canal_envio,
                       c.nombre as cliente_nombre, c.tipo_documento, c.numero_documento,
                       c.telefono, c.correo, cot.productos
                FROM cotizaciones cot
                INNER JOIN clientes c ON cot.id_cliente = c.id_cliente
                WHERE 1=1";
        
        $params = [];
        
        if (!empty($filters['estado'])) {
            $sql .= " AND cot.estado = ?";
            $params[] = $filters['estado'];
        }
        
        if (!empty($filters['fecha_desde'])) {
            $sql .= " AND DATE(cot.fecha) >= ?";
            $params[] = $filters['fecha_desde'];
        }
        
        if (!empty($filters['fecha_hasta'])) {
            $sql .= " AND DATE(cot.fecha) <= ?";
            $params[] = $filters['fecha_hasta'];
        }
        
        $sql .= " ORDER BY cot.fecha DESC";
        
        $quotations = $this->db->fetchAll($sql, $params);
        
        // Procesar productos JSON para la exportación
        foreach ($quotations as &$quotation) {
            $products = json_decode($quotation['productos'], true) ?? [];
            $productList = [];
            foreach ($products as $product) {
                $productList[] = "{$product['codigo']} - {$product['nombre']} (Cant: {$product['cantidad']})";
            }
            $quotation['productos_texto'] = implode('; ', $productList);
        }
        
        return $quotations;
    }
    
    /**
     * Elimina una cotización específica
     */
    public function delete($id) {
        // Obtener datos para auditoría
        $oldData = $this->findById($id);

        if ($this->db->delete('cotizaciones', 'id_cotizacion = ?', [$id])) {
            // Registrar en auditoría
            Security::logAudit(
                current_user()['id'],
                'DELETE',
                'cotizaciones',
                $id,
                $oldData,
                null
            );

            return true;
        }

        return false;
    }

    /**
     * Elimina cotizaciones antiguas (limpieza de datos)
     */
    public function deleteOld($days = 365) {
        $cutoffDate = date('Y-m-d', strtotime("-{$days} days"));

        $sql = "DELETE FROM cotizaciones WHERE DATE(fecha) < ? AND estado IN ('respondida', 'rechazada')";

        return $this->db->execute($sql, [$cutoffDate]);
    }
}