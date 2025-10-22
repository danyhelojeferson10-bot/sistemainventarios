<?php
/**
 * Controlador Frontal - Punto de entrada de la aplicación
 * 
 * Este archivo maneja todas las requests y las dirige al controlador apropiado
 */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', 'C:/xampp/php/logs/php_error_log');  // Ruta de XAMPP

// Configurar el timezone
date_default_timezone_set('America/Lima');

// Definir constantes
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('CONFIG_PATH', ROOT_PATH . '/config');
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('PUBLIC_PATH', __DIR__);

// Autoload de clases (simple)
spl_autoload_register(function ($class) {
    $directories = [
        APP_PATH . '/models/',
        APP_PATH . '/controllers/',
        APP_PATH . '/helpers/'
    ];
    
    foreach ($directories as $directory) {
        $file = $directory . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Cargar configuración
$config = [];
$configFiles = ['database', 'app'];
foreach ($configFiles as $configFile) {
    $configPath = CONFIG_PATH . '/' . $configFile . '.php';
    if (file_exists($configPath)) {
        $config[$configFile] = require $configPath;
    }
}

// Hacer la configuración disponible globalmente
define('CONFIG', $config);

// Configurar sesión
if (isset(CONFIG['app']['session'])) {
    $sessionConfig = CONFIG['app']['session'];
    ini_set('session.cookie_lifetime', $sessionConfig['lifetime']);
    ini_set('session.cookie_httponly', $sessionConfig['httponly'] ? 1 : 0);
    ini_set('session.cookie_secure', $sessionConfig['secure'] ? 1 : 0);
    ini_set('session.cookie_samesite', $sessionConfig['samesite']);
    session_name($sessionConfig['name']);
}

// Iniciar sesión solo si no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Función helper para generar URLs
function url($path = '') {
    $baseUrl = rtrim(CONFIG['app']['app_url'], '/');
    return $baseUrl . '/' . ltrim($path, '/');
}

// Función helper para generar token CSRF
function csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Función helper para verificar token CSRF
function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Función helper para verificar si el usuario está autenticado
function is_authenticated() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Función helper para verificar rol
function has_role($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

// Función helper para obtener datos del usuario actual
function current_user() {
    if (is_authenticated()) {
        return [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'] ?? '',
            'email' => $_SESSION['user_email'] ?? '',
            'username' => $_SESSION['user_username'] ?? '',
            'role' => $_SESSION['user_role'] ?? ''
        ];
    }
    return null;
}

// Función helper para redireccionar
function redirect($path) {
    header('Location: ' . url($path));
    exit;
}

// Función helper para mostrar mensajes flash
function flash($key, $message = null) {
    if ($message === null) {
        // Obtener mensaje
        if (isset($_SESSION['flash'][$key])) {
            $msg = $_SESSION['flash'][$key];
            unset($_SESSION['flash'][$key]);
            return $msg;
        }
        return null;
    } else {
        // Establecer mensaje
        $_SESSION['flash'][$key] = $message;
    }
}

try {
    // Inicializar base de datos y crear usuario administrador por defecto
   try {
    // Inicializar base de datos y crear usuario administrador por defecto
    $db = new Database();
    // Crear usuario admin si no existe
    try {
        User::createDefaultAdmin();
    } catch (Exception $e) {
        error_log('Error al crear usuario administrador por defecto: ' . $e->getMessage());
        // Opcional: Continuar ejecución en lugar de fallar
        // throw $e; // Descomentar si deseas que el error detenga la aplicación
    }
} catch (Exception $dbError) {
    error_log('Error de base de datos: ' . $dbError->getMessage());
}
    
    // Cargar el sistema de rutas
    $router = require ROOT_PATH . '/routes.php';
    
    // Obtener método y URI
    $method = $_SERVER['REQUEST_METHOD'];
    $uri = $_SERVER['REQUEST_URI'];
    
    // Remover parámetros GET de la URI
    $uri = strtok($uri, '?');
    
    // Si estamos en un subdirectorio, removerlo de la URI
    $scriptName = $_SERVER['SCRIPT_NAME'];
    $scriptDir = dirname($scriptName);
    if ($scriptDir !== '/' && strpos($uri, $scriptDir) === 0) {
        $uri = substr($uri, strlen($scriptDir));
    }
    
    // Debug de rutas
    error_log("Método: $method, URI: $uri");
    
    // Dispatch de la ruta
    $router->dispatch($method, $uri);
    
} catch (Exception $e) {
    // Log del error
    error_log('Error en la aplicación: ' . $e->getMessage());
    error_log('Stack trace: ' . $e->getTraceAsString());
    
    // Mostrar página de error amigable
    http_response_code(500);
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Error del Servidor</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body>
        <div class="container mt-5">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body text-center">
                            <h1 class="card-title text-danger">¡Oops!</h1>
                            <p class="card-text">Ha ocurrido un error interno del servidor.</p>
                            <p class="card-text"><small class="text-muted">Detalles del error: <?= htmlspecialchars($e->getMessage()) ?></small></p>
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