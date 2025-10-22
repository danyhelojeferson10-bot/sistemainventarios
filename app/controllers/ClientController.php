<?php
/**
 * Controlador de Clientes
 * Maneja el CRUD de clientes
 */

class ClientController {
    
    /**
     * Lista todos los clientes
     */
    public function index() {
        AuthController::requireAuth();
        
        try {
            $clientModel = new Client();
            
            $search = Security::sanitizeString($_GET['search'] ?? '');
            $page = max(1, (int)($_GET['page'] ?? 1));
            $perPage = CONFIG['app']['pagination']['per_page'];
            $offset = ($page - 1) * $perPage;
            
            $clients = $clientModel->getAll($search, $perPage, $offset);
            $totalClients = $clientModel->count($search);
            $totalPages = ceil($totalClients / $perPage);
            
            $pagination = [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'per_page' => $perPage,
                'total_items' => $totalClients,
                'has_prev' => $page > 1,
                'has_next' => $page < $totalPages,
                'prev_page' => $page - 1,
                'next_page' => $page + 1
            ];
            
            include APP_PATH . '/views/clients/index.php';
            
        } catch (Exception $e) {
            error_log('Error en lista de clientes: ' . $e->getMessage());
            flash('error', 'Error al cargar los clientes.');
            $clients = [];
            $pagination = [];
            include APP_PATH . '/views/clients/index.php';
        }
    }
    
    /**
     * Muestra el formulario para crear un cliente
     */
    public function create() {
        AuthController::requireAuth();
        
        $formData = flash('form_data') ?? [];
        $errors = flash('validation_errors') ?? [];
        
        include APP_PATH . '/views/clients/create.php';
    }
    
    /**
     * Procesa la creación de un cliente
     */
    public function store() {
        AuthController::requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/clientes/crear');
            return;
        }
        
        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            redirect('/clientes/crear');
            return;
        }
        
        $data = [
            'nombre' => Security::sanitizeString($_POST['nombre'] ?? ''),
            'tipo_documento' => Security::sanitizeString($_POST['tipo_documento'] ?? ''),
            'numero_documento' => Security::sanitizeString($_POST['numero_documento'] ?? ''),
            'direccion' => Security::sanitizeString($_POST['direccion'] ?? ''),
            'telefono' => Security::sanitizeString($_POST['telefono'] ?? ''),
            'correo' => Security::sanitizeEmail($_POST['correo'] ?? '')
        ];
        
        $validator = Client::validateClientData($data);
        
        $clientModel = new Client();
        if ($clientModel->documentExists($data['tipo_documento'], $data['numero_documento'])) {
            $validator->getErrors()['numero_documento'] = 'El documento ya existe.';
        }
        
        if ($validator->hasErrors()) {
            flash('validation_errors', $validator->getErrors());
            flash('form_data', $data);
            redirect('/clientes/crear');
            return;
        }
        
        try {
            $clientId = $clientModel->create($data);
            
            if ($clientId) {
                flash('message', 'Cliente creado exitosamente.');
                redirect('/clientes');
            } else {
                flash('error', 'Error al crear el cliente.');
                flash('form_data', $data);
                redirect('/clientes/crear');
            }
            
        } catch (Exception $e) {
            error_log('Error creando cliente: ' . $e->getMessage());
            flash('error', 'Error interno del servidor.');
            flash('form_data', $data);
            redirect('/clientes/crear');
        }
    }
    
    /**
     * Muestra el formulario para editar un cliente
     */
    public function edit() {
        AuthController::requireAuth();
        
        $id = Security::sanitizeInt($_GET['id'] ?? '');
        
        if (!$id) {
            flash('error', 'ID de cliente inválido.');
            redirect('/clientes');
            return;
        }
        
        $clientModel = new Client();
        $client = $clientModel->findById($id);
        
        if (!$client) {
            flash('error', 'Cliente no encontrado.');
            redirect('/clientes');
            return;
        }
        
        $formData = flash('form_data') ?? $client;
        $errors = flash('validation_errors') ?? [];
        
        include APP_PATH . '/views/clients/edit.php';
    }
    
    /**
     * Procesa la actualización de un cliente
     */
    public function update() {
        AuthController::requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/clientes');
            return;
        }
        
        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            redirect('/clientes');
            return;
        }
        
        $id = Security::sanitizeInt($_POST['id'] ?? '');
        
        if (!$id) {
            flash('error', 'ID de cliente inválido.');
            redirect('/clientes');
            return;
        }
        
        $data = [
            'nombre' => Security::sanitizeString($_POST['nombre'] ?? ''),
            'tipo_documento' => Security::sanitizeString($_POST['tipo_documento'] ?? ''),
            'numero_documento' => Security::sanitizeString($_POST['numero_documento'] ?? ''),
            'direccion' => Security::sanitizeString($_POST['direccion'] ?? ''),
            'telefono' => Security::sanitizeString($_POST['telefono'] ?? ''),
            'correo' => Security::sanitizeEmail($_POST['correo'] ?? '')
        ];
        
        $validator = Client::validateClientData($data);
        
        $clientModel = new Client();
        if ($clientModel->documentExists($data['tipo_documento'], $data['numero_documento'], $id)) {
            $validator->getErrors()['numero_documento'] = 'El documento ya existe.';
        }
        
        if ($validator->hasErrors()) {
            flash('validation_errors', $validator->getErrors());
            flash('form_data', $data);
            redirect('/clientes/editar?id=' . $id);
            return;
        }
        
        try {
            if ($clientModel->update($id, $data)) {
                flash('message', 'Cliente actualizado exitosamente.');
            } else {
                flash('error', 'Error al actualizar el cliente.');
                flash('form_data', $data);
            }
            
            redirect('/clientes');
            
        } catch (Exception $e) {
            error_log('Error actualizando cliente: ' . $e->getMessage());
            flash('error', 'Error interno del servidor.');
            flash('form_data', $data);
            redirect('/clientes/editar?id=' . $id);
        }
    }
    
    /**
     * Elimina un cliente
     */
    public function delete() {
        AuthController::requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/clientes');
            return;
        }
        
        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            redirect('/clientes');
            return;
        }
        
        $id = Security::sanitizeInt($_POST['id'] ?? '');
        
        if (!$id) {
            flash('error', 'ID de cliente inválido.');
            redirect('/clientes');
            return;
        }
        
        try {
            $clientModel = new Client();
            
            if ($clientModel->hasQuotations($id)) {
                flash('error', 'No se puede eliminar el cliente porque tiene cotizaciones asociadas.');
                redirect('/clientes');
                return;
            }
            
            if ($clientModel->delete($id)) {
                flash('message', 'Cliente eliminado exitosamente.');
            } else {
                flash('error', 'Error al eliminar el cliente.');
            }
            
            redirect('/clientes');
            
        } catch (Exception $e) {
            error_log('Error eliminando cliente: ' . $e->getMessage());
            flash('error', 'Error interno del servidor.');
            redirect('/clientes');
        }
    }
}