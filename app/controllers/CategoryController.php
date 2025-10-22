<?php
/**
 * Controlador de Categorías
 * Maneja el CRUD de categorías
 */

class CategoryController {
    
    /**
     * Lista todas las categorías
     */
    public function index() {
        AuthController::requireAuth();
        
        try {
            $categoryModel = new Category();
            
            // Parámetros de paginación
            $page = max(1, (int)($_GET['page'] ?? 1));
            $perPage = CONFIG['app']['pagination']['per_page'];
            $offset = ($page - 1) * $perPage;
            
            $categories = $categoryModel->getAll($perPage, $offset);
            $totalCategories = $categoryModel->count();
            $totalPages = ceil($totalCategories / $perPage);
            
            $pagination = [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'per_page' => $perPage,
                'total_items' => $totalCategories,
                'has_prev' => $page > 1,
                'has_next' => $page < $totalPages,
                'prev_page' => $page - 1,
                'next_page' => $page + 1
            ];
            
            include APP_PATH . '/views/categories/index.php';
            
        } catch (Exception $e) {
            error_log('Error en lista de categorías: ' . $e->getMessage());
            flash('error', 'Error al cargar las categorías.');
            $categories = [];
            $pagination = [];
            include APP_PATH . '/views/categories/index.php';
        }
    }
    
    /**
     * Muestra el formulario para crear una categoría
     */
    public function create() {
        AuthController::requireAuth();
        
        $formData = flash('form_data') ?? [];
        $errors = flash('validation_errors') ?? [];
        
        include APP_PATH . '/views/categories/create.php';
    }
    
    /**
     * Procesa la creación de una categoría
     */
    public function store() {
        AuthController::requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/categorias/crear');
            return;
        }
        
        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            redirect('/categorias/crear');
            return;
        }
        
        $data = [
            'nombre_categoria' => Security::sanitizeString($_POST['nombre_categoria'] ?? ''),
            'descripcion' => Security::sanitizeString($_POST['descripcion'] ?? '')
        ];
        
        $validator = Validation::validate($data, [
            'nombre_categoria' => ['required', ['minLength', 3], ['maxLength', 100]]
        ]);
        
        $categoryModel = new Category();
        if ($categoryModel->nameExists($data['nombre_categoria'])) {
            $validator->getErrors()['nombre_categoria'] = 'El nombre de la categoría ya existe.';
        }
        
        if ($validator->hasErrors()) {
            flash('validation_errors', $validator->getErrors());
            flash('form_data', $data);
            redirect('/categorias/crear');
            return;
        }
        
        try {
            $categoryId = $categoryModel->create($data);
            
            if ($categoryId) {
                flash('message', 'Categoría creada exitosamente.');
                redirect('/categorias');
            } else {
                flash('error', 'Error al crear la categoría.');
                flash('form_data', $data);
                redirect('/categorias/crear');
            }
            
        } catch (Exception $e) {
            error_log('Error creando categoría: ' . $e->getMessage());
            flash('error', 'Error interno del servidor.');
            flash('form_data', $data);
            redirect('/categorias/crear');
        }
    }
    
    /**
     * Muestra el formulario para editar una categoría
     */
    public function edit() {
        AuthController::requireAuth();
        
        $id = Security::sanitizeInt($_GET['id'] ?? '');
        
        if (!$id) {
            flash('error', 'ID de categoría inválido.');
            redirect('/categorias');
            return;
        }
        
        $categoryModel = new Category();
        $category = $categoryModel->findById($id);
        
        if (!$category) {
            flash('error', 'Categoría no encontrada.');
            redirect('/categorias');
            return;
        }
        
        $formData = flash('form_data') ?? $category;
        $errors = flash('validation_errors') ?? [];
        
        include APP_PATH . '/views/categories/edit.php';
    }
    
    /**
     * Procesa la actualización de una categoría
     */
    public function update() {
        AuthController::requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/categorias');
            return;
        }
        
        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            redirect('/categorias');
            return;
        }
        
        $id = Security::sanitizeInt($_POST['id'] ?? '');
        
        if (!$id) {
            flash('error', 'ID de categoría inválido.');
            redirect('/categorias');
            return;
        }
        
        $data = [
            'nombre_categoria' => Security::sanitizeString($_POST['nombre_categoria'] ?? ''),
            'descripcion' => Security::sanitizeString($_POST['descripcion'] ?? '')
        ];
        
        $validator = Validation::validate($data, [
            'nombre_categoria' => ['required', ['minLength', 3], ['maxLength', 100]]
        ]);
        
        $categoryModel = new Category();
        if ($categoryModel->nameExists($data['nombre_categoria'], $id)) {
            $validator->getErrors()['nombre_categoria'] = 'El nombre de la categoría ya existe.';
        }
        
        if ($validator->hasErrors()) {
            flash('validation_errors', $validator->getErrors());
            flash('form_data', $data);
            redirect('/categorias/editar?id=' . $id);
            return;
        }
        
        try {
            if ($categoryModel->update($id, $data)) {
                flash('message', 'Categoría actualizada exitosamente.');
            } else {
                flash('error', 'Error al actualizar la categoría.');
                flash('form_data', $data);
            }
            
            redirect('/categorias');
            
        } catch (Exception $e) {
            error_log('Error actualizando categoría: ' . $e->getMessage());
            flash('error', 'Error interno del servidor.');
            flash('form_data', $data);
            redirect('/categorias/editar?id=' . $id);
        }
    }
    
    /**
     * Elimina una categoría
     */
    public function delete() {
        AuthController::requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/categorias');
            return;
        }
        
        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            redirect('/categorias');
            return;
        }
        
        $id = Security::sanitizeInt($_POST['id'] ?? '');
        
        if (!$id) {
            flash('error', 'ID de categoría inválido.');
            redirect('/categorias');
            return;
        }
        
        try {
            $categoryModel = new Category();
            
            if ($categoryModel->hasProducts($id)) {
                flash('error', 'No se puede eliminar la categoría porque tiene productos asociados.');
                redirect('/categorias');
                return;
            }
            
            if ($categoryModel->delete($id)) {
                flash('message', 'Categoría eliminada exitosamente.');
            } else {
                flash('error', 'Error al eliminar la categoría.');
            }
            
            redirect('/categorias');
            
        } catch (Exception $e) {
            error_log('Error eliminando categoría: ' . $e->getMessage());
            flash('error', 'Error interno del servidor.');
            redirect('/categorias');
        }
    }
}