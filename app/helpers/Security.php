<?php
/**
 * Clase Security
 * Proporciona funcionalidades de seguridad para la aplicación
 */

class Security {
    
    /**
     * Sanitiza una cadena de texto
     */
    public static function sanitizeString($input) {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Sanitiza un email
     */
    public static function sanitizeEmail($email) {
        return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
    }
    
    /**
     * Sanitiza un número entero
     */
    public static function sanitizeInt($input) {
        return filter_var($input, FILTER_SANITIZE_NUMBER_INT);
    }
    
    /**
     * Sanitiza un número decimal
     */
    public static function sanitizeFloat($input) {
        return filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    }
    
    /**
     * Genera un hash de contraseña seguro
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
    
    /**
     * Verifica una contraseña contra su hash
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Genera un token CSRF
     */
    public static function generateCSRFToken() {
        return bin2hex(random_bytes(32));
    }
    
    /**
     * Verifica un token CSRF
     */
    public static function verifyCSRFToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Escapa datos para output seguro
     */
    public static function escape($data) {
        if (is_array($data)) {
            return array_map([self::class, 'escape'], $data);
        }
        return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Valida y sanitiza datos de entrada
     */
    public static function sanitizeInput($data, $type = 'string') {
        switch ($type) {
            case 'string':
                return self::sanitizeString($data);
            case 'email':
                return self::sanitizeEmail($data);
            case 'int':
                return self::sanitizeInt($data);
            case 'float':
                return self::sanitizeFloat($data);
            default:
                return self::sanitizeString($data);
        }
    }
    
    /**
     * Registra un intento de login fallido
     */
    public static function recordFailedLogin($username) {
        $db = new Database();
        $stmt = $db->prepare("UPDATE usuarios SET intentos_fallidos = intentos_fallidos + 1, bloqueo_hasta = IF(intentos_fallidos >= ?, DATE_ADD(NOW(), INTERVAL ? SECOND), NULL) WHERE usuario = ?");
        $stmt->execute([
            CONFIG['app']['security']['max_login_attempts'] - 1,
            CONFIG['app']['security']['lockout_duration'],
            $username
        ]);
    }
    
    /**
     * Verifica si una cuenta está bloqueada
     */
    public static function isAccountLocked($username) {
        $db = new Database();
        $stmt = $db->prepare("SELECT intentos_fallidos, bloqueo_hasta FROM usuarios WHERE usuario = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user) {
            if ($user['bloqueo_hasta'] && strtotime($user['bloqueo_hasta']) > time()) {
                return true;
            }
            
            if ($user['intentos_fallidos'] >= CONFIG['app']['security']['max_login_attempts']) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Resetea los intentos de login fallidos
     */
    public static function resetFailedLogins($username) {
        $db = new Database();
        $stmt = $db->prepare("UPDATE usuarios SET intentos_fallidos = 0, bloqueo_hasta = NULL WHERE usuario = ?");
        $stmt->execute([$username]);
    }
    
    /**
     * Obtiene la IP del cliente
     */
    public static function getClientIP() {
        $ip_fields = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
        
        foreach ($ip_fields as $field) {
            if (!empty($_SERVER[$field])) {
                $ips = explode(',', $_SERVER[$field]);
                return trim($ips[0]);
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    /**
     * Registra una acción en la auditoría
     */
    public static function logAudit($userId, $action, $table, $recordId = null, $oldData = null, $newData = null) {
        try {
            $db = new Database();
            $stmt = $db->prepare("
                INSERT INTO auditoria (id_usuario, accion, tabla_afectada, id_registro, datos_anteriores, datos_nuevos, ip_usuario) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $userId,
                $action,
                $table,
                $recordId,
                $oldData ? json_encode($oldData) : null,
                $newData ? json_encode($newData) : null,
                self::getClientIP()
            ]);
        } catch (Exception $e) {
            // Log error pero no interrumpir el flujo
            error_log("Error al registrar auditoría: " . $e->getMessage());
        }
    }
}