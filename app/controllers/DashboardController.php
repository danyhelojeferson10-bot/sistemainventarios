<?php
/**
 * Controlador del Dashboard
 * Muestra el panel principal con estadísticas
 */

class DashboardController {
    
    /**
     * Muestra el dashboard principal
     */
    public function index() {
        // Verificar autenticación
        AuthController::requireAuth();
        
        try {
            // Obtener estadísticas generales
            $stats = $this->getGeneralStats();
            
            // Obtener datos para gráficos
            $chartData = $this->getChartData();
            
            // Obtener actividad reciente
            $recentActivity = $this->getRecentActivity();
            
            // Obtener alertas
            $alerts = $this->getAlerts();
            
            include APP_PATH . '/views/dashboard/index.php';
            
        } catch (Exception $e) {
            error_log('Error en dashboard: ' . $e->getMessage());
            flash('error', 'Error al cargar el dashboard.');
            
            // Datos por defecto en caso de error
            $stats = [
                'productos' => ['total' => 0, 'stock_bajo' => 0],
                'cotizaciones' => ['total' => 0, 'pendientes' => 0],
                'clientes' => ['total' => 0],
                'movimientos' => ['hoy' => 0]
            ];
            $chartData = [];
            $recentActivity = [];
            $alerts = [];
            
            include APP_PATH . '/views/dashboard/index.php';
        }
    }
    
    /**
     * Obtiene estadísticas generales
     */
    private function getGeneralStats() {
        $stats = [];
        
        // Estadísticas de productos
        $productModel = new Product();
        $productStats = $productModel->getStats();
        $stats['productos'] = [
            'total' => $productStats['total'],
            'stock_bajo' => $productStats['stock_bajo'],
            'sin_stock' => $productStats['sin_stock']
        ];
        
        // Estadísticas de cotizaciones
        $quotationModel = new Quotation();
        $quotationStats = $quotationModel->getStats();
        $stats['cotizaciones'] = [
            'total' => $quotationStats['total'],
            'pendientes' => $quotationStats['pendientes'],
            'hoy' => $quotationStats['hoy'],
            'esta_semana' => $quotationStats['esta_semana'],
            'este_mes' => $quotationStats['este_mes']
        ];
        
        // Estadísticas de clientes
        $clientModel = new Client();
        $clientStats = $clientModel->getStats();
        $stats['clientes'] = [
            'total' => $clientStats['total'],
            'este_mes' => $clientStats['este_mes']
        ];
        
        // Estadísticas de movimientos
        $inventoryModel = new InventoryMovement();
        $inventoryStats = $inventoryModel->getStats(date('Y-m-d'), date('Y-m-d'));
        $stats['movimientos'] = [
            'hoy' => $inventoryStats['total'],
            'entradas_hoy' => $inventoryStats['entradas'],
            'salidas_hoy' => $inventoryStats['salidas']
        ];
        
        return $stats;
    }
    
