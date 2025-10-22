<?php
/**
 * Controlador de Productos
 * Maneja el CRUD de productos
 */

class ProductController {
    
    /**
     * Lista todos los productos
     */
    public function index() {
        AuthController::requireAuth();
        
        try {
            $productModel = new Product();
            $categoryModel = new Category();
            
            // Parámetros de filtrado y paginación
            $search = Security::sanitizeString($_GET['search'] ?? '');
            $categoryId = Security::sanitizeInt($_GET['categoria'] ?? '');
            $page = max(1, (int)($_GET['page'] ?? 1));
            $perPage = CONFIG['app']['pagination']['per_page'];
            $offset = ($page - 1) * $perPage;
            
            // Obtener productos
            $products = $productModel->getAll($search, $categoryId ?: null, $perPage, $offset);
            $totalProducts = $productModel->count($search, $categoryId ?: null);
            $totalPages = ceil($totalProducts / $perPage);
            
            // Obtener categorías para el filtro
            $categories = $categoryModel->getForSelect();
            
            // Datos de paginación
            $pagination = [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'per_page' => $perPage,
                'total_items' => $totalProducts,
                'has_prev' => $page > 1,
                'has_next' => $page < $totalPages,
                'prev_page' => $page - 1,
                'next_page' => $page + 1
            ];
            
            include APP_PATH . '/views/products/index.php';
            
        } catch (Exception $e) {
            error_log('Error en lista de productos: ' . $e->getMessage());
            flash('error', 'Error al cargar los productos.');
            $products = [];
            $categories = [];
            $pagination = [];
            include APP_PATH . '/views/products/index.php';
        }
    }
    
    /**
     * Muestra el formulario para crear un producto
     */
    public function create() {
        AuthController::requireAuth();
        
        try {
            $categoryModel = new Category();
            $categories = $categoryModel->getForSelect();
            
            // Datos del formulario (en caso de error de validación)
            $formData = flash('form_data') ?? [];
            $errors = flash('validation_errors') ?? [];
            
            include APP_PATH . '/views/products/create.php';
            
        } catch (Exception $e) {
            error_log('Error al mostrar formulario de producto: ' . $e->getMessage());
            flash('error', 'Error al cargar el formulario.');
            redirect('/productos');
        }
    }
    
    /**
     * Procesa la creación de un producto
     */
    public function store() {
    AuthController::requireAuth();
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/productos/crear');
        return;
    }
    
    if (!verify_csrf_token($_POST['_token'] ?? '')) {
        flash('error', 'Token de seguridad inválido.');
        redirect('/productos/crear');
        return;
    }
    
    $data = [
        'codigo' => Security::sanitizeString($_POST['codigo'] ?? ''),
        'nombre' => Security::sanitizeString($_POST['nombre'] ?? ''),
        'descripcion' => Security::sanitizeString($_POST['descripcion'] ?? ''),
        'stock' => Security::sanitizeInt($_POST['stock'] ?? 0),
        'stock_minimo' => Security::sanitizeInt($_POST['stock_minimo'] ?? 0),
        'id_categoria' => Security::sanitizeInt($_POST['id_categoria'] ?? '')
    ];
    
    $validator = Validation::validate($data, [
        'codigo' => 'required|productCode',
        'nombre' => 'required|minLength:3|maxLength:200',
        'stock' => 'required|integer|min:0',
        'stock_minimo' => 'required|integer|min:0',
        'id_categoria' => 'required|integer'
    ]);
    
    $productModel = new Product();
    if ($productModel->codeExists($data['codigo'])) {
        $validator->getErrors()['codigo'] = 'El código de producto ya existe.';
    }
    
    if ($validator->hasErrors()) {
        flash('validation_errors', $validator->getErrors());
        flash('form_data', $data);
        redirect('/productos/crear');
        return;
    }
    
