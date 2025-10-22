<?php
/**
 * Modelo Client
 * Maneja las operaciones relacionadas con clientes
 */

class Client {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Obtiene todos los clientes
     */
    public function getAll($search = null, $limit = null, $offset = null) {
        $sql = "SELECT c.*, 
                       COUNT(cot.id_cotizacion) as total_cotizaciones
                FROM clientes c 
                LEFT JOIN cotizaciones cot ON c.id_cliente = cot.id_cliente
                WHERE 1=1";
        
        $params = [];
        
        if ($search) {
            $sql .= " AND (c.nombre LIKE ? OR c.numero_documento LIKE ? OR c.telefono LIKE ? OR c.correo LIKE ?)";
            $searchTerm = "%{$search}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        $sql .= " GROUP BY c.id_cliente ORDER BY c.nombre";
        
        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
            if ($offset) {
                $sql .= " OFFSET " . (int)$offset;
            }
        }
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Cuenta el total de clientes
     */
    public function count($search = null) {
        $sql = "SELECT COUNT(*) FROM clientes WHERE 1=1";
        $params = [];
        
        if ($search) {
            $sql .= " AND (nombre LIKE ? OR numero_documento LIKE ? OR telefono LIKE ? OR correo LIKE ?)";
            $searchTerm = "%{$search}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        return $this->db->count($sql, $params);
    }
    
    /**
     * Obtiene un cliente por ID
     */
    public function findById($id) {
        $sql = "SELECT c.*, 
                       COUNT(cot.id_cotizacion) as total_cotizaciones
                FROM clientes c 
                LEFT JOIN cotizaciones cot ON c.id_cliente = cot.id_cliente
                WHERE c.id_cliente = ?
                GROUP BY c.id_cliente";
        
        return $this->db->fetchOne($sql, [$id]);
    }
    
    /**
     * Obtiene un cliente por número de documento
     */
    public function findByDocument($tipoDocumento, $numeroDocumento) {
        $sql = "SELECT * FROM clientes WHERE tipo_documento = ? AND numero_documento = ?";
        return $this->db->fetchOne($sql, [$tipoDocumento, $numeroDocumento]);
    }
    
    /**
     * Busca clientes (para autocompletar)
     */
    public function search($term, $limit = 10) {
        $sql = "SELECT * FROM clientes 
                WHERE nombre LIKE ? OR numero_documento LIKE ? 
                ORDER BY nombre 
                LIMIT ?";
        
        $searchTerm = "%{$term}%";
        return $this->db->fetchAll($sql, [$searchTerm, $searchTerm, $limit]);
    }
    
    /**
     * Crea un nuevo cliente
     */
    public function create($data) {
        $clientData = [
            'nombre' => $data['nombre'],
            'tipo_documento' => $data['tipo_documento'],
            'numero_documento' => $data['numero_documento'],
            'direccion' => $data['direccion'] ?? null,
            'telefono' => $data['telefono'] ?? null,
            'correo' => $data['correo'] ?? null
        ];
        
        if ($this->db->insert('clientes', $clientData)) {
            $clientId = $this->db->lastInsertId();
            
            // Registrar en auditoría
            Security::logAudit(
                current_user()['id'] ?? null,
                'CREATE',
                'clientes',
                $clientId,
                null,
                $clientData
            );
            
            return $clientId;
        }
        
        return false;
    }
    
    /**
     * Actualiza un cliente
     */
    public function update($id, $data) {
        // Obtener datos actuales para auditoría
        $oldData = $this->findById($id);
        
        $clientData = [
            'nombre' => $data['nombre'],
            'tipo_documento' => $data['tipo_documento'],
            'numero_documento' => $data['numero_documento'],
            'direccion' => $data['direccion'] ?? null,
            'telefono' => $data['telefono'] ?? null,
            'correo' => $data['correo'] ?? null
        ];
        
        if ($this->db->update('clientes', $clientData, 'id_cliente = ?', [$id])) {
            // Registrar en auditoría
            Security::logAudit(
                current_user()['id'],
                'UPDATE',
                'clientes',
                $id,
                $oldData,
                $clientData
            );
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Elimina un cliente
     */
    public function delete($id) {
        // Verificar si el cliente tiene cotizaciones
        if ($this->hasQuotations($id)) {
            return false;
        }
        
        // Obtener datos para auditoría
        $oldData = $this->findById($id);
        
        if ($this->db->delete('clientes', 'id_cliente = ?', [$id])) {
            // Registrar en auditoría
            Security::logAudit(
                current_user()['id'],
                'DELETE',
                'clientes',
                $id,
                $oldData,
                null
            );
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Verifica si un documento ya existe
     */
    public function documentExists($tipoDocumento, $numeroDocumento, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM clientes WHERE tipo_documento = ? AND numero_documento = ?";
        $params = [$tipoDocumento, $numeroDocumento];
        
        if ($excludeId) {
            $sql .= " AND id_cliente != ?";
            $params[] = $excludeId;
        }
        
        return $this->db->count($sql, $params) > 0;
    }
    
    /**
     * Verifica si el cliente tiene cotizaciones
     */
    public function hasQuotations($clientId) {
        $sql = "SELECT COUNT(*) FROM cotizaciones WHERE id_cliente = ?";
        return $this->db->count($sql, [$clientId]) > 0;
    }
    
    /**
     * Obtiene o crea un cliente (para cotizaciones públicas)
     */
    public function findOrCreate($data) {
        // Buscar cliente existente
        $existingClient = $this->findByDocument($data['tipo_documento'], $data['numero_documento']);
        
        if ($existingClient) {
            // Si existe, actualizar información si es necesaria
            $updateNeeded = false;
            $updateData = [];
            
            if (!empty($data['nombre']) && $existingClient['nombre'] !== $data['nombre']) {
                $updateData['nombre'] = $data['nombre'];
                $updateNeeded = true;
            }
            
            if (!empty($data['telefono']) && $existingClient['telefono'] !== $data['telefono']) {
                $updateData['telefono'] = $data['telefono'];
                $updateNeeded = true;
            }
            
            if (!empty($data['correo']) && $existingClient['correo'] !== $data['correo']) {
                $updateData['correo'] = $data['correo'];
                $updateNeeded = true;
            }
            
            if (!empty($data['direccion']) && $existingClient['direccion'] !== $data['direccion']) {
                $updateData['direccion'] = $data['direccion'];
                $updateNeeded = true;
            }
            
            if ($updateNeeded) {
                $this->db->update('clientes', $updateData, 'id_cliente = ?', [$existingClient['id_cliente']]);
            }
            
            return $existingClient['id_cliente'];
        } else {
            // Crear nuevo cliente
            return $this->create($data);
        }
    }
    
    /**
     * Obtiene clientes más frecuentes
     */
    public function getMostFrequent($limit = 10) {
        $sql = "SELECT c.*, COUNT(cot.id_cotizacion) as total_cotizaciones
                FROM clientes c
                INNER JOIN cotizaciones cot ON c.id_cliente = cot.id_cliente
                GROUP BY c.id_cliente
                ORDER BY total_cotizaciones DESC, c.nombre
                LIMIT ?";
        
        return $this->db->fetchAll($sql, [$limit]);
    }
    
    /**
     * Obtiene estadísticas de clientes
     */
    public function getStats() {
        $stats = [];
        
        // Total de clientes
        $stats['total'] = $this->db->count("SELECT COUNT(*) FROM clientes");
        
        // Clientes por tipo de documento
        $stats['por_documento'] = $this->db->fetchAll(
            "SELECT tipo_documento, COUNT(*) as total FROM clientes GROUP BY tipo_documento"
        );
        
        // Cliente con más cotizaciones
        $stats['mas_cotizaciones'] = $this->db->fetchOne(
            "SELECT c.nombre, c.numero_documento, COUNT(cot.id_cotizacion) as total_cotizaciones
             FROM clientes c
             LEFT JOIN cotizaciones cot ON c.id_cliente = cot.id_cliente
             GROUP BY c.id_cliente
             ORDER BY total_cotizaciones DESC
             LIMIT 1"
        );
        
        // Clientes registrados este mes
        $stats['este_mes'] = $this->db->count(
            "SELECT COUNT(*) FROM clientes WHERE YEAR(fecha_registro) = YEAR(NOW()) AND MONTH(fecha_registro) = MONTH(NOW())"
        );
        
        // Últimos clientes registrados
        $stats['ultimos_registros'] = $this->db->fetchAll(
            "SELECT nombre, tipo_documento, numero_documento, fecha_registro 
             FROM clientes 
             ORDER BY fecha_registro DESC 
             LIMIT 5"
        );
        
        return $stats;
    }
    
    /**
     * Obtiene clientes con cotizaciones pendientes
     */
    public function getWithPendingQuotations() {
        $sql = "SELECT DISTINCT c.*
                FROM clientes c
                INNER JOIN cotizaciones cot ON c.id_cliente = cot.id_cliente
                WHERE cot.estado = 'pendiente'
                ORDER BY c.nombre";
        
        return $this->db->fetchAll($sql);
    }
    
    /**
     * Obtiene historial de cotizaciones de un cliente
     */
    public function getQuotationHistory($clientId, $limit = 20) {
        $sql = "SELECT cot.*, 
                       DATE_FORMAT(cot.fecha, '%d/%m/%Y %H:%i') as fecha_formateada
                FROM cotizaciones cot
                WHERE cot.id_cliente = ?
                ORDER BY cot.fecha DESC
                LIMIT ?";
        
        return $this->db->fetchAll($sql, [$clientId, $limit]);
    }
    
    /**
     * Valida datos de cliente
     */
    public static function validateClientData($data) {
        $validator = new Validation();
        
        $validator->required('nombre', $data['nombre'] ?? '')
                 ->minLength('nombre', $data['nombre'] ?? '', 3)
                 ->maxLength('nombre', $data['nombre'] ?? '', 200);
        
        $validator->required('tipo_documento', $data['tipo_documento'] ?? '')
                 ->inArray('tipo_documento', $data['tipo_documento'] ?? '', ['DNI', 'RUC']);
        
        $validator->required('numero_documento', $data['numero_documento'] ?? '');
        
        // Validación específica según tipo de documento
        if (isset($data['tipo_documento']) && isset($data['numero_documento'])) {
            if ($data['tipo_documento'] === 'DNI') {
                $validator->dni('numero_documento', $data['numero_documento']);
            } elseif ($data['tipo_documento'] === 'RUC') {
                $validator->ruc('numero_documento', $data['numero_documento']);
            }
        }
        
        // Validaciones opcionales
        if (!empty($data['telefono'])) {
            $validator->phone('telefono', $data['telefono']);
        }
        
        if (!empty($data['correo'])) {
            $validator->email('correo', $data['correo']);
        }
        
        return $validator;
    }
}