    /**
     * Obtiene datos para gráficos
     */
    private function getChartData() {
        $chartData = [];
        
        try {
            // Gráfico de cotizaciones por estado
            $quotationModel = new Quotation();
            $quotationStats = $quotationModel->getStats();
            
            $chartData['cotizaciones_estado'] = [
                'labels' => ['Pendientes', 'Respondidas', 'Rechazadas'],
                'data' => [
                    $quotationStats['pendientes'],
                    $quotationStats['respondidas'],
                    $quotationStats['rechazadas']
                ],
                'colors' => ['#ffc107', '#28a745', '#dc3545']
            ];
            
            // Gráfico de cotizaciones por mes (últimos 6 meses)
            $monthlySummary = $quotationModel->getMonthlySummary();
            $monthlyLabels = [];
            $monthlyData = [];
            
            for ($i = 5; $i >= 0; $i--) {
                $month = date('n', strtotime("-{$i} months"));
                $monthName = date('M', strtotime("-{$i} months"));
                $monthlyLabels[] = $monthName;
                
                $found = false;
                foreach ($monthlySummary as $summary) {
                    if ($summary['mes'] == $month) {
                        $monthlyData[] = $summary['total'];
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $monthlyData[] = 0;
                }
            }
            
            $chartData['cotizaciones_mensuales'] = [
                'labels' => $monthlyLabels,
                'data' => $monthlyData
            ];
            
            // Productos más cotizados
            $mostQuoted = $quotationModel->getMostQuotedProducts(null, null, 5);
            $chartData['productos_cotizados'] = [
                'labels' => array_column($mostQuoted, 'codigo'),
                'data' => array_column($mostQuoted, 'veces_cotizado')
            ];
            
        } catch (Exception $e) {
            error_log('Error obteniendo datos de gráficos: ' . $e->getMessage());
            $chartData = [];
        }
        
        return $chartData;
    }
    
    /**
     * Obtiene actividad reciente
     */
    private function getRecentActivity() {
        $activity = [];
        
        try {
            // Últimas cotizaciones
            $quotationModel = new Quotation();
            $recentQuotations = $quotationModel->getRecent(5);
            
            foreach ($recentQuotations as $quotation) {
                $activity[] = [
                    'type' => 'quotation',
                    'icon' => 'shopping-cart',
                    'color' => 'info',
                    'title' => 'Nueva cotización',
                    'description' => "Cotización #{$quotation['id_cotizacion']} de {$quotation['cliente_nombre']}",
                    'time' => $quotation['fecha_formateada'],
                    'url' => '/cotizaciones/detalle?id=' . $quotation['id_cotizacion']
                ];
            }
            
            // Últimos movimientos de inventario
            $inventoryModel = new InventoryMovement();
            $recentMovements = $inventoryModel->getAll(null, null, null, null, 5);
            
            foreach ($recentMovements as $movement) {
                $activity[] = [
                    'type' => 'inventory',
                    'icon' => $movement['tipo'] === 'entrada' ? 'plus-circle' : 'minus-circle',
                    'color' => $movement['tipo'] === 'entrada' ? 'success' : 'warning',
                    'title' => ucfirst($movement['tipo']) . ' de inventario',
                    'description' => "{$movement['codigo']} - {$movement['cantidad']} unidades",
                    'time' => date('d/m/Y H:i', strtotime($movement['fecha_hora'])),
                    'url' => '/inventario'
                ];
            }
            
            // Ordenar por fecha
            usort($activity, function($a, $b) {
                return strtotime($b['time']) - strtotime($a['time']);
            });
            
            // Limitar a las 10 más recientes
            $activity = array_slice($activity, 0, 10);
            
        } catch (Exception $e) {
            error_log('Error obteniendo actividad reciente: ' . $e->getMessage());
            $activity = [];
        }
        
        return $activity;
    }
    
    /**
     * Obtiene alertas del sistema
     */
    private function getAlerts() {
        $alerts = [];
        
        try {
            // Productos con stock bajo
            $productModel = new Product();
            $lowStockProducts = $productModel->getLowStock();
            
            if (!empty($lowStockProducts)) {
                $alerts[] = [
                    'type' => 'warning',
                    'icon' => 'alert-triangle',
                    'title' => 'Productos con stock bajo',
                    'message' => count($lowStockProducts) . ' productos tienen stock por debajo del mínimo',
                    'url' => '/productos?filtro=stock_bajo',
                    'count' => count($lowStockProducts)
                ];
            }
            
            // Cotizaciones pendientes
            $quotationModel = new Quotation();
            $pendingQuotations = $quotationModel->getPending();
            
            if (!empty($pendingQuotations)) {
                $alerts[] = [
                    'type' => 'info',
                    'icon' => 'clock',
                    'title' => 'Cotizaciones pendientes',
                    'message' => count($pendingQuotations) . ' cotizaciones esperan respuesta',
                    'url' => '/cotizaciones?estado=pendiente',
                    'count' => count($pendingQuotations)
                ];
            }
            
            // Verificar inconsistencias de inventario (solo para admin)
            if (has_role('Administrador')) {
                $inventoryModel = new InventoryMovement();
                $inconsistencies = $inventoryModel->checkInventoryConsistency();
                
                if (!empty($inconsistencies)) {
                    $alerts[] = [
                        'type' => 'danger',
                        'icon' => 'alert-circle',
                        'title' => 'Inconsistencias de inventario',
                        'message' => count($inconsistencies) . ' productos tienen inconsistencias en el stock',
                        'url' => '/reportes?tipo=inconsistencias',
                        'count' => count($inconsistencies)
                    ];
                }
            }
            
        } catch (Exception $e) {
            error_log('Error obteniendo alertas: ' . $e->getMessage());
            $alerts = [];
        }
        
        return $alerts;
    }
    
    /**
     * API para obtener estadísticas en tiempo real (AJAX)
     */
    public function getStats() {
        AuthController::requireAuth();
        
        header('Content-Type: application/json');
        
        try {
            $stats = $this->getGeneralStats();
            echo json_encode(['success' => true, 'data' => $stats]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error al obtener estadísticas']);
        }
    }
    
    /**
     * API para obtener datos de gráficos (AJAX)
     */
    public function getCharts() {
        AuthController::requireAuth();
        
        header('Content-Type: application/json');
        
        try {
            $chartData = $this->getChartData();
            echo json_encode(['success' => true, 'data' => $chartData]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error al obtener datos de gráficos']);
        }
    }
}