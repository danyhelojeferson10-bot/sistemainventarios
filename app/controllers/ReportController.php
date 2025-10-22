<?php
/**
 * Controlador de Reportes
 * Maneja la generación de reportes
 */

use Dompdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ReportController {
    
    /**
     * Muestra la página de reportes
     */
    public function index() {
        AuthController::requireAuth();
        
        $reportTypes = [
            'inventario_general' => 'Inventario General',
            'stock_bajo' => 'Productos con Stock Bajo',
            'movimientos_periodo' => 'Movimientos de Inventario en Período',
            'cotizaciones_estado' => 'Cotizaciones por Estado/Fecha'
        ];
        
        include APP_PATH . '/views/reports/index.php';
    }
    
    /**
     * Genera el reporte
     */
    public function generate() {
        AuthController::requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/reportes');
            return;
        }
        
        $type = Security::sanitizeString($_POST['tipo'] ?? '');
        $dateFrom = Security::sanitizeString($_POST['fecha_desde'] ?? '');
        $dateTo = Security::sanitizeString($_POST['fecha_hasta'] ?? '');
        $format = Security::sanitizeString($_POST['formato'] ?? 'pdf');
        
        if (empty($type)) {
            flash('error', 'Tipo de reporte requerido.');
            redirect('/reportes');
            return;
        }
        
        if (!in_array($format, ['pdf', 'excel'])) {
            flash('error', 'Formato inválido.');
            redirect('/reportes');
            return;
        }
        
        try {
            $data = $this->getReportData($type, $dateFrom, $dateTo);
            
            if ($format === 'pdf') {
                $this->generatePDF($type, $data);
            } else {
                $this->generateExcel($type, $data);
            }
            
        } catch (Exception $e) {
            error_log('Error generando reporte: ' . $e->getMessage());
            flash('error', 'Error al generar el reporte.');
            redirect('/reportes');
        }
    }
    
    /**
     * Obtiene datos del reporte según tipo
     */
    private function getReportData($type, $dateFrom, $dateTo) {
        $data = [];
        
        switch ($type) {
            case 'inventario_general':
                $productModel = new Product();
                $data['products'] = $productModel->getAll();
                break;
            
            case 'stock_bajo':
                $productModel = new Product();
                $data['products'] = $productModel->getLowStock();
                break;
            
            case 'movimientos_periodo':
                $inventoryModel = new InventoryMovement();
                $data['movements'] = $inventoryModel->getAll(null, null, $dateFrom ?: null, $dateTo ?: null);
                break;
            
            case 'cotizaciones_estado':
                $quotationModel = new Quotation();
                $data['quotations'] = $quotationModel->getAll(null, $dateFrom ?: null, $dateTo ?: null);
                break;
            
            default:
                throw new Exception('Tipo de reporte inválido');
        }
        
        $data['date_from'] = $dateFrom ?: 'Todas las fechas';
        $data['date_to'] = $dateTo ?: 'Todas las fechas';
        $data['generated_at'] = date('d/m/Y H:i');
        
        return $data;
    }
    
    /**
     * Genera PDF (requiere DOMPDF instalado via composer)
     */
    private function generatePDF($type, $data) {
        // Nota: Para PDF, instala DOMPDF: composer require dompdf/dompdf en la raíz del proyecto
        require_once ROOT_PATH . '/vendor/autoload.php';
        
        $dompdf = new Dompdf();
        
        ob_start();
        include APP_PATH . '/views/reports/' . $type . '_pdf.php'; // Vista específica para PDF
        $html = ob_get_clean();
        
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        $dompdf->stream("reporte_{$type}_" . date('Ymd') . ".pdf", ['Attachment' => true]);
    }
    
    /**
     * Genera Excel (requiere PhpSpreadsheet instalado via composer)
     */
    private function generateExcel($type, $data) {
        // Nota: Para Excel, instala PhpSpreadsheet: composer require phpoffice/phpspreadsheet en la raíz del proyecto
        require_once ROOT_PATH . '/vendor/autoload.php';
        
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('CCCCCC');
        
        $row = 1;
        
        switch ($type) {
            case 'inventario_general':
            case 'stock_bajo':
                $sheet->setCellValue('A' . $row, 'Código');
                $sheet->setCellValue('B' . $row, 'Nombre');
                $sheet->setCellValue('C' . $row, 'Stock');
                $sheet->setCellValue('D' . $row, 'Categoría');
                $row++;
                
                foreach ($data['products'] as $product) {
                    $sheet->setCellValue('A' . $row, $product['codigo']);
                    $sheet->setCellValue('B' . $row, $product['nombre']);
                    $sheet->setCellValue('C' . $row, $product['stock']);
                    $sheet->setCellValue('D' . $row, $product['nombre_categoria']);
                    $row++;
                }
                break;
            
            case 'movimientos_periodo':
                $sheet->setCellValue('A' . $row, 'Fecha');
                $sheet->setCellValue('B' . $row, 'Producto');
                $sheet->setCellValue('C' . $row, 'Tipo');
                $sheet->setCellValue('D' . $row, 'Cantidad');
                $sheet->setCellValue('E' . $row, 'Usuario');
                $row++;
                
                foreach ($data['movements'] as $movement) {
                    $sheet->setCellValue('A' . $row, date('d/m/Y H:i', strtotime($movement['fecha_hora'])));
                    $sheet->setCellValue('B' . $row, $movement['codigo']);
                    $sheet->setCellValue('C' . $row, ucfirst($movement['tipo']));
                    $sheet->setCellValue('D' . $row, $movement['cantidad']);
                    $sheet->setCellValue('E' . $row, $movement['usuario_nombre']);
                    $row++;
                }
                break;
            
            case 'cotizaciones_estado':
                $sheet->setCellValue('A' . $row, 'ID');
                $sheet->setCellValue('B' . $row, 'Cliente');
                $sheet->setCellValue('C' . $row, 'Estado');
                $sheet->setCellValue('D' . $row, 'Fecha');
                $row++;
                
                foreach ($data['quotations'] as $quotation) {
                    $sheet->setCellValue('A' . $row, $quotation['id_cotizacion']);
                    $sheet->setCellValue('B' . $row, $quotation['cliente_nombre']);
                    $sheet->setCellValue('C' . $row, ucfirst($quotation['estado']));
                    $sheet->setCellValue('D' . $row, date('d/m/Y H:i', strtotime($quotation['fecha'])));
                    $row++;
                }
                break;
        }
        
        // Ajustar columnas
        foreach (range('A', 'E') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Info adicional
        $sheet->setCellValue('A' . $row, 'Generado el: ' . $data['generated_at']);
        $sheet->setCellValue('B' . $row, 'Período: ' . $data['date_from'] . ' a ' . $data['date_to']);
        
        $writer = new Xlsx($spreadsheet);
        $filename = "reporte_{$type}_" . date('Ymd') . ".xlsx";
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        
        $writer->save('php://output');
        exit;
    }
}