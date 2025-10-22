<?php
/**
 * Modelo User
 * Maneja las operaciones relacionadas con usuarios
 */

class User {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Autentica un usuario
     */
    public function authenticate($username, $password) {
        $sql = "SELECT u.*, r.nombre_rol 
                FROM usuarios u 
                INNER JOIN roles r ON u.id_rol = r.id_rol 
                WHERE u.usuario = ? AND u.estado = 'activo'";
        
        $user = $this->db->fetchOne($sql, [$username]);
        
        if ($user && Security::verifyPassword($password, $user['contraseña_hash'])) {
            // Actualizar último acceso
            $this->updateLastLogin($user['id_usuario']);
            
            // Resetear intentos fallidos
            Security::resetFailedLogins($username);
            
            return $user;
        }
        
        return false;
    }
    
    /**
     * Obtiene un usuario por ID
     */
    public function findById($id) {
        $sql = "SELECT u.*, r.nombre_rol 
                FROM usuarios u 
                INNER JOIN roles r ON u.id_rol = r.id_rol 
                WHERE u.id_usuario = ?";
        
        return $this->db->fetchOne($sql, [$id]);
    }
    
    /**
     * Obtiene un usuario por nombre de usuario
     */
    public function findByUsername($username) {
        $sql = "SELECT u.*, r.nombre_rol 
                FROM usuarios u 
                INNER JOIN roles r ON u.id_rol = r.id_rol 
                WHERE u.usuario = ?";
        
        return $this->db->fetchOne($sql, [$username]);
    }
    
    /**
     * Obtiene todos los usuarios
     */
    public function getAll($limit = null, $offset = null) {
        $sql = "SELECT u.*, r.nombre_rol 
                FROM usuarios u 
                INNER JOIN roles r ON u.id_rol = r.id_rol 
                ORDER BY u.nombre";
        
        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
            if ($offset) {
                $sql .= " OFFSET " . (int)$offset;
            }
        }
        
