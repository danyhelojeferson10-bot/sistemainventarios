<?php
/**
 * Controlador de Autenticación
 * Maneja el login y logout de usuarios
 */

class AuthController {
    
    /**
     * Muestra el formulario de login
     */
    public function showLogin() {
        // Si ya está autenticado, redirigir al dashboard
        if (is_authenticated()) {
            redirect('/dashboard');
            return;
        }

        // NO consumir los mensajes flash aquí, dejar que la vista los maneje
        error_log('showLogin - Session flash disponibles: ' . print_r($_SESSION['flash'] ?? [], true));

        include APP_PATH . '/views/auth/login.php';
    }
    
    /**
     * Procesa el login
     */
    public function login() {
        error_log('=== INICIO LOGIN ===');
        error_log('REQUEST_METHOD: ' . $_SERVER['REQUEST_METHOD']);
        error_log('POST data: ' . print_r($_POST, true));

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            error_log('No es POST, redirigiendo...');
            redirect('/login');
            return;
        }

        // Verificar CSRF token
        error_log('Verificando CSRF token...');
        error_log('Token recibido: ' . ($_POST['_token'] ?? 'NONE'));
        error_log('Token en sesión: ' . ($_SESSION['csrf_token'] ?? 'NONE'));

        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            error_log('Token CSRF inválido');
            flash('error', 'Token de seguridad inválido. Por favor, intente nuevamente.');
            redirect('/login');
            return;
        }
        error_log('Token CSRF válido');

        // Sanitizar datos de entrada
        $username = Security::sanitizeString($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        error_log('Username: ' . $username);
        error_log('Password length: ' . strlen($password));

        // Validar campos requeridos
        if (empty($username) || empty($password)) {
            error_log('Campos vacíos');
            flash('error', 'Usuario y contraseña son obligatorios.');
            redirect('/login');
            return;
        }

        try {
            // Verificar si la cuenta está bloqueada
            error_log('Verificando cuenta bloqueada...');
            if (Security::isAccountLocked($username)) {
                error_log('Cuenta bloqueada');

                // Verificar si es un administrador con pregunta de seguridad
                $userModel = new User();
                $user = $userModel->findByUsername($username);

                if ($user && $user['nombre_rol'] === 'Administrador' && !empty($user['pregunta_seguridad'])) {
                    // Redirigir a página de desbloqueo con pregunta de seguridad
                    $_SESSION['unlock_username'] = $username;
                    redirect('/unlock-account');
                    return;
                }

                flash('error', 'Cuenta bloqueada por intentos fallidos. Intente más tarde o contacte al administrador.');
                redirect('/login');
                return;
            }

            // Intentar autenticar usuario
            error_log('Intentando autenticar...');
            $userModel = new User();
            $user = $userModel->authenticate($username, $password);

            error_log('Resultado autenticación: ' . ($user ? 'SUCCESS' : 'FAIL'));

            if ($user) {
                // Login exitoso
                error_log('Login exitoso, creando sesión...');
                $this->createUserSession($user);

                // Si marcó "recordarme", extender la sesión
                if ($remember) {
                    ini_set('session.cookie_lifetime', 30 * 24 * 60 * 60); // 30 días
                }

                flash('message', '¡Bienvenido, ' . $user['nombre'] . '!');
                error_log('Flash message establecido, redirigiendo a dashboard...');
                error_log('Session data: ' . print_r($_SESSION, true));
                redirect('/dashboard');
            } else {
                // Login fallido
                error_log('Login fallido, registrando intento...');
                Security::recordFailedLogin($username);
                flash('error', 'Usuario o contraseña incorrectos.');
                error_log('Flash error establecido: ' . $_SESSION['flash']['error']);
                error_log('Session antes de redirect: ' . print_r($_SESSION, true));
                redirect('/login');
            }

        } catch (Exception $e) {
            error_log('EXCEPCIÓN en login: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
            flash('error', 'Error interno del servidor. Intente nuevamente.');
            redirect('/login');
        }
    }
    
    /**
     * Cierra la sesión del usuario
     */
    public function logout() {
        // Registrar logout en auditoría si hay usuario autenticado
        if (is_authenticated()) {
            Security::logAudit(
                current_user()['id'],
                'LOGOUT',
                'usuarios',
                current_user()['id']
            );
        }
        
        // Destruir sesión
        session_unset();
        session_destroy();
        
        // Regenerar ID de sesión por seguridad
        session_start();
        session_regenerate_id(true);
        
        flash('message', 'Sesión cerrada correctamente.');
        redirect('/login');
    }
    
    /**
     * Crea la sesión del usuario autenticado
     */
    private function createUserSession($user) {
        // Regenerar ID de sesión por seguridad
        session_regenerate_id(true);
        
        // Establecer datos de sesión
        $_SESSION['user_id'] = $user['id_usuario'];
        $_SESSION['user_name'] = $user['nombre'];
        $_SESSION['user_email'] = $user['correo'];
        $_SESSION['user_username'] = $user['usuario'];
        $_SESSION['user_role'] = $user['nombre_rol'];
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
        
        // Registrar login en auditoría
        Security::logAudit(
            $user['id_usuario'],
            'LOGIN',
            'usuarios',
            $user['id_usuario'],
            null,
            [
                'ip' => Security::getClientIP(),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]
        );
    }
    
    /**
     * Middleware para verificar autenticación
     */
    public static function requireAuth() {
        if (!is_authenticated()) {
            flash('error', 'Debe iniciar sesión para acceder a esta página.');
            redirect('/login');
            exit;
        }
        
        // Verificar timeout de sesión
        $sessionLifetime = CONFIG['app']['session']['lifetime'];
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $sessionLifetime) {
            session_unset();
            session_destroy();
            flash('error', 'Su sesión ha expirado. Inicie sesión nuevamente.');
            redirect('/login');
            exit;
        }
        
        // Actualizar última actividad
        $_SESSION['last_activity'] = time();
    }
    
    /**
     * Middleware para verificar rol de administrador
     */
    public static function requireAdmin() {
        self::requireAuth();
        
        if (!has_role('Administrador')) {
            flash('error', 'No tiene permisos para acceder a esta página.');
            redirect('/dashboard');
            exit;
        }
    }
    
    /**
     * Cambia la contraseña del usuario actual
     */
    public function changePassword() {
        self::requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/dashboard');
            return;
        }
        
        // Verificar CSRF token
        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            redirect('/dashboard');
            return;
        }
        
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Validaciones
        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            flash('error', 'Todos los campos son obligatorios.');
            redirect('/dashboard');
            return;
        }
        
        if ($newPassword !== $confirmPassword) {
            flash('error', 'La nueva contraseña y su confirmación no coinciden.');
            redirect('/dashboard');
            return;
        }
        
        if (strlen($newPassword) < CONFIG['app']['security']['password_min_length']) {
            flash('error', 'La nueva contraseña debe tener al menos ' . CONFIG['app']['security']['password_min_length'] . ' caracteres.');
            redirect('/dashboard');
            return;
        }
        
        try {
            $userModel = new User();
            $currentUser = $userModel->findById(current_user()['id']);
            
            // Verificar contraseña actual
            if (!Security::verifyPassword($currentPassword, $currentUser['contraseña_hash'])) {
                flash('error', 'La contraseña actual es incorrecta.');
                redirect('/dashboard');
                return;
            }
            
            // Cambiar contraseña
            if ($userModel->changePassword(current_user()['id'], $newPassword)) {
                flash('message', 'Contraseña cambiada exitosamente.');
            } else {
                flash('error', 'Error al cambiar la contraseña.');
            }
            
        } catch (Exception $e) {
            error_log('Error al cambiar contraseña: ' . $e->getMessage());
            flash('error', 'Error interno del servidor.');
        }
        
        redirect('/dashboard');
    }

    /**
     * Muestra el formulario de desbloqueo con pregunta de seguridad
     */
    public function showUnlockAccount() {
        if (!isset($_SESSION['unlock_username'])) {
            redirect('/login');
            return;
        }

        $userModel = new User();
        $username = $_SESSION['unlock_username'];
        $question = $userModel->getSecurityQuestion($username);

        if (!$question) {
            flash('error', 'No hay pregunta de seguridad configurada. Contacte al administrador.');
            unset($_SESSION['unlock_username']);
            redirect('/login');
            return;
        }

        include APP_PATH . '/views/auth/unlock.php';
    }

    /**
     * Procesa el desbloqueo con pregunta de seguridad
     */
    public function unlockAccount() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['unlock_username'])) {
            redirect('/login');
            return;
        }

        // Verificar CSRF token
        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            redirect('/unlock-account');
            return;
        }

        $username = $_SESSION['unlock_username'];
        $answer = $_POST['answer'] ?? '';

        if (empty($answer)) {
            flash('error', 'Debe proporcionar una respuesta.');
            redirect('/unlock-account');
            return;
        }

        try {
            $userModel = new User();
            $user = $userModel->findByUsername($username);

            if (!$user) {
                flash('error', 'Usuario no encontrado.');
                unset($_SESSION['unlock_username']);
                redirect('/login');
                return;
            }

            // Verificar la respuesta de seguridad
            if ($userModel->verifySecurityAnswer($user['id_usuario'], $answer)) {
                // Desbloquear la cuenta
                $userModel->unlockUser($user['id_usuario']);

                // Limpiar sesión temporal
                unset($_SESSION['unlock_username']);

                flash('message', 'Cuenta desbloqueada exitosamente. Puede iniciar sesión ahora.');
                redirect('/login');
            } else {
                flash('error', 'Respuesta incorrecta. Intente nuevamente o contacte al administrador.');
                redirect('/unlock-account');
            }

        } catch (Exception $e) {
            error_log('Error al desbloquear cuenta: ' . $e->getMessage());
            flash('error', 'Error interno del servidor.');
            redirect('/unlock-account');
        }
    }

    /**
     * Muestra el formulario para configurar pregunta de seguridad
     */
    public function showSecurityQuestion() {
        self::requireAuth();
        include APP_PATH . '/views/auth/security-question.php';
    }

    /**
     * Guarda la pregunta de seguridad
     */
    public function saveSecurityQuestion() {
        self::requireAuth();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/dashboard');
            return;
        }

        // Verificar CSRF token
        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            redirect('/security-question');
            return;
        }

        $question = Security::sanitizeString($_POST['question'] ?? '');
        $answer = $_POST['answer'] ?? '';
        $confirmAnswer = $_POST['confirm_answer'] ?? '';

        // Validaciones
        if (empty($question) || empty($answer) || empty($confirmAnswer)) {
            flash('error', 'Todos los campos son obligatorios.');
            redirect('/security-question');
            return;
        }

        if ($answer !== $confirmAnswer) {
            flash('error', 'Las respuestas no coinciden.');
            redirect('/security-question');
            return;
        }

        if (strlen($answer) < 3) {
            flash('error', 'La respuesta debe tener al menos 3 caracteres.');
            redirect('/security-question');
            return;
        }

        try {
            $userModel = new User();
            if ($userModel->setSecurityQuestion(current_user()['id'], $question, $answer)) {
                flash('message', 'Pregunta de seguridad configurada exitosamente.');
            } else {
                flash('error', 'Error al configurar la pregunta de seguridad.');
            }
        } catch (Exception $e) {
            error_log('Error al configurar pregunta de seguridad: ' . $e->getMessage());
            flash('error', 'Error interno del servidor.');
        }

        redirect('/dashboard');
    }
}