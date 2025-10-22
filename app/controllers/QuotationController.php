<?php
/**
 * Controlador de Cotizaciones
 * Maneja la lista y detalle de cotizaciones internas
 */

class QuotationController {
    
    /**
     * Lista todas las cotizaciones
     */
    public function index() {
        AuthController::requireAuth();
        
        try {
            $quotationModel = new Quotation();
            
            $status = Security::sanitizeString($_GET['estado'] ?? '');
            $dateFrom = Security::sanitizeString($_GET['fecha_desde'] ?? '');
            $dateTo = Security::sanitizeString($_GET['fecha_hasta'] ?? '');
            $page = max(1, (int)($_GET['page'] ?? 1));
            $perPage = CONFIG['app']['pagination']['per_page'];
            $offset = ($page - 1) * $perPage;
            
            $quotations = $quotationModel->getAll($status ?: null, $dateFrom, $dateTo, null, $perPage, $offset);
            $totalQuotations = $quotationModel->count($status ?: null, $dateFrom, $dateTo);
            $totalPages = ceil($totalQuotations / $perPage);
            
            $pagination = [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'per_page' => $perPage,
                'total_items' => $totalQuotations,
                'has_prev' => $page > 1,
                'has_next' => $page < $totalPages,
                'prev_page' => $page - 1,
                'next_page' => $page + 1
            ];
            
            include APP_PATH . '/views/quotations/index.php';
            
        } catch (Exception $e) {
            error_log('Error en lista de cotizaciones: ' . $e->getMessage());
            flash('error', 'Error al cargar las cotizaciones.');
            $quotations = [];
            $pagination = [];
            include APP_PATH . '/views/quotations/index.php';
        }
    }
    
    /**
     * Muestra el detalle de una cotización
     */
    public function detail() {
        AuthController::requireAuth();
        
        $id = Security::sanitizeInt($_GET['id'] ?? '');
        
        if (!$id) {
            flash('error', 'ID de cotización inválido.');
            redirect('/cotizaciones');
            return;
        }
        
        try {
            $quotationModel = new Quotation();
            $quotation = $quotationModel->findById($id);
            
            if (!$quotation) {
                flash('error', 'Cotización no encontrada.');
                redirect('/cotizaciones');
                return;
            }
            
            include APP_PATH . '/views/quotations/detail.php';
            
        } catch (Exception $e) {
            error_log('Error en detalle de cotización: ' . $e->getMessage());
            flash('error', 'Error al cargar la cotización.');
            redirect('/cotizaciones');
        }
    }
    
    /**
     * Cambia el estado de una cotización
     */
    public function changeStatus() {
        AuthController::requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/cotizaciones');
            return;
        }
        
        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            redirect('/cotizaciones');
            return;
        }
        
        $id = Security::sanitizeInt($_POST['id'] ?? '');
        $status = Security::sanitizeString($_POST['estado'] ?? '');
        $notes = Security::sanitizeString($_POST['notas'] ?? '');
        
        if (!$id || !in_array($status, ['pendiente', 'respondida', 'rechazada'])) {
            flash('error', 'Datos inválidos.');
            redirect('/cotizaciones');
            return;
        }
        
        try {
            $quotationModel = new Quotation();
            
            if ($quotationModel->updateStatus($id, $status, $notes)) {
                flash('message', 'Estado actualizado exitosamente.');
            } else {
                flash('error', 'Error al actualizar el estado.');
            }
            
            redirect('/cotizaciones');
            
        } catch (Exception $e) {
            error_log('Error cambiando estado de cotización: ' . $e->getMessage());
            flash('error', 'Error interno del servidor.');
            redirect('/cotizaciones');
        }
    }

    /**
     * Elimina una cotización
     */
    public function delete() {
        AuthController::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/cotizaciones');
            return;
        }

        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            redirect('/cotizaciones');
            return;
        }

        $id = Security::sanitizeInt($_POST['id'] ?? '');

        if (!$id) {
            flash('error', 'ID de cotización inválido.');
            redirect('/cotizaciones');
            return;
        }

        try {
            $quotationModel = new Quotation();

            if ($quotationModel->delete($id)) {
                flash('message', 'Cotización eliminada exitosamente.');
            } else {
                flash('error', 'Error al eliminar la cotización.');
            }

            redirect('/cotizaciones');

        } catch (Exception $e) {
            error_log('Error eliminando cotización: ' . $e->getMessage());
            flash('error', 'Error interno del servidor.');
            redirect('/cotizaciones');
        }
    }
}