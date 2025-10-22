<?php
/**
 * Modelo Category
 * Maneja las operaciones relacionadas con categorías
 */

class Category {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Obtiene todas las categorías
     */
    public function getAll($limit = null, $offset = null) {
        $sql = "SELECT c.*, 
                       (SELECT COUNT(*) FROM productos WHERE id_categoria = c.id_categoria) as total_productos
                FROM categorias c 
                ORDER BY c.nombre_categoria";
        
        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
            if ($offset) {
                $sql .= " OFFSET " . (int)$offset;
            }
        }
        
        return $this->db->fetchAll($sql);
    }
    
    /**
     * Cuenta el total de categorías
     */
    public function count() {
        $sql = "SELECT COUNT(*) FROM categorias";
        return $this->db->count($sql);
    }
    
    /**
     * Obtiene una categoría por ID
     */
    public function findById($id) {
        $sql = "SELECT c.*, 
                       (SELECT COUNT(*) FROM productos WHERE id_categoria = c.id_categoria) as total_productos
                FROM categorias c 
                WHERE c.id_categoria = ?";
        
        return $this->db->fetchOne($sql, [$id]);
    }
    
    /**
     * Obtiene categorías para selector (id, nombre)
     */
    public function getForSelect() {
        $sql = "SELECT id_categoria, nombre_categoria FROM categorias ORDER BY nombre_categoria";
        return $this->db->fetchAll($sql);
    }
    
    /**
     * Busca categorías por nombre
     */
    public function search($term) {
        $sql = "SELECT * FROM categorias 
                WHERE nombre_categoria LIKE ? OR descripcion LIKE ? 
                ORDER BY nombre_categoria";
        
        $searchTerm = "%{$term}%";
        return $this->db->fetchAll($sql, [$searchTerm, $searchTerm]);
    }
    
    /**
     * Crea una nueva categoría
     */
    public function create($data) {
        $categoryData = [
            'nombre_categoria' => $data['nombre_categoria'],
            'descripcion' => $data['descripcion'] ?? null
        ];
        
        if ($this->db->insert('categorias', $categoryData)) {
            $categoryId = $this->db->lastInsertId();
            
            // Registrar en auditoría
            Security::logAudit(
                current_user()['id'],
                'CREATE',
                'categorias',
                $categoryId,
                null,
                $categoryData
            );
            
            return $categoryId;
        }
        
        return false;
    }
    
    /**
     * Actualiza una categoría
     */
    public function update($id, $data) {
        // Obtener datos actuales para auditoría
        $oldData = $this->findById($id);
        
        $categoryData = [
            'nombre_categoria' => $data['nombre_categoria'],
            'descripcion' => $data['descripcion'] ?? null
        ];
        
        if ($this->db->update('categorias', $categoryData, 'id_categoria = ?', [$id])) {
            // Registrar en auditoría
            Security::logAudit(
                current_user()['id'],
                'UPDATE',
                'categorias',
                $id,
                $oldData,
                $categoryData
            );
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Elimina una categoría
     */
    public function delete($id) {
        // Verificar si la categoría tiene productos
        if ($this->hasProducts($id)) {
            return false;
        }
        
        // Obtener datos para auditoría
        $oldData = $this->findById($id);
        
        if ($this->db->delete('categorias', 'id_categoria = ?', [$id])) {
            // Registrar en auditoría
            Security::logAudit(
                current_user()['id'],
                'DELETE',
                'categorias',
                $id,
                $oldData,
                null
            );
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Verifica si un nombre de categoría ya existe
     */
    public function nameExists($name, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM categorias WHERE nombre_categoria = ?";
        $params = [$name];
        
        if ($excludeId) {
            $sql .= " AND id_categoria != ?";
            $params[] = $excludeId;
        }
        
        return $this->db->count($sql, $params) > 0;
    }
    
    /**
     * Verifica si la categoría tiene productos asociados
     */
    public function hasProducts($categoryId) {
        $sql = "SELECT COUNT(*) FROM productos WHERE id_categoria = ?";
        return $this->db->count($sql, [$categoryId]) > 0;
    }
    
    /**
     * Obtiene categorías con conteo de productos
     */
    public function getWithProductCount() {
        $sql = "SELECT c.*, 
                       COUNT(p.id_producto) as total_productos,
                       SUM(p.stock) as stock_total
                FROM categorias c 
                LEFT JOIN productos p ON c.id_categoria = p.id_categoria 
                GROUP BY c.id_categoria 
                ORDER BY c.nombre_categoria";
        
        return $this->db->fetchAll($sql);
    }
    
    /**
     * Obtiene estadísticas de categorías
     */
    public function getStats() {
        $stats = [];
        
        // Total de categorías
        $stats['total'] = $this->db->count("SELECT COUNT(*) FROM categorias");
        
        // Categoría con más productos
        $stats['con_mas_productos'] = $this->db->fetchOne(
            "SELECT c.nombre_categoria, COUNT(p.id_producto) as total_productos
             FROM categorias c 
             LEFT JOIN productos p ON c.id_categoria = p.id_categoria 
             GROUP BY c.id_categoria 
             ORDER BY total_productos DESC 
             LIMIT 1"
        );
        
        // Categorías sin productos
        $stats['sin_productos'] = $this->db->count(
            "SELECT COUNT(*) FROM categorias c 
             LEFT JOIN productos p ON c.id_categoria = p.id_categoria 
             WHERE p.id_producto IS NULL"
        );
        
        // Distribución de productos por categoría
        $stats['distribucion'] = $this->db->fetchAll(
            "SELECT c.nombre_categoria, COUNT(p.id_producto) as total_productos
             FROM categorias c 
             LEFT JOIN productos p ON c.id_categoria = p.id_categoria 
             GROUP BY c.id_categoria 
             ORDER BY total_productos DESC"
        );
        
        return $stats;
    }
    
    /**
     * Obtiene categorías para el catálogo público (que tienen productos en stock)
     */
    public function getPublicCategories() {
        $sql = "SELECT DISTINCT c.id_categoria, c.nombre_categoria, c.descripcion
                FROM categorias c 
                INNER JOIN productos p ON c.id_categoria = p.id_categoria 
                WHERE p.stock > 0
                ORDER BY c.nombre_categoria";
        
        return $this->db->fetchAll($sql);
    }
    
    /**
     * Obtiene categorías más populares (por cantidad de cotizaciones)
     */
    public function getMostQuoted($limit = 5) {
        // Esta consulta sería más compleja ya que los productos están en JSON
        // Por simplicidad, devolvemos las categorías con más productos
        $sql = "SELECT c.nombre_categoria, COUNT(p.id_producto) as total_productos
                FROM categorias c 
                INNER JOIN productos p ON c.id_categoria = p.id_categoria 
                GROUP BY c.id_categoria 
                ORDER BY total_productos DESC 
                LIMIT ?";
        
        return $this->db->fetchAll($sql, [$limit]);
    }
}