<?php

class Router {
    private $routes = [];
    
    public function get($path, $controller, $action) {
        $this->routes['GET'][$path] = ['controller' => $controller, 'action' => $action];
    }
    
    public function post($path, $controller, $action) {
        $this->routes['POST'][$path] = ['controller' => $controller, 'action' => $action];
    }
    
    public function dispatch($method, $uri) {
        $uri = parse_url($uri, PHP_URL_PATH);
        
        $basePath = '/sistema-inventarios/public';
        if (strpos($uri, $basePath) === 0) {
            $uri = substr($uri, strlen($basePath));
        }
        
        $uri = '/' . trim($uri, '/');
        if ($uri === '//') {
            $uri = '/';
        }
        
        error_log("Dispatching: Method=$method, URI=$uri");
        error_log("Available routes: " . print_r(array_keys($this->routes[$method] ?? []), true));
        
        if (isset($_GET['debug'])) {
            echo "Método: $method, URI: $uri<br>";
            echo "Rutas disponibles: " . print_r(array_keys($this->routes[$method] ?? []), true) . "<br>";
        }
        
        if (isset($this->routes[$method][$uri])) {
            $route = $this->routes[$method][$uri];
            $controllerName = $route['controller'];
            $action = $route['action'];
            
            try {
                if (!class_exists($controllerName)) {
                    throw new Exception("Controlador $controllerName no encontrado");
                }
                
                $controller = new $controllerName();
                
                if (!method_exists($controller, $action)) {
                    throw new Exception("Método $action no encontrado en $controllerName");
                }
                
                return $controller->$action();
                
            } catch (Exception $e) {
                error_log("Error en dispatch: " . $e->getMessage());
                $this->showError(500, 'Error interno del servidor');
                return;
            }
        }
        
        error_log("404 Not Found: Method=$method, URI=$uri");
        $this->showError(404, 'Página no encontrada');
    }
    
    private function showError($code, $message) {
        http_response_code($code);
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Error <?= $code ?></title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
        </head>
        <body>
            <div class="container mt-5">
                <div class="row justify-content-center">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body text-center">
                                <h1 class="card-title text-danger">Error <?= $code ?></h1>
                                <p class="card-text"><?= $message ?></p>
                                <a href="<?= url('/') ?>" class="btn btn-primary">Volver al inicio</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </body>
        </html>
        <?php
    }
}


$router = new Router();

//públicas
$router->get('/', 'PublicController', 'home');
$router->get('/catalogo', 'PublicController', 'catalog');
$router->get('/cotizar', 'PublicController', 'quotationForm');
$router->post('/cotizar', 'PublicController', 'submitQuotation');
$router->get('/cotizacion-enviada', 'PublicController', 'success');
$router->get('/consult-document', 'PublicController', 'consultDocument');

//PDFs
$router->get('/pdf', 'PublicController', 'servePdf');

//carrito
$router->post('/add-to-cart', 'PublicController', 'addToCart');
$router->get('/get-cart', 'PublicController', 'getCart');
$router->post('/update-cart', 'PublicController', 'updateCart');
$router->post('/clear-cart', 'PublicController', 'clearCart');

//autenticación
$router->get('/login', 'AuthController', 'showLogin');
$router->post('/login', 'AuthController', 'login');
$router->get('/logout', 'AuthController', 'logout');
$router->post('/change-password', 'AuthController', 'changePassword');

// Pregunta de seguridad y desbloqueo
$router->get('/security-question', 'AuthController', 'showSecurityQuestion');
$router->post('/security-question', 'AuthController', 'saveSecurityQuestion');
$router->get('/unlock-account', 'AuthController', 'showUnlockAccount');
$router->post('/unlock-account', 'AuthController', 'unlockAccount');

// Rutas del panel administrativo 
$router->get('/dashboard', 'DashboardController', 'index');

// APIs para dashboard
$router->get('/api/stats', 'DashboardController', 'getStats');
$router->get('/api/charts', 'DashboardController', 'getCharts');

// Productos
$router->get('/productos', 'ProductController', 'index');
$router->get('/productos/crear', 'ProductController', 'create');
$router->post('/productos/crear', 'ProductController', 'store');
$router->get('/productos/editar', 'ProductController', 'edit');
$router->post('/productos/actualizar', 'ProductController', 'update');
$router->post('/productos/eliminar', 'ProductController', 'delete');
$router->get('/productos/exportar', 'ProductController', 'export');

// APIs para productos
$router->get('/api/productos/search', 'ProductController', 'search');
$router->get('/api/productos/by-code', 'ProductController', 'getByCode');

// Categorías
$router->get('/categorias', 'CategoryController', 'index');
$router->get('/categorias/crear', 'CategoryController', 'create');
$router->post('/categorias/crear', 'CategoryController', 'store');
$router->get('/categorias/editar', 'CategoryController', 'edit');
$router->post('/categorias/editar', 'CategoryController', 'update');
$router->post('/categorias/eliminar', 'CategoryController', 'delete');

//inventario
$router->get('/inventario', 'InventoryController', 'index');
$router->get('/inventario/movimiento', 'InventoryController', 'movement');
$router->post('/inventario/movimiento', 'InventoryController', 'processMovement');
$router->post('/inventario/anular', 'InventoryController', 'cancelMovement');

//Clientes
$router->get('/clientes', 'ClientController', 'index');
$router->get('/clientes/crear', 'ClientController', 'create');
$router->post('/clientes/crear', 'ClientController', 'store');
$router->get('/clientes/editar', 'ClientController', 'edit');
$router->post('/clientes/editar', 'ClientController', 'update');
$router->post('/clientes/eliminar', 'ClientController', 'delete');

//Cotizaciones
$router->get('/cotizaciones', 'QuotationController', 'index');
$router->get('/cotizaciones/detalle', 'QuotationController', 'detail');
$router->post('/cotizaciones/cambiar-estado', 'QuotationController', 'changeStatus');
$router->post('/cotizaciones/eliminar', 'QuotationController', 'delete');

//Reportes
$router->get('/reportes', 'ReportController', 'index');
$router->post('/reportes/generar', 'ReportController', 'generate');

//Usuarios
$router->get('/usuarios', 'UserController', 'index');
$router->get('/usuarios/crear', 'UserController', 'create');
$router->post('/usuarios/crear', 'UserController', 'store');
$router->get('/usuarios/editar', 'UserController', 'edit');
$router->post('/usuarios/actualizar', 'UserController', 'update');
$router->post('/usuarios/eliminar', 'UserController', 'delete');
$router->post('/usuarios/desbloquear', 'UserController', 'unlock');

return $router;