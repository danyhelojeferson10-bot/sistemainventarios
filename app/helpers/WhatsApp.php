<?php
/**
 * Clase WhatsApp
 * Maneja el envío de cotizaciones por WhatsApp
 */

class WhatsApp {
    
    /**
     * Genera un enlace para enviar mensaje por WhatsApp
     */
    public static function generateQuotationLink($quotation, $client, $products, $pdfFilename = null) {
        $phone = CONFIG['app']['whatsapp']['admin_phone'];
        $messageTemplate = CONFIG['app']['whatsapp']['message_template'];
        $baseUrl = CONFIG['app']['app_url'];
        
        // Formatear lista de productos
        $productsList = self::formatProductsList($products);
        
        // Formatear documento
        $documento = $client['tipo_documento'] . ': ' . $client['numero_documento'];
        
        // Generar URL directa al PDF (con query param ?file=)
        $pdfUrl = '';
        if ($pdfFilename) {
            $pdfUrl = $baseUrl . '/pdf?file=' . urlencode($pdfFilename);
        } else {
            $pdfUrl = 'No disponible';
        }
        
        // Crear mensaje usando el template
        $message = sprintf(
            $messageTemplate,
            $quotation['id_cotizacion'],
            $client['nombre'],
            $client['telefono'] ?? 'No especificado',
            $documento,
            $productsList,
            date('d/m/Y H:i', strtotime($quotation['fecha'])),
            $pdfUrl
        );
        
        // Codificar mensaje para URL
        $encodedMessage = urlencode($message);
        
        // Limpiar número de teléfono (remover espacios, guiones, etc.)
        $cleanPhone = self::cleanPhoneNumber($phone);
        
        // Generar enlace de WhatsApp
        $whatsappUrl = "https://api.whatsapp.com/send?phone={$cleanPhone}&text={$encodedMessage}";
        
        return $whatsappUrl;
    }
    
    /**
     * Formatea la lista de productos para el mensaje
     */
    private static function formatProductsList($products) {
        $productsList = "";
        $counter = 1;
        
        foreach ($products as $product) {
            $productsList .= "{$counter}. {$product['codigo']} - {$product['nombre']}\n";
            $productsList .= "   Cantidad: {$product['cantidad']}\n\n";
            $counter++;
        }
        
        return trim($productsList);
    }
    
    /**
     * Limpia el número de teléfono para WhatsApp
     */
    private static function cleanPhoneNumber($phone) {
        // Remover espacios, guiones, paréntesis
        $cleanPhone = preg_replace('/[\s\-\(\)]/', '', $phone);
        
        // Si no empieza con +, agregar código de país de Perú
        if (!str_starts_with($cleanPhone, '+')) {
            if (str_starts_with($cleanPhone, '51')) {
                $cleanPhone = '+' . $cleanPhone;
            } elseif (str_starts_with($cleanPhone, '9')) {
                $cleanPhone = '+51' . $cleanPhone;
            } else {
                $cleanPhone = '+51' . $cleanPhone;
            }
        }
        
        return $cleanPhone;
    }
    
    /**
     * Valida el formato del número de WhatsApp
     */
    public static function isValidWhatsAppNumber($phone) {
        $cleanPhone = self::cleanPhoneNumber($phone);
        
        // Validar formato internacional
        return preg_match('/^\+[1-9]\d{1,14}$/', $cleanPhone);
    }
    
    /**
     * Genera enlace básico de WhatsApp (sin mensaje predefinido)
     */
    public static function generateBasicLink($phone, $message = '') {
        $cleanPhone = self::cleanPhoneNumber($phone);
        $encodedMessage = urlencode($message);
        
        return "https://api.whatsapp.com/send?phone={$cleanPhone}" . 
               ($message ? "&text={$encodedMessage}" : '');
    }
    
    /**
     * Genera mensaje personalizado para cotización
     */
    public static function generateCustomMessage($data) {
        $message = "🛠️ Cotización - Sistema de Inventarios\n\n";
        
        if (isset($data['cliente'])) {
            $message .= "👤 Cliente: {$data['cliente']}\n";
        }
        
        if (isset($data['telefono'])) {
            $message .= "📱 Teléfono: {$data['telefono']}\n";
        }
        
        if (isset($data['documento'])) {
            $message .= "🆔 Documento: {$data['documento']}\n";
        }
        
        if (isset($data['productos'])) {
            $message .= "\n📦 Productos:\n";
            foreach ($data['productos'] as $i => $producto) {
                $num = $i + 1;
                $message .= "{$num}. {$producto['codigo']} - {$producto['nombre']}\n";
                $message .= "   Cantidad: {$producto['cantidad']}\n";
            }
        }
        
        $message .= "\n📅 Fecha: " . date('d/m/Y H:i');
        $message .= "\n\nGracias por su preferencia.";
        
        return $message;
    }
    
    /**
     * Obtiene el estado de un enlace de WhatsApp (básico)
     */
    public static function getLinkStatus($url) {
        // Esta función podría expandirse para integrar con WhatsApp Business API
        // Por ahora solo verifica que el enlace sea válido
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
    
    /**
     * Genera enlace con información de contacto de la empresa
     */
    public static function generateContactLink() {
        $phone = CONFIG['app']['whatsapp']['admin_phone'];
        $cleanPhone = self::cleanPhoneNumber($phone);
        
        $message = "Hola, me interesa obtener información sobre sus productos y servicios.";
        $encodedMessage = urlencode($message);
        
        return "https://api.whatsapp.com/send?phone={$cleanPhone}&text={$encodedMessage}";
    }
    
    /**
     * Formatea un número de teléfono para mostrar
     */
    public static function formatPhoneForDisplay($phone) {
        $cleanPhone = self::cleanPhoneNumber($phone);
        
        // Si es número peruano (+519xxxxxxxx)
        if (preg_match('/^\+519(\d{8})$/', $cleanPhone, $matches)) {
            return '+51 ' . substr($matches[1], 0, 3) . ' ' . substr($matches[1], 3, 3) . ' ' . substr($matches[1], 6, 3);
        }
        
        return $cleanPhone;
    }
}