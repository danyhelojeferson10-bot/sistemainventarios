<?php
/**
 * Controlador de Inventario
 * Maneja los movimientos de inventario
 */

class InventoryController {
    
    /**
     * Lista todos los movimientos de inventario
     */
    public function index() {
        AuthController::requireAuth();
        
        try {
            $inventoryModel = new InventoryMovement();
            $productModel = new Product();
            
            // Parámetros de filtrado y paginación
            $productId = Security::sanitizeInt($_GET['producto'] ?? '');
            $type = Security::sanitizeString($_GET['tipo'] ?? '');
            $dateFrom = Security::sanitizeString($_GET['fecha_desde'] ?? '');
            $dateTo = Security::sanitizeString($_GET['fecha_hasta'] ?? '');
            $page = max(1, (int)($_GET['page'] ?? 1));
            $perPage = CONFIG['app']['pagination']['per_page'];
            $offset = ($page - 1) * $perPage;
            
            $movements = $inventoryModel->getAll($productId ?: null, $type ?: null, $dateFrom, $dateTo, $perPage, $offset);
            $totalMovements = $inventoryModel->count($productId ?: null, $type ?: null, $dateFrom, $dateTo);
            $totalPages = ceil($totalMovements / $perPage);
            
            $products = $productModel->getAll(); // Para filtro
            
            $pagination = [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'per_page' => $perPage,
                'total_items' => $totalMovements,
                'has_prev' => $page > 1,
                'has_next' => $page < $totalPages,
                'prev_page' => $page - 1,
                'next_page' => $page + 1
            ];
            
            include APP_PATH . '/views/inventory/index.php';
            
        } catch (Exception $e) {
            error_log('Error en lista de movimientos: ' . $e->getMessage());
            flash('error', 'Error al cargar los movimientos.');
            $movements = [];
            $products = [];
            $pagination = [];
            include APP_PATH . '/views/inventory/index.php';
        }
    }
    
    /**
     * Muestra el formulario para registrar movimiento
     */
    public function movement() {
        AuthController::requireAuth();
        
        $formData = flash('form_data') ?? [];
        $errors = flash('validation_errors') ?? [];
        
        $productModel = new Product();
        $products = $productModel->getAll();
        
        include APP_PATH . '/views/inventory/movement.php';
    }
    
    /**
     * Procesa el registro de movimiento
     */
    public function processMovement() {
        AuthController::requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/inventario/movimiento');
            return;
        }
        
        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            redirect('/inventario/movimiento');
            return;
        }
        
        $data = [
            'id_producto' => Security::sanitizeInt($_POST['id_producto'] ?? ''),
            'tipo' => Security::sanitizeString($_POST['tipo'] ?? ''),
            'cantidad' => Security::sanitizeInt($_POST['cantidad'] ?? 0),
            'justificacion' => Security::sanitizeString($_POST['justificacion'] ?? ''),
            'id_usuario' => current_user()['id']
        ];
        
        $validator = Validation::validate($data, [
            'id_producto' => ['required', 'integer'],
            'tipo' => ['required', ['inArray', ['entrada', 'salida']]],
            'cantidad' => ['required', 'integer', ['min', 1]]
        ]);
        
        if ($validator->hasErrors()) {
            flash('validation_errors', $validator->getErrors());
            flash('form_data', $data);
            redirect('/inventario/movimiento');
            return;
        }
        
        try {
            $inventoryModel = new InventoryMovement();
            $movementId = $inventoryModel->create($data);
            
            if ($movementId) {
                flash('message', 'Movimiento registrado exitosamente.');
                redirect('/inventario');
            } else {
                flash('error', 'Error al registrar el movimiento.');
                flash('form_data', $data);
                redirect('/inventario/movimiento');
            }
            
        } catch (Exception $e) {
            flash('error', $e->getMessage());
            flash('form_data', $data);
            redirect('/inventario/movimiento');
        }
    }
    
    /**
     * Anula un movimiento
     */
    public function cancelMovement() {
        AuthController::requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/inventario');
            return;
        }
        
        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            redirect('/inventario');
            return;
        }
        
        $id = Security::sanitizeInt($_POST['id'] ?? '');
        $reason = Security::sanitizeString($_POST['reason'] ?? '');
        
        if (!$id) {
            flash('error', 'ID de movimiento inválido.');
            redirect('/inventario');
            return;
        }
        
        try {
            $inventoryModel = new InventoryMovement();
            if ($inventoryModel->cancel($id, $reason)) {
                flash('message', 'Movimiento anulado exitosamente.');
            } else {
                flash('error', 'Error al anular el movimiento.');
            }
            
            redirect('/inventario');
            
        } catch (Exception $e) {
            flash('error', $e->getMessage());
            redirect('/inventario');
        }
    }
}