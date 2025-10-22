<?php
/**
 * Controlador de Usuarios
 * Maneja la gestión de usuarios y empleados
 */

class UserController {

    /**
     * Muestra la lista de usuarios
     */
    public function index() {
        AuthController::requireAuth();

        try {
            $userModel = new User();
            $users = $userModel->getAll();

            $error = flash('error');
            $message = flash('message');

            include APP_PATH . '/views/users/index.php';

        } catch (Exception $e) {
            error_log('Error en UserController@index: ' . $e->getMessage());
            flash('error', 'Error al cargar la lista de usuarios.');
            redirect('/dashboard');
        }
    }

    /**
     * Muestra el formulario para crear un nuevo usuario
     */
    public function create() {
        AuthController::requireAdmin();

        try {
            $userModel = new User();
            $roles = $userModel->getRoles();

            $error = flash('error');
            $message = flash('message');

            include APP_PATH . '/views/users/create.php';

        } catch (Exception $e) {
            error_log('Error en UserController@create: ' . $e->getMessage());
            flash('error', 'Error al cargar el formulario.');
            redirect('/usuarios');
        }
    }

    /**
     * Guarda un nuevo usuario
     */
    public function store() {
        error_log('=== INICIO UserController@store ===');
        AuthController::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            error_log('No es POST, redirigiendo');
            redirect('/usuarios');
            return;
        }

        error_log('POST data recibida: ' . print_r($_POST, true));