    try {
        $imagenFile = $_FILES['imagen'] ?? null;
        $productId = $productModel->create($data, $imagenFile);
        
        if ($productId) {
            if ($data['stock'] > 0) {
                $inventoryModel = new InventoryMovement();
                $inventoryModel->create([
                    'id_producto' => $productId,
                    'id_usuario' => current_user()['id'],
                    'tipo' => 'entrada',
                    'cantidad' => $data['stock'],
                    'justificacion' => 'Stock inicial del producto'
                ]);
            }
            flash('message', 'Producto creado exitosamente.');
            redirect('/productos');
        } else {
            flash('error', 'Error al crear el producto.');
            flash('form_data', $data);
            redirect('/productos/crear');
        }
    } catch (Exception $e) {
        error_log('Error creando producto: ' . $e->getMessage());
        flash('error', 'Error interno del servidor: ' . $e->getMessage());
        flash('form_data', $data);
        redirect('/productos/crear');
    }
}
    
    /**
     * Muestra el formulario para editar un producto
     */
    public function edit() {
        AuthController::requireAuth();
        
        $id = Security::sanitizeInt($_GET['id'] ?? '');
        
        if (!$id) {
            flash('error', 'ID de producto inválido.');
            redirect('/productos');
            return;
        }
        
        try {
            $productModel = new Product();
            $categoryModel = new Category();
            
            $product = $productModel->findById($id);
            if (!$product) {
                flash('error', 'Producto no encontrado.');
                redirect('/productos');
                return;
            }
            
            $categories = $categoryModel->getForSelect();
            
            // Datos del formulario (en caso de error de validación)
            $formData = flash('form_data') ?? $product;
            $errors = flash('validation_errors') ?? [];
            
            include APP_PATH . '/views/products/edit.php';
            
        } catch (Exception $e) {
            error_log('Error al mostrar formulario de edición: ' . $e->getMessage());
            flash('error', 'Error al cargar el producto.');
            redirect('/productos');
        }
    }
    
    /**
     * Procesa la actualización de un producto
     */
    public function update() {
    AuthController::requireAuth();
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/productos');
        return;
    }
    
    if (!verify_csrf_token($_POST['_token'] ?? '')) {
        flash('error', 'Token de seguridad inválido.');
        redirect('/productos');
        return;
    }
    
    $id = Security::sanitizeInt($_POST['id'] ?? '');
    if (!$id) {
        flash('error', 'ID de producto inválido.');
        redirect('/productos');
        return;
    }
    
    $data = [
        'codigo' => Security::sanitizeString($_POST['codigo'] ?? ''),
        'nombre' => Security::sanitizeString($_POST['nombre'] ?? ''),
        'descripcion' => Security::sanitizeString($_POST['descripcion'] ?? ''),
        'stock_minimo' => Security::sanitizeInt($_POST['stock_minimo'] ?? 0),
        'id_categoria' => Security::sanitizeInt($_POST['id_categoria'] ?? '')
    ];
    
    $eliminarImagen = isset($_POST['eliminar_imagen']) && $_POST['eliminar_imagen'] == '1';
    $imagenFile = $_FILES['imagen'] ?? null;
    
    $validator = Validation::validate($data, [
        'codigo' => 'required|productCode',
        'nombre' => 'required|minLength:3|maxLength:200',
        'stock_minimo' => 'required|integer|min:0',
        'id_categoria' => 'required|integer'
    ]);
    
    $productModel = new Product();
    if ($productModel->codeExists($data['codigo'], $id)) {
        $validator->getErrors()['codigo'] = 'El código de producto ya existe.';
    }
    
    if ($validator->hasErrors()) {
        flash('validation_errors', $validator->getErrors());
        flash('form_data', $data);
        redirect('/productos/editar?id=' . $id);
        return;
    }
    
    try {
        if ($productModel->update($id, $data, $imagenFile, $eliminarImagen)) {
            flash('message', 'Producto actualizado exitosamente.');
        } else {
            flash('error', 'Error al actualizar el producto.');
            flash('form_data', $data);
        }
    } catch (Exception $e) {
        error_log('Error actualizando producto: ' . $e->getMessage());
        flash('error', 'Error interno del servidor: ' . $e->getMessage());
        flash('form_data', $data);
    }
    
    redirect('/productos');
}
    
    /**
     * Elimina un producto
     */
    public function delete() {
        AuthController::requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/productos');
            return;
        }
        
        // Verificar CSRF token
        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            redirect('/productos');
            return;
        }
        
        $id = Security::sanitizeInt($_POST['id'] ?? '');
        
        if (!$id) {
            flash('error', 'ID de producto inválido.');
            redirect('/productos');
            return;
        }
        
        try {
            $productModel = new Product();
            
            // Verificar si el producto existe
            $product = $productModel->findById($id);
            if (!$product) {
                flash('error', 'Producto no encontrado.');
                redirect('/productos');
                return;
            }
            
            // Verificar si el producto tiene movimientos
            if ($productModel->hasMovements($id)) {
                flash('error', 'No se puede eliminar el producto porque tiene movimientos de inventario.');
                redirect('/productos');
                return;
            }
            
            if ($productModel->delete($id)) {
                flash('message', 'Producto eliminado exitosamente.');
            } else {
                flash('error', 'Error al eliminar el producto.');
            }
            
        } catch (Exception $e) {
            error_log('Error eliminando producto: ' . $e->getMessage());
            flash('error', 'Error interno del servidor.');
        }
        
        redirect('/productos');
    }
    
    /**
     * API para buscar productos (AJAX)
     */
    public function search() {
        AuthController::requireAuth();
        
        header('Content-Type: application/json');
        
        $term = Security::sanitizeString($_GET['term'] ?? '');
        $limit = min(20, max(1, (int)($_GET['limit'] ?? 10)));
        
        if (empty($term)) {
            echo json_encode([]);
            return;
        }
        
        try {
            $productModel = new Product();
            $products = $productModel->search($term, $limit);
            
            $results = [];
            foreach ($products as $product) {
                $results[] = [
                    'id' => $product['id_producto'],
                    'codigo' => $product['codigo'],
                    'nombre' => $product['nombre'],
                    'stock' => $product['stock'],
                    'categoria' => $product['nombre_categoria'],
                    'label' => $product['codigo'] . ' - ' . $product['nombre'],
                    'value' => $product['codigo']
                ];
            }
            
            echo json_encode($results);
            
        } catch (Exception $e) {
            error_log('Error en búsqueda de productos: ' . $e->getMessage());
            echo json_encode([]);
        }
    }
    
    /**
     * API para obtener información de un producto por código (AJAX)
     */
    public function getByCode() {
        AuthController::requireAuth();
        
        header('Content-Type: application/json');
        
        $code = Security::sanitizeString($_GET['codigo'] ?? '');
        
        if (empty($code)) {
            echo json_encode(['success' => false, 'error' => 'Código requerido']);
            return;
        }
        
        try {
            $productModel = new Product();
            $product = $productModel->findByCode($code);
            
            if ($product) {
                echo json_encode([
                    'success' => true,
                    'data' => [
                        'id' => $product['id_producto'],
                        'codigo' => $product['codigo'],
                        'nombre' => $product['nombre'],
                        'descripcion' => $product['descripcion'],
                        'stock' => $product['stock'],
                        'stock_minimo' => $product['stock_minimo'],
                        'categoria' => $product['nombre_categoria']
                    ]
                ]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Producto no encontrado']);
            }
            
        } catch (Exception $e) {
            error_log('Error obteniendo producto por código: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Error interno']);
        }
    }
    
    /**
     * Exporta la lista de productos a CSV
     */
    public function export() {
        AuthController::requireAuth();
        
        try {
            $productModel = new Product();
            
            // Obtener parámetros de filtrado
            $search = Security::sanitizeString($_GET['search'] ?? '');
            $categoryId = Security::sanitizeInt($_GET['categoria'] ?? '');
            
            // Obtener todos los productos (sin paginación)
            $products = $productModel->getAll($search, $categoryId ?: null);
            
            // Configurar headers para descarga CSV
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="productos_' . date('Y-m-d') . '.csv"');
            
            // Crear archivo CSV en memoria
            $output = fopen('php://output', 'w');
            
            // BOM para UTF-8
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Encabezados
            fputcsv($output, [
                'Código',
                'Nombre',
                'Descripción',
                'Stock',
                'Stock Mínimo',
                'Categoría',
                'Fecha Registro'
            ]);
            
            // Datos
            foreach ($products as $product) {
                fputcsv($output, [
                    $product['codigo'],
                    $product['nombre'],
                    $product['descripcion'],
                    $product['stock'],
                    $product['stock_minimo'],
                    $product['nombre_categoria'],
                    date('d/m/Y', strtotime($product['fecha_registro']))
                ]);
            }
            
            fclose($output);
            
        } catch (Exception $e) {
            error_log('Error exportando productos: ' . $e->getMessage());
            flash('error', 'Error al exportar los productos.');
            redirect('/productos');
        }
    }
}