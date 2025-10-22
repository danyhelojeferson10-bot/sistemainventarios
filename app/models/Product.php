<?php
/**
 * Modelo Product
 * Maneja las operaciones relacionadas con productos e imágenes
 */

class Product {
    private $db;
    private $uploadDir;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->uploadDir = ROOT_PATH . '/public/uploads/productos/';
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }
    
    /**
     * Obtiene todos los productos con información de categoría e imagen
     */
    public function getAll($search = null, $categoryId = null, $limit = null, $offset = null) {
        $sql = "SELECT p.*, c.nombre_categoria 
                FROM productos p 
                INNER JOIN categorias c ON p.id_categoria = c.id_categoria 
                WHERE 1=1";
        
        $params = [];
        
        if ($search) {
            $sql .= " AND (p.codigo LIKE ? OR p.nombre LIKE ? OR p.descripcion LIKE ?)";
            $searchTerm = "%{$search}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if ($categoryId) {
            $sql .= " AND p.id_categoria = ?";
            $params[] = $categoryId;
        }
        
        $sql .= " ORDER BY p.codigo";
        
        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
            if ($offset) {
                $sql .= " OFFSET " . (int)$offset;
            }
        }
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Cuenta el total de productos
     */
    public function count($search = null, $categoryId = null) {
        $sql = "SELECT COUNT(*) FROM productos p WHERE 1=1";
        $params = [];
        
        if ($search) {
            $sql .= " AND (p.codigo LIKE ? OR p.nombre LIKE ? OR p.descripcion LIKE ?)";
            $searchTerm = "%{$search}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if ($categoryId) {
            $sql .= " AND p.id_categoria = ?";
            $params[] = $categoryId;
        }
        
        return $this->db->count($sql, $params);
    }
    
    /**
     * Obtiene un producto por ID
     */
    public function findById($id) {
        $sql = "SELECT p.*, c.nombre_categoria 
                FROM productos p 
                INNER JOIN categorias c ON p.id_categoria = c.id_categoria 
                WHERE p.id_producto = ?";
        
        return $this->db->fetchOne($sql, [$id]);
    }
    
    /**
     * Obtiene un producto por código
     */
    public function findByCode($code) {
        $sql = "SELECT p.*, c.nombre_categoria 
                FROM productos p 
                INNER JOIN categorias c ON p.id_categoria = c.id_categoria 
                WHERE p.codigo = ?";
        
        return $this->db->fetchOne($sql, [$code]);
    }
    
    /**
     * Crea un nuevo producto con imagen opcional
     */
    public function create($data, $imagenFile = null) {
        $productData = [
            'codigo' => strtoupper($data['codigo']),
            'nombre' => $data['nombre'],
            'descripcion' => $data['descripcion'],
            'stock' => $data['stock'] ?? 0,
            'stock_minimo' => $data['stock_minimo'] ?? 0,
            'id_categoria' => $data['id_categoria']
        ];
        
        // Procesar imagen si se proporciona
        if ($imagenFile && $this->validateImage($imagenFile)) {
            try {
                $productData['imagen_principal'] = $this->saveImage($imagenFile);
            } catch (Exception $e) {
                error_log('Error procesando imagen: ' . $e->getMessage());
                // Continuar sin imagen
            }
        }
        
        if ($this->db->insert('productos', $productData)) {
            $productId = $this->db->lastInsertId();
            
            Security::logAudit(
                current_user()['id'],
                'CREATE',
                'productos',
                $productId,
                null,
                $productData
            );
            
            return $productId;
        }
        
        return false;
    }
    
    /**
     * Actualiza un producto con imagen opcional
     */
    public function update($id, $data, $imagenFile = null, $eliminarImagen = false) {
        $oldData = $this->findById($id);
        
        $productData = [
            'codigo' => strtoupper($data['codigo']),
            'nombre' => $data['nombre'],
            'descripcion' => $data['descripcion'],
            'stock_minimo' => $data['stock_minimo'] ?? 0,
            'id_categoria' => $data['id_categoria']
        ];
        
        if (isset($data['stock'])) {
            $productData['stock'] = $data['stock'];
        }
        
        // Manejar imagen
        if ($eliminarImagen && $oldData['imagen_principal']) {
            $this->deletePhysicalImage($oldData['imagen_principal']);
            $productData['imagen_principal'] = null;
        }
        
        if ($imagenFile && $this->validateImage($imagenFile)) {
            // Eliminar imagen anterior
            if ($oldData['imagen_principal']) {
                $this->deletePhysicalImage($oldData['imagen_principal']);
            }
            try {
                $productData['imagen_principal'] = $this->saveImage($imagenFile);
            } catch (Exception $e) {
                error_log('Error procesando nueva imagen: ' . $e->getMessage());
            }
        }
        
        if ($this->db->update('productos', $productData, 'id_producto = ?', [$id])) {
            Security::logAudit(
                current_user()['id'],
                'UPDATE',
                'productos',
                $id,
                $oldData,
                $productData
            );
            return true;
        }
        
        return false;
    }
    
    /**
     * Elimina un producto e imagen
     */
    public function delete($id) {
        if ($this->hasMovements($id)) {
            return false;
        }
        
        $oldData = $this->findById($id);
        
        // Eliminar imagen
        if ($oldData['imagen_principal']) {
            $this->deletePhysicalImage($oldData['imagen_principal']);
        }
        
        if ($this->db->delete('productos', 'id_producto = ?', [$id])) {
            Security::logAudit(
                current_user()['id'],
                'DELETE',
                'productos',
                $id,
                $oldData,
                null
            );
            return true;
        }
        
        return false;
    }
    
    /**
     * Valida imagen
     */
    private function validateImage($file) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }
        
        if (!in_array($file['type'], $allowedTypes)) {
            throw new Exception('Tipo de imagen no permitido');
        }
        
        if ($file['size'] > $maxSize) {
            throw new Exception('Imagen demasiado grande (máx 5MB)');
        }
        
        return true;
    }
    
    /**
     * Guarda imagen con nombre único
     */
    private function saveImage($file) {
        $productCode = strtoupper(uniqid());
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array(strtolower($extension), $allowedExt)) {
            throw new Exception('Extensión no permitida');
        }
        
        $fileName = $productCode . '.' . $extension;
        $uploadPath = $this->uploadDir . $fileName;
        
        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            chmod($uploadPath, 0644); // Permisos de lectura
            return $fileName; // Solo guardar el nombre del archivo en BD
        }
        
        throw new Exception('Error al guardar imagen');
    }
    
    /**
     * Elimina imagen física
     */
    private function deletePhysicalImage($imageFilename) {
        if ($imageFilename && file_exists($this->uploadDir . $imageFilename)) {
            unlink($this->uploadDir . $imageFilename);
        }
    }
    
    /**
     * Obtiene URL de imagen
     */
    public function getImageUrl($product) {
        if (empty($product['imagen_principal'])) {
            return url('/assets/images/no-image.png'); // Imagen por defecto
        }

        // Construir URL relativa desde public/
        $imagePath = '/uploads/productos/' . basename($product['imagen_principal']);
        
        // Verificar si el archivo existe físicamente
        $fullPath = $this->uploadDir . basename($product['imagen_principal']);
        if (file_exists($fullPath)) {
            return url($imagePath);
        }
        
        // Si no existe, devolver imagen por defecto y log
        error_log("Imagen no encontrada: " . $fullPath);
        return url('/assets/images/no-image.png');
    }
    
    // ... resto de métodos sin cambios ...
    public function codeExists($code, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM productos WHERE codigo = ?";
        $params = [$code];
        
        if ($excludeId) {
            $sql .= " AND id_producto != ?";
            $params[] = $excludeId;
        }
        
        return $this->db->count($sql, $params) > 0;
    }
    
    public function hasMovements($productId) {
        $sql = "SELECT COUNT(*) FROM movimientos_inventario WHERE id_producto = ?";
        return $this->db->count($sql, [$productId]) > 0;
    }
    
    public function updateStock($productId, $newStock) {
        return $this->db->update(
            'productos',
            ['stock' => $newStock],
            'id_producto = ?',
            [$productId]
        );
    }
    
    public function search($term, $limit = 10) {
        $sql = "SELECT p.*, c.nombre_categoria 
                FROM productos p 
                INNER JOIN categorias c ON p.id_categoria = c.id_categoria 
                WHERE p.codigo LIKE ? OR p.nombre LIKE ? 
                ORDER BY 
                    CASE WHEN p.codigo LIKE ? THEN 1 ELSE 2 END,
                    p.codigo 
                LIMIT ?";
        
        $searchTerm = "%{$term}%";
        $exactTerm = "{$term}%";
        
        return $this->db->fetchAll($sql, [$searchTerm, $searchTerm, $exactTerm, $limit]);
    }
    
    public function getLowStock() {
        $sql = "SELECT p.*, c.nombre_categoria 
                FROM productos p 
                INNER JOIN categorias c ON p.id_categoria = c.id_categoria 
                WHERE p.stock <= p.stock_minimo 
                ORDER BY p.codigo";
        
        return $this->db->fetchAll($sql);
    }
    
    public function getByCategory($categoryId, $limit = null) {
        $sql = "SELECT p.*, c.nombre_categoria 
                FROM productos p 
                INNER JOIN categorias c ON p.id_categoria = c.id_categoria 
                WHERE p.id_categoria = ? 
                ORDER BY p.codigo";
        
        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
        }
        
        return $this->db->fetchAll($sql, [$categoryId]);
    }
    
    public function getStats() {
        $stats = [];
        $stats['total'] = $this->db->count("SELECT COUNT(*) FROM productos");
        $stats['stock_bajo'] = $this->db->count("SELECT COUNT(*) FROM productos WHERE stock <= stock_minimo");
        $stats['sin_stock'] = $this->db->count("SELECT COUNT(*) FROM productos WHERE stock = 0");
        $stats['mayor_stock'] = $this->db->fetchOne(
            "SELECT codigo, nombre, stock FROM productos ORDER BY stock DESC LIMIT 1"
        );
        $stats['ultimos_productos'] = $this->db->fetchAll(
            "SELECT codigo, nombre, fecha_registro FROM productos ORDER BY fecha_registro DESC LIMIT 5"
        );
        return $stats;
    }
    
    public function getMostMoved($limit = 10) {
        $sql = "SELECT p.codigo, p.nombre, 
                       SUM(mi.cantidad) as total_movimientos,
                       COUNT(mi.id_movimiento) as num_movimientos
                FROM productos p
                INNER JOIN movimientos_inventario mi ON p.id_producto = mi.id_producto
                WHERE mi.estado = 'activo'
                GROUP BY p.id_producto
                ORDER BY total_movimientos DESC
                LIMIT ?";
        
        return $this->db->fetchAll($sql, [$limit]);
    }
    
    /**
     * Catálogo público con imagen
     */
    public function getPublicCatalog($search = null, $categoryId = null) {
        $sql = "SELECT p.*, c.nombre_categoria 
                FROM productos p 
                INNER JOIN categorias c ON p.id_categoria = c.id_categoria 
                WHERE p.stock > 0";
        
        $params = [];
        
        if ($search) {
            $sql .= " AND (p.codigo LIKE ? OR p.nombre LIKE ? OR p.descripcion LIKE ?)";
            $searchTerm = "%{$search}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if ($categoryId) {
            $sql .= " AND p.id_categoria = ?";
            $params[] = $categoryId;
        }
        
        $sql .= " ORDER BY c.nombre_categoria, p.nombre";
        
        return $this->db->fetchAll($sql, $params);
    }
}