        return $this->db->fetchAll($sql);
    }
    
    /**
     * Cuenta el total de usuarios
     */
    public function count() {
        $sql = "SELECT COUNT(*) FROM usuarios WHERE estado = 'activo'";
        return $this->db->count($sql);
    }
    
    /**
     * Crea un nuevo usuario
     */
    public function create($data) {
        try {
            error_log('User@create - Inicio');

            $userData = [
                'nombre' => $data['nombre'],
                'correo' => $data['correo'],
                'usuario' => $data['usuario'],
                'contraseña_hash' => Security::hashPassword($data['password']),
                'id_rol' => $data['id_rol'],
                'estado' => $data['estado'] ?? 'activo'
            ];

            error_log('User@create - Datos preparados: ' . print_r($userData, true));

            $insertResult = $this->db->insert('usuarios', $userData);
            error_log('User@create - Resultado insert: ' . ($insertResult ? 'TRUE' : 'FALSE'));

            if ($insertResult) {
                $userId = $this->db->lastInsertId();
                error_log('User@create - Usuario creado con ID: ' . $userId);

                // Registrar en auditoría
                try {
                    Security::logAudit(
                        current_user()['id'] ?? null,
                        'CREATE',
                        'usuarios',
                        $userId,
                        null,
                        $userData
                    );
                    error_log('User@create - Auditoría registrada');
                } catch (Exception $e) {
                    error_log('User@create - Error en auditoría (no crítico): ' . $e->getMessage());
                }

                return $userId;
            }

            error_log('User@create - Insert retornó false');
            return false;

        } catch (Exception $e) {
            error_log('User@create - EXCEPCIÓN: ' . $e->getMessage());
            error_log('User@create - Stack trace: ' . $e->getTraceAsString());
            throw $e;
        }
    }
    
    /**
     * Actualiza un usuario
     */
    public function update($id, $data) {
        // Obtener datos actuales para auditoría
        $oldData = $this->findById($id);
        
        $userData = [
            'nombre' => $data['nombre'],
            'correo' => $data['correo'],
            'usuario' => $data['usuario'],
            'id_rol' => $data['id_rol'],
            'estado' => $data['estado'] ?? 'activo'
        ];
        
        // Solo actualizar contraseña si se proporciona
        if (!empty($data['password'])) {
            $userData['contraseña_hash'] = Security::hashPassword($data['password']);
        }
        
        if ($this->db->update('usuarios', $userData, 'id_usuario = ?', [$id])) {
            // Registrar en auditoría
            Security::logAudit(
                current_user()['id'],
                'UPDATE',
                'usuarios',
                $id,
                $oldData,
                $userData
            );
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Desactiva un usuario (soft delete)
     */
    public function deactivate($id) {
        $oldData = $this->findById($id);
        
        if ($this->db->update('usuarios', ['estado' => 'inactivo'], 'id_usuario = ?', [$id])) {
            // Registrar en auditoría
            Security::logAudit(
                current_user()['id'],
                'DEACTIVATE',
                'usuarios',
                $id,
                $oldData,
                ['estado' => 'inactivo']
            );
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Actualiza el último acceso del usuario
     */
    public function updateLastLogin($userId) {
        $this->db->update(
            'usuarios',
            ['ultimo_acceso' => date('Y-m-d H:i:s')],
            'id_usuario = ?',
            [$userId]
        );
    }
    
    /**
     * Obtiene todos los roles disponibles
     */
    public function getRoles() {
        $sql = "SELECT * FROM roles ORDER BY nombre_rol";
        return $this->db->fetchAll($sql);
    }
    
    /**
     * Verifica si un nombre de usuario ya existe
     */
    public function usernameExists($username, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM usuarios WHERE usuario = ?";
        $params = [$username];
        
        if ($excludeId) {
            $sql .= " AND id_usuario != ?";
            $params[] = $excludeId;
        }
        
        return $this->db->count($sql, $params) > 0;
    }
    
    /**
     * Verifica si un email ya existe
     */
    public function emailExists($email, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM usuarios WHERE correo = ?";
        $params = [$email];
        
        if ($excludeId) {
            $sql .= " AND id_usuario != ?";
            $params[] = $excludeId;
        }
        
        return $this->db->count($sql, $params) > 0;
    }
    
    /**
     * Cambia la contraseña de un usuario
     */
    public function changePassword($userId, $newPassword) {
        $hashedPassword = Security::hashPassword($newPassword);
        
        return $this->db->update(
            'usuarios',
            ['contraseña_hash' => $hashedPassword],
            'id_usuario = ?',
            [$userId]
        );
    }
    
    /**
     * Obtiene estadísticas de usuarios
     */
    public function getStats() {
        $stats = [];
        
        // Total de usuarios activos
        $stats['total_activos'] = $this->db->count("SELECT COUNT(*) FROM usuarios WHERE estado = 'activo'");
        
        // Total de administradores
        $stats['total_admins'] = $this->db->count(
            "SELECT COUNT(*) FROM usuarios u INNER JOIN roles r ON u.id_rol = r.id_rol WHERE r.nombre_rol = 'Administrador' AND u.estado = 'activo'"
        );
        
        // Total de empleados
        $stats['total_empleados'] = $this->db->count(
            "SELECT COUNT(*) FROM usuarios u INNER JOIN roles r ON u.id_rol = r.id_rol WHERE r.nombre_rol = 'Empleado' AND u.estado = 'activo'"
        );
        
        // Últimos logins
        $stats['ultimos_accesos'] = $this->db->fetchAll(
            "SELECT nombre, ultimo_acceso FROM usuarios WHERE estado = 'activo' AND ultimo_acceso IS NOT NULL ORDER BY ultimo_acceso DESC LIMIT 5"
        );
        
        return $stats;
    }
    /**
     * Configura la pregunta de seguridad para un usuario
     */
    public function setSecurityQuestion($userId, $question, $answer) {
        $answerHash = Security::hashPassword($answer);

        return $this->db->update(
            'usuarios',
            [
                'pregunta_seguridad' => $question,
                'respuesta_seguridad_hash' => $answerHash
            ],
            'id_usuario = ?',
            [$userId]
        );
    }

    /**
     * Verifica la respuesta de seguridad
     */
    public function verifySecurityAnswer($userId, $answer) {
        $user = $this->findById($userId);

        if (!$user || !$user['respuesta_seguridad_hash']) {
            return false;
        }

        return Security::verifyPassword($answer, $user['respuesta_seguridad_hash']);
    }

    /**
     * Obtiene la pregunta de seguridad de un usuario
     */
    public function getSecurityQuestion($username) {
        $sql = "SELECT pregunta_seguridad FROM usuarios WHERE usuario = ?";
        $user = $this->db->fetchOne($sql, [$username]);

        return $user ? $user['pregunta_seguridad'] : null;
    }

    /**
     * Verifica si un usuario tiene pregunta de seguridad configurada
     */
    public function hasSecurityQuestion($userId) {
        $user = $this->findById($userId);
        return $user && !empty($user['pregunta_seguridad']);
    }

    /**
     * Desbloquea un usuario (para administradores)
     */
    public function unlockUser($userId) {
        $oldData = $this->findById($userId);

        if ($this->db->update(
            'usuarios',
            [
                'intentos_fallidos' => 0,
                'bloqueo_hasta' => null
            ],
            'id_usuario = ?',
            [$userId]
        )) {
            // Registrar en auditoría
            Security::logAudit(
                current_user()['id'] ?? null,
                'UNLOCK',
                'usuarios',
                $userId,
                $oldData,
                ['intentos_fallidos' => 0, 'bloqueo_hasta' => null]
            );

            return true;
        }

        return false;
    }

    /**
 * Crea un usuario administrador por defecto si no existe
 */
public static function createDefaultAdmin() {
    $db = Database::getInstance();

    // Verificar si ya existe un usuario administrador
    $sql = "SELECT COUNT(*) FROM usuarios u
            INNER JOIN roles r ON u.id_rol = r.id_rol
            WHERE r.nombre_rol = 'Administrador' AND u.estado = 'activo'";
    $adminCount = $db->count($sql);

    if ($adminCount == 0) {
        // Crear usuario administrador por defecto
        $defaultAdmin = [
            'nombre' => 'Administrador',
            'correo' => 'admin@example.com',
            'usuario' => 'admin',
            'password' => 'admin123', // Cambiar por una contraseña más segura en producción
            'id_rol' => 1, // Asumiendo que el rol de administrador tiene ID 1
            'estado' => 'activo'
        ];

        $user = new self();
        if ($user->create($defaultAdmin)) {
            error_log('Usuario administrador por defecto creado exitosamente.');
        } else {
            error_log('Error al crear usuario administrador por defecto.');
        }
    }
}
}