        // Verificar CSRF token
        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            error_log('Token CSRF inválido');
            flash('error', 'Token de seguridad inválido.');
            redirect('/usuarios/crear');
            return;
        }

        error_log('Token CSRF válido');

        try {
            // Validar datos
            $nombre = Security::sanitizeString($_POST['nombre'] ?? '');
            $correo = Security::sanitizeEmail($_POST['correo'] ?? '');
            $usuario = Security::sanitizeString($_POST['usuario'] ?? '');
            $password = $_POST['password'] ?? '';
            $password_confirm = $_POST['password_confirm'] ?? '';
            $id_rol = Security::sanitizeInt($_POST['id_rol'] ?? '');
            $estado = $_POST['estado'] ?? 'activo';

            error_log("Datos sanitizados - Nombre: $nombre, Usuario: $usuario, Correo: $correo, Rol: $id_rol");

            // Validaciones
            if (empty($nombre) || empty($correo) || empty($usuario) || empty($password)) {
                error_log('Validación fallida: campos vacíos');
                flash('error', 'Todos los campos son obligatorios.');
                redirect('/usuarios/crear');
                return;
            }

            if ($password !== $password_confirm) {
                error_log('Validación fallida: contraseñas no coinciden');
                flash('error', 'Las contraseñas no coinciden.');
                redirect('/usuarios/crear');
                return;
            }

            if (strlen($password) < CONFIG['app']['security']['password_min_length']) {
                flash('error', 'La contraseña debe tener al menos ' . CONFIG['app']['security']['password_min_length'] . ' caracteres.');
                redirect('/usuarios/crear');
                return;
            }

            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                flash('error', 'El correo electrónico no es válido.');
                redirect('/usuarios/crear');
                return;
            }

            $userModel = new User();

            // Verificar si el usuario ya existe
            if ($userModel->usernameExists($usuario)) {
                flash('error', 'El nombre de usuario ya está en uso.');
                redirect('/usuarios/crear');
                return;
            }

            if ($userModel->emailExists($correo)) {
                flash('error', 'El correo electrónico ya está registrado.');
                redirect('/usuarios/crear');
                return;
            }

            // Crear usuario
            $data = [
                'nombre' => $nombre,
                'correo' => $correo,
                'usuario' => $usuario,
                'password' => $password,
                'id_rol' => $id_rol,
                'estado' => $estado
            ];

            error_log('Intentando crear usuario con datos: ' . print_r($data, true));

            $result = $userModel->create($data);
            error_log('Resultado de create(): ' . ($result ? $result : 'FALSE'));

            if ($result) {
                error_log('Usuario creado exitosamente con ID: ' . $result);
                flash('message', 'Usuario creado exitosamente.');
                redirect('/usuarios');
            } else {
                error_log('Error: create() retornó false');
                flash('error', 'Error al crear el usuario.');
                redirect('/usuarios/crear');
            }

        } catch (Exception $e) {
            error_log('EXCEPCIÓN en UserController@store: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
            flash('error', 'Error al guardar el usuario: ' . $e->getMessage());
            redirect('/usuarios/crear');
        }
    }

    /**
     * Muestra el formulario para editar un usuario
     */
    public function edit() {
        AuthController::requireAdmin();

        $id = Security::sanitizeInt($_GET['id'] ?? '');

        if (empty($id)) {
            flash('error', 'ID de usuario no válido.');
            redirect('/usuarios');
            return;
        }

        try {
            $userModel = new User();
            $user = $userModel->findById($id);

            if (!$user) {
                flash('error', 'Usuario no encontrado.');
                redirect('/usuarios');
                return;
            }

            $roles = $userModel->getRoles();

            $error = flash('error');
            $message = flash('message');

            include APP_PATH . '/views/users/edit.php';

        } catch (Exception $e) {
            error_log('Error en UserController@edit: ' . $e->getMessage());
            flash('error', 'Error al cargar el usuario.');
            redirect('/usuarios');
        }
    }

    /**
     * Actualiza un usuario existente
     */
    public function update() {
        AuthController::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/usuarios');
            return;
        }

        // Verificar CSRF token
        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            redirect('/usuarios');
            return;
        }

        try {
            $id = Security::sanitizeInt($_POST['id'] ?? '');
            $nombre = Security::sanitizeString($_POST['nombre'] ?? '');
            $correo = Security::sanitizeEmail($_POST['correo'] ?? '');
            $usuario = Security::sanitizeString($_POST['usuario'] ?? '');
            $password = $_POST['password'] ?? '';
            $password_confirm = $_POST['password_confirm'] ?? '';
            $id_rol = Security::sanitizeInt($_POST['id_rol'] ?? '');
            $estado = $_POST['estado'] ?? 'activo';

            // Validaciones
            if (empty($id) || empty($nombre) || empty($correo) || empty($usuario)) {
                flash('error', 'Todos los campos son obligatorios.');
                redirect('/usuarios/editar?id=' . $id);
                return;
            }

            // Si se proporciona contraseña, validarla
            if (!empty($password)) {
                if ($password !== $password_confirm) {
                    flash('error', 'Las contraseñas no coinciden.');
                    redirect('/usuarios/editar?id=' . $id);
                    return;
                }

                if (strlen($password) < CONFIG['app']['security']['password_min_length']) {
                    flash('error', 'La contraseña debe tener al menos ' . CONFIG['app']['security']['password_min_length'] . ' caracteres.');
                    redirect('/usuarios/editar?id=' . $id);
                    return;
                }
            }

            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                flash('error', 'El correo electrónico no es válido.');
                redirect('/usuarios/editar?id=' . $id);
                return;
            }

            $userModel = new User();

            // Verificar si el usuario ya existe (excluyendo el actual)
            if ($userModel->usernameExists($usuario, $id)) {
                flash('error', 'El nombre de usuario ya está en uso.');
                redirect('/usuarios/editar?id=' . $id);
                return;
            }

            if ($userModel->emailExists($correo, $id)) {
                flash('error', 'El correo electrónico ya está registrado.');
                redirect('/usuarios/editar?id=' . $id);
                return;
            }

            // Actualizar usuario
            $data = [
                'nombre' => $nombre,
                'correo' => $correo,
                'usuario' => $usuario,
                'id_rol' => $id_rol,
                'estado' => $estado
            ];

            // Solo incluir contraseña si se proporciona
            if (!empty($password)) {
                $data['password'] = $password;
            }

            if ($userModel->update($id, $data)) {
                flash('message', 'Usuario actualizado exitosamente.');
                redirect('/usuarios');
            } else {
                flash('error', 'Error al actualizar el usuario.');
                redirect('/usuarios/editar?id=' . $id);
            }

        } catch (Exception $e) {
            error_log('Error en UserController@update: ' . $e->getMessage());
            flash('error', 'Error al actualizar el usuario.');
            redirect('/usuarios');
        }
    }

    /**
     * Desactiva un usuario
     */
    public function delete() {
        AuthController::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/usuarios');
            return;
        }

        // Verificar CSRF token
        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            redirect('/usuarios');
            return;
        }

        try {
            $id = Security::sanitizeInt($_POST['id'] ?? '');

            if (empty($id)) {
                flash('error', 'ID de usuario no válido.');
                redirect('/usuarios');
                return;
            }

            // No permitir que el usuario se elimine a sí mismo
            if ($id == current_user()['id']) {
                flash('error', 'No puedes desactivar tu propia cuenta.');
                redirect('/usuarios');
                return;
            }

            $userModel = new User();

            if ($userModel->deactivate($id)) {
                flash('message', 'Usuario desactivado exitosamente.');
            } else {
                flash('error', 'Error al desactivar el usuario.');
            }

        } catch (Exception $e) {
            error_log('Error en UserController@delete: ' . $e->getMessage());
            flash('error', 'Error al desactivar el usuario.');
        }

        redirect('/usuarios');
    }

    /**
     * Desbloquea un usuario (solo para administradores)
     */
    public function unlock() {
        AuthController::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/usuarios');
            return;
        }

        // Verificar CSRF token
        if (!verify_csrf_token($_POST['_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            redirect('/usuarios');
            return;
        }

        try {
            $id = Security::sanitizeInt($_POST['id'] ?? '');

            if (empty($id)) {
                flash('error', 'ID de usuario no válido.');
                redirect('/usuarios');
                return;
            }

            $userModel = new User();
            $user = $userModel->findById($id);

            if (!$user) {
                flash('error', 'Usuario no encontrado.');
                redirect('/usuarios');
                return;
            }

            if ($userModel->unlockUser($id)) {
                flash('message', 'Usuario "' . $user['nombre'] . '" desbloqueado exitosamente.');
            } else {
                flash('error', 'Error al desbloquear el usuario.');
            }

        } catch (Exception $e) {
            error_log('Error en UserController@unlock: ' . $e->getMessage());
            flash('error', 'Error al desbloquear el usuario.');
        }

        redirect('/usuarios');
    }
}
