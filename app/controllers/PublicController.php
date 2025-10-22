    <?php
    /**
     * Controlador Público
     * Maneja las páginas públicas del catálogo y cotizaciones
     */
    use Dompdf\Dompdf;
    class PublicController {

        /**
         * Muestra la página de inicio con información de la empresa
         */
        public function home() {
            // Obtener algunas estadísticas básicas
            try {
                $productModel = new Product();
                $categoryModel = new Category();

                $totalProducts = $productModel->count();
                $categoriesCount = count($categoryModel->getAll());

                include APP_PATH . '/views/public/home.php';

            } catch (Exception $e) {
                error_log('Error en página de inicio: ' . $e->getMessage());
                $totalProducts = 0;
                $categoriesCount = 0;
                include APP_PATH . '/views/public/home.php';
            }
        }

        /**
         * Muestra el catálogo público de productos
         */
        public function catalog() {
            try {
                $productModel = new Product();
                $categoryModel = new Category();
                
                // Parámetros de filtrado
                $search = Security::sanitizeString($_GET['search'] ?? '');
                $categoryId = Security::sanitizeInt($_GET['categoria'] ?? '');
                
                // Obtener productos del catálogo público (solo con stock)
                $products = $productModel->getPublicCatalog($search, $categoryId ?: null);
                
                // Obtener categorías públicas (que tienen productos con stock)
                $categories = $categoryModel->getPublicCategories();
                
                // Agrupar productos por categoría
                $productsByCategory = [];
                foreach ($products as $product) {
                    $categoryName = $product['nombre_categoria'];
                    if (!isset($productsByCategory[$categoryName])) {
                        $productsByCategory[$categoryName] = [];
                    }
                    $productsByCategory[$categoryName][] = $product;
                }
                
                include APP_PATH . '/views/public/catalog.php';
                
            } catch (Exception $e) {
                error_log('Error en catálogo público: ' . $e->getMessage());
                $products = [];
                $categories = [];
                $productsByCategory = [];
                include APP_PATH . '/views/public/catalog.php';
            }
        }
        
        /**
         * Muestra el formulario de cotización
         */
        public function quotationForm() {
            // Obtener productos seleccionados del carrito (desde session)
            $cartProducts = $_SESSION['cart'] ?? [];
            
            if (empty($cartProducts)) {
                flash('error', 'No hay productos seleccionados para cotizar.');
                redirect('/');
                return;
            }
            
            // Validar productos del carrito
            $validatedProducts = $this->validateCartProducts($cartProducts);
            
            if (empty($validatedProducts)) {
                unset($_SESSION['cart']);
                flash('error', 'Los productos seleccionados ya no están disponibles.');
                redirect('/');
                return;
            }
            
            // Datos del formulario (en caso de error de validación)
            $formData = flash('form_data') ?? [];
            $errors = flash('validation_errors') ?? [];
            
            include APP_PATH . '/views/public/quotation.php';
        }
        
        /**
         * Procesa el envío de cotización
         */
        public function submitQuotation() {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                redirect('/');
                return;
            }
            
            // Verificar CSRF token
            if (!verify_csrf_token($_POST['_token'] ?? '')) {
                flash('error', 'Token de seguridad inválido.');
                redirect('/cotizar');
                return;
            }
            
            // Verificar que hay productos en el carrito
            $cartProducts = $_SESSION['cart'] ?? [];
            if (empty($cartProducts)) {
                flash('error', 'No hay productos seleccionados para cotizar.');
                redirect('/');
                return;
            }
            
            // Sanitizar datos del cliente
            $clientData = [
                'nombre' => Security::sanitizeString($_POST['nombre'] ?? ''),
                'tipo_documento' => Security::sanitizeString($_POST['tipo_documento'] ?? ''),
                'numero_documento' => Security::sanitizeString($_POST['numero_documento'] ?? ''),
                'direccion' => Security::sanitizeString($_POST['direccion'] ?? ''),
                'telefono' => Security::sanitizeString($_POST['telefono'] ?? ''),
                'correo' => Security::sanitizeEmail($_POST['correo'] ?? '')
            ];
            
            // Validar datos del cliente
            $validator = Client::validateClientData($clientData);
            
            if ($validator->hasErrors()) {
                flash('validation_errors', $validator->getErrors());
                flash('form_data', $clientData);
                redirect('/cotizar');
                return;
            }
            
            try {
                // Validar productos del carrito
                $validatedProducts = $this->validateCartProducts($cartProducts);
                
                if (empty($validatedProducts)) {
                    unset($_SESSION['cart']);
                    flash('error', 'Los productos seleccionados ya no están disponibles.');
                    redirect('/');
                    return;
                }
                
                // Crear o obtener cliente
                $clientModel = new Client();
                $clientId = $clientModel->findOrCreate($clientData);
                
                if (!$clientId) {
                    flash('error', 'Error al procesar los datos del cliente.');
                    flash('form_data', $clientData);
                    redirect('/cotizar');
                    return;
                }
                
                // Crear cotización
                $quotationModel = new Quotation();
                $quotationId = $quotationModel->create($clientId, $validatedProducts, 'whatsapp');
                
                if (!$quotationId) {
                    flash('error', 'Error al crear la cotización.');
                    flash('form_data', $clientData);
                    redirect('/cotizar');
                    return;
                }
                
                // Obtener datos completos para WhatsApp y PDF
                $quotation = $quotationModel->findById($quotationId);
                $client = $clientModel->findById($clientId);
                
                // Generar PDF de cotización
                $pdfFilename = $this->generateQuotationPDF($quotationId, $client, $validatedProducts, $quotation);
                
                // Generar enlace de WhatsApp con mención al PDF
                $whatsappUrl = WhatsApp::generateQuotationLink($quotation, $client, $validatedProducts, $pdfFilename);
                
                // Limpiar carrito
                unset($_SESSION['cart']);
                
                // Guardar URL de WhatsApp en sesión para la página de éxito
                $_SESSION['whatsapp_url'] = $whatsappUrl;
                $_SESSION['quotation_id'] = $quotationId;
                
                redirect('/cotizacion-enviada');
                
            } catch (Exception $e) {
                error_log('Error procesando cotización: ' . $e->getMessage());
                flash('error', 'Error interno del servidor. Intente nuevamente.');
                flash('form_data', $clientData);
                redirect('/cotizar');
            }
        }
        
        /**
         * Genera y guarda PDF de cotización
         */
        private function generateQuotationPDF($quotationId, $client, $products, $quotation) {
            require_once ROOT_PATH . '/vendor/autoload.php';
        
            
            $dompdf = new Dompdf();
            
            ob_start();
            include APP_PATH . '/views/public/quotation_pdf.php';
            $html = ob_get_clean();
            
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            
            $filename = "cotizacion_{$quotationId}_" . date('Ymd_His') . ".pdf";
            $pdfPath = ROOT_PATH . '/storage/quotations/' . $filename;
            
            // Crear directorio si no existe
            $dir = dirname($pdfPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            
            file_put_contents($pdfPath, $dompdf->output());
            
            // Guardar ruta del PDF en la cotización para referencia
            $quotationModel = new Quotation();
            $quotationModel->updatePdfPath($quotationId, $filename);
            
            return $filename;
        }
        
        /**
         * Página de éxito después de enviar cotización
         */
        public function success() {
            $whatsappUrl = $_SESSION['whatsapp_url'] ?? null;
            $quotationId = $_SESSION['quotation_id'] ?? null;
            
            // Limpiar datos de sesión
            unset($_SESSION['whatsapp_url']);
            unset($_SESSION['quotation_id']);
            
            if (!$whatsappUrl || !$quotationId) {
                redirect('/');
                return;
            }
            
            include APP_PATH . '/views/public/success.php';
        }
        
        /**
         * Sirve archivos PDF de cotizaciones (acceso público directo)
         */
        public function servePdf() {
            $filename = Security::sanitizeString($_GET['file'] ?? '');
            
            if (empty($filename)) {
                http_response_code(400);
                echo 'Nombre de archivo requerido.';
                return;
            }
            
            // Validar que sea un PDF válido (evitar path traversal)
            if (!preg_match('/^[a-zA-Z0-9_-]+\.pdf$/', $filename)) {
                http_response_code(400);
                echo 'Nombre de archivo inválido.';
                return;
            }
            
            $pdfPath = ROOT_PATH . '/storage/quotations/' . $filename;
            
            if (!file_exists($pdfPath)) {
                http_response_code(404);
                echo 'PDF no encontrado.';
                return;
            }
            
            // Verificar que sea un PDF real
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $pdfPath);
            finfo_close($finfo);
            
            if ($mimeType !== 'application/pdf') {
                http_response_code(400);
                echo 'Archivo no es un PDF válido.';
                return;
            }
            
            // Servir el PDF inline (para ver en navegador) o attachment
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $filename . '"');
            header('Content-Length: ' . filesize($pdfPath));
            header('Cache-Control: public, max-age=3600'); // Cache por 1 hora
            
            readfile($pdfPath);
            exit;
        }
        
        /**
         * API para agregar producto al carrito (AJAX)
         */
        public function addToCart() {
            header('Content-Type: application/json');
            
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'error' => 'Método no válido']);
                return;
            }
            
            // Verificar CSRF token
            if (!verify_csrf_token($_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
                echo json_encode(['success' => false, 'error' => 'Token de seguridad inválido']);
                return;
            }
            
            $codigo = Security::sanitizeString($_POST['codigo'] ?? '');
            $cantidad = max(1, (int)($_POST['cantidad'] ?? 1));
            
            if (empty($codigo)) {
                echo json_encode(['success' => false, 'error' => 'Código de producto requerido']);
                return;
            }
            
            try {
                // Verificar que el producto existe y tiene stock
                $productModel = new Product();
                $product = $productModel->findByCode($codigo);
                
                if (!$product) {
                    echo json_encode(['success' => false, 'error' => 'Producto no encontrado']);
                    return;
                }
                
                if ($product['stock'] < $cantidad) {
                    echo json_encode(['success' => false, 'error' => 'Stock insuficiente']);
                    return;
                }
                
                // Inicializar carrito si no existe
                if (!isset($_SESSION['cart'])) {
                    $_SESSION['cart'] = [];
                }
                
                // Agregar o actualizar producto en carrito
                $found = false;
                foreach ($_SESSION['cart'] as &$cartItem) {
                    if ($cartItem['codigo'] === $codigo) {
                        $newQuantity = $cartItem['cantidad'] + $cantidad;
                        
                        // Verificar que no exceda el stock
                        if ($newQuantity > $product['stock']) {
                            $cartItem['cantidad'] = $product['stock'];
                        } else {
                            $cartItem['cantidad'] = $newQuantity;
                        }
                        
                        $found = true;
                        break;
                    }
                }
                
                if (!$found) {
                    $_SESSION['cart'][] = [
                        'codigo' => $product['codigo'],
                        'nombre' => $product['nombre'],
                        'cantidad' => min($cantidad, $product['stock']),
                        'stock_disponible' => $product['stock']
                    ];
                }
                
                // Contar total de productos en carrito
                $totalItems = 0;
                foreach ($_SESSION['cart'] as $item) {
                    $totalItems += $item['cantidad'];
                }
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Producto agregado al carrito',
                    'cart_count' => $totalItems
                ]);
                
            } catch (Exception $e) {
                error_log('Error agregando al carrito: ' . $e->getMessage() . ' | Código: ' . $codigo . ' | Cantidad: ' . $cantidad);
                echo json_encode(['success' => false, 'error' => 'Error interno del servidor']);
            }
        }
        
        /**
         * API para obtener contenido del carrito (AJAX)
         */
        public function getCart() {
            header('Content-Type: application/json');
            
            try {
                $cart = $_SESSION['cart'] ?? [];
                
                // Validar productos del carrito
                $validatedCart = $this->validateCartProducts($cart);
                
                // Actualizar carrito en sesión
                $_SESSION['cart'] = $validatedCart;
                
                $totalItems = 0;
                foreach ($validatedCart as $item) {
                    $totalItems += $item['cantidad'];
                }
                
                echo json_encode([
                    'success' => true,
                    'items' => $validatedCart,
                    'count' => $totalItems
                ]);
                
            } catch (Exception $e) {
                error_log('Error en getCart: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());
                echo json_encode(['success' => false, 'error' => 'Error al cargar el carrito']);
            }
        }
        
        /**
         * API para actualizar cantidad en carrito (AJAX)
         */
        public function updateCart() {
            header('Content-Type: application/json');
            
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'error' => 'Método no válido']);
                return;
            }
            
            // Verificar CSRF token
            if (!verify_csrf_token($_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
                echo json_encode(['success' => false, 'error' => 'Token de seguridad inválido']);
                return;
            }
            
            $codigo = Security::sanitizeString($_POST['codigo'] ?? '');
            $cantidad = max(0, (int)($_POST['cantidad'] ?? 0));
            
            if (empty($codigo)) {
                echo json_encode(['success' => false, 'error' => 'Código requerido']);
                return;
            }
            
            try {
                $cart = $_SESSION['cart'] ?? [];
                
                if ($cantidad == 0) {
                    // Remover producto del carrito
                    $_SESSION['cart'] = array_values(array_filter($cart, function($item) use ($codigo) {
                        return $item['codigo'] !== $codigo;
                    }));
                } else {
                    // Validar stock
                    $productModel = new Product();
                    $product = $productModel->findByCode($codigo);
                    
                    if (!$product) {
                        echo json_encode(['success' => false, 'error' => 'Producto no encontrado']);
                        return;
                    }
                    
                    if ($cantidad > $product['stock']) {
                        echo json_encode(['success' => false, 'error' => 'Cantidad excede el stock disponible']);
                        return;
                    }
                    
                    // Actualizar cantidad
                    foreach ($_SESSION['cart'] as &$cartItem) {
                        if ($cartItem['codigo'] === $codigo) {
                            $cartItem['cantidad'] = $cantidad;
                            $cartItem['stock_disponible'] = $product['stock'];
                            break;
                        }
                    }
                    
                    // Reindexar array
                    $_SESSION['cart'] = array_values($_SESSION['cart']);
                }
                
                echo json_encode(['success' => true, 'message' => 'Carrito actualizado']);
                
            } catch (Exception $e) {
                error_log('Error actualizando carrito: ' . $e->getMessage() . ' | Código: ' . $codigo . ' | Cantidad: ' . $cantidad);
                echo json_encode(['success' => false, 'error' => 'Error interno del servidor']);
            }
        }
        
        /**
         * API para limpiar carrito (AJAX)
         */
        public function clearCart() {
            header('Content-Type: application/json');
            
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'error' => 'Método no válido']);
                return;
            }
            
            // Verificar CSRF token
            if (!verify_csrf_token($_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
                echo json_encode(['success' => false, 'error' => 'Token de seguridad inválido']);
                return;
            }
            
            unset($_SESSION['cart']);
            echo json_encode(['success' => true, 'message' => 'Carrito vaciado']);
        }
        
        public function consultDocument() {
        header('Content-Type: application/json; charset=utf-8');

        $tipo = Security::sanitizeString($_GET['tipo'] ?? '');
        $numero = Security::sanitizeString($_GET['numero'] ?? '');

        if (!in_array($tipo, ['DNI', 'RUC']) || empty($numero)) {
            echo json_encode(['success' => false, 'error' => 'Parámetros inválidos: tipo debe ser DNI o RUC, y número no puede estar vacío'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $expectedLen = $tipo === 'DNI' ? 8 : 11;
        if (!ctype_digit($numero) || strlen($numero) !== $expectedLen) {
            echo json_encode(['success' => false, 'error' => "$tipo debe tener exactamente $expectedLen dígitos numéricos"], JSON_UNESCAPED_UNICODE);
            return;
        }

        $result = ['success' => false, 'error' => 'No se pudo consultar el documento'];

        try {
            // Tu token real de apisperu.com
            $token = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJlbWFpbCI6ImRhbnloZWxvbWVuZG96YTEwQGdtYWlsLmNvbSJ9.h7poFN7TLLphvkjj6ArGzu-x4nrKN1cjynmTITKkcX4';
            
            // URL correcta según la documentación que proporcionaste
            $tipoLower = strtolower($tipo); // convierte DNI->dni, RUC->ruc
            $url = "https://dniruc.apisperu.com/api/v1/{$tipoLower}/{$numero}?token={$token}";
            
            error_log("Consultando API: $url");
            
            // Configurar cURL
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_HTTPHEADER => [
                    'User-Agent: SistemaInventarios/1.0',
                    'Accept: application/json',
                    'Content-Type: application/json'
                ],
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            error_log("API Response - HTTP: $httpCode, Error: $curlError, Response: " . substr($response ?? '', 0, 500));
            
            if ($response === false) {
                $result['error'] = "Error de conexión: $curlError";
            } elseif ($httpCode === 200) {
                $data = json_decode($response, true);
                
                if (is_array($data)) {
                    if ($tipo === 'DNI') {
                        // Para DNI, buscar nombre completo o construir desde partes
                        $nombre = '';
                        
                        // Intentar obtener nombre completo directamente
                        if (!empty($data['nombre'])) {
                            $nombre = trim($data['nombre']);
                        } elseif (!empty($data['nombres'])) {
                            $nombre = trim($data['nombres']);
                            if (!empty($data['apellidoPaterno'])) {
                                $nombre .= ' ' . trim($data['apellidoPaterno']);
                            }
                            if (!empty($data['apellidoMaterno'])) {
                                $nombre .= ' ' . trim($data['apellidoMaterno']);
                            }
                        }
                        
                        if (!empty($nombre)) {
                            $result = ['success' => true, 'nombre' => $nombre];
                        } else {
                            $result = ['success' => false, 'error' => 'No se encontraron datos del nombre.'];
                        }
                        
                    } else { // RUC
                        $razonSocial = '';
                        
                        // Buscar razón social en diferentes campos posibles
                        if (!empty($data['razonSocial'])) {
                            $razonSocial = trim($data['razonSocial']);
                        } elseif (!empty($data['razon_social'])) {
                            $razonSocial = trim($data['razon_social']);
                        } elseif (!empty($data['nombre'])) {
                            $razonSocial = trim($data['nombre']);
                        }
                        
                        if (!empty($razonSocial)) {
                            $result = ['success' => true, 'nombre' => $razonSocial];
                        } else {
                            $result = ['success' => false, 'error' => 'No se encontró la razón social.'];
                        }
                    }
                } else {
                    $result = ['success' => false, 'error' => 'Respuesta de API inválida.'];
                }
            } else {
                // Manejar códigos de error HTTP
                if ($httpCode === 401 || $httpCode === 403) {
                    $result['error'] = 'Token inválido o sin permisos (HTTP ' . $httpCode . ').';
                } elseif ($httpCode === 404) {
                    $result['error'] = 'Documento no encontrado.';
                } elseif ($httpCode === 429) {
                    $result['error'] = 'Límite de consultas alcanzado (HTTP 429).';
                } else {
                    $result['error'] = "Error HTTP $httpCode. Servicio no disponible.";
                }
            }
            
        } catch (Exception $e) {
            error_log("Exception in consultDocument: " . $e->getMessage());
            $result['error'] = 'Error interno del servidor.';
        }

        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }
        
        /**
         * Valida los productos del carrito contra la base de datos
         */
        private function validateCartProducts($cartProducts) {
            if (empty($cartProducts)) {
                return [];
            }
            
            $validatedProducts = [];
            $productModel = new Product();
            
            foreach ($cartProducts as $cartItem) {
                try {
                    $product = $productModel->findByCode($cartItem['codigo']);
                    
                    if ($product && $product['stock'] > 0) {
                        $validatedProducts[] = [
                            'codigo' => $product['codigo'],
                            'nombre' => $product['nombre'],
                            'cantidad' => min($cartItem['cantidad'], $product['stock']),
                            'stock_disponible' => $product['stock']
                        ];
                    }
                } catch (Exception $e) {
                    error_log('Error validando producto en carrito: ' . $e->getMessage() . ' | Código: ' . ($cartItem['codigo'] ?? 'N/A') . ' | Trace: ' . $e->getTraceAsString());
                    continue;
                }
            }
            
            return $validatedProducts;
        }
    }