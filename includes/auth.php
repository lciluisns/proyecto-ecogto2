<?php
/**
 * EcoGTO - Sistema de Autenticación Seguro
 * Funciones helper para login, registro y validación de sesiones
 */

require_once __DIR__ . '/../config/config.php';

/**
 * Registrar un nuevo usuario
 * @return array ['success' => bool, 'message' => string, 'user_id' => int|null]
 */
function registrarUsuario($nombre, $apellidos, $email, $password, $rol, $grupo = null, $materia = null) {
    global $pdo;
    
    try {
        // Validar que el email no exista
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            return [
                'success' => false, 
                'message' => 'El correo electrónico ya está registrado.',
                'user_id' => null
            ];
        }
        
        // Hashear contraseña con bcrypt (coste 10)
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
        
        // Insertar usuario
        $stmt = $pdo->prepare("
            INSERT INTO usuarios (nombre, apellidos, email, password, rol, grupo, materia) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([$nombre, $apellidos, $email, $passwordHash, $rol, $grupo, $materia]);
        $userId = $pdo->lastInsertId();
        
        // Registrar en log de actividades
        registrarActividad($userId, 'Registro de usuario', 'auth', 'Nuevo usuario registrado: ' . $email);
        
        return [
            'success' => true, 
            'message' => 'Usuario registrado exitosamente.',
            'user_id' => $userId
        ];
        
    } catch (PDOException $e) {
        error_log("Error en registro: " . $e->getMessage());
        return [
            'success' => false, 
            'message' => 'Error al registrar el usuario. Intente nuevamente.',
            'user_id' => null
        ];
    }
}

/**
 * Autenticar usuario
 * @return array ['success' => bool, 'message' => string, 'user' => array|null]
 */
function autenticarUsuario($email, $password) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT id, nombre, apellidos, email, password, rol, grupo, materia, activo 
            FROM usuarios 
            WHERE email = ? AND activo = 1
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return [
                'success' => false, 
                'message' => 'Credenciales incorrectas.',
                'user' => null
            ];
        }
        
        // Verificar contraseña
        if (!password_verify($password, $user['password'])) {
            return [
                'success' => false, 
                'message' => 'Credenciales incorrectas.',
                'user' => null
            ];
        }
        
        // Actualizar último acceso
        $stmt = $pdo->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        // Registrar en log
        registrarActividad($user['id'], 'Login exitoso', 'auth', 'Usuario autenticado: ' . $email);
        
        // Eliminar password del array antes de guardar en sesión
        unset($user['password']);
        
        return [
            'success' => true, 
            'message' => 'Bienvenido, ' . $user['nombre'] . '!',
            'user' => $user
        ];
        
    } catch (PDOException $e) {
        error_log("Error en autenticación: " . $e->getMessage());
        return [
            'success' => false, 
            'message' => 'Error al autenticar. Intente nuevamente.',
            'user' => null
        ];
    }
}

/**
 * Iniciar sesión de usuario
 */
function iniciarSesion($user) {
    // Regenerar ID de sesión para prevenir Session Fixation
    session_regenerate_id(true);
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['nombre'] . ' ' . $user['apellidos'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_rol'] = $user['rol'];
    $_SESSION['user_grupo'] = $user['grupo'] ?? null;
    $_SESSION['user_materia'] = $user['materia'] ?? null;
    $_SESSION['login_time'] = time();
    
    // Timeout de sesión: 2 horas de inactividad
    $_SESSION['timeout'] = 7200;
}

/**
 * Cerrar sesión
 */
function cerrarSesion() {
    if (isset($_SESSION['user_id'])) {
        registrarActividad($_SESSION['user_id'], 'Logout', 'auth', 'Usuario cerró sesión');
    }
    
    $_SESSION = [];
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

/**
 * Verificar si el usuario está autenticado
 */
function estaAutenticado() {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    // Verificar timeout de sesión
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > $_SESSION['timeout'])) {
        cerrarSesion();
        return false;
    }
    
    // Actualizar tiempo de actividad
    $_SESSION['login_time'] = time();
    
    return true;
}

/**
 * Verificar rol del usuario
 */
function tieneRol($rolRequerido) {
    if (!estaAutenticado()) {
        return false;
    }
    
    return $_SESSION['user_rol'] === $rolRequerido;
}

/**
 * Requerir autenticación (redirige si no está autenticado)
 */
function requerirAutenticacion($redirectUrl = '/ecogto/modules/auth/login.php') {
    if (!estaAutenticado()) {
        header("Location: " . BASE_URL . ltrim($redirectUrl, '/'));
        exit();
    }
}

/**
 * Requerir rol específico
 */
function requerirRol($rolRequerido, $redirectUrl = '/ecogto/index.php') {
    requerirAutenticacion();
    
    if (!tieneRol($rolRequerido)) {
        $_SESSION['flash_error'] = 'No tiene permisos para acceder a esta sección.';
        header("Location: " . BASE_URL . ltrim($redirectUrl, '/'));
        exit();
    }
}

/**
 * Registrar actividad en el log
 */
function registrarActividad($userId, $accion, $modulo, $detalles = null) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO log_actividades (usuario_id, accion, modulo, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $userId,
            $accion,
            $modulo,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    } catch (PDOException $e) {
        error_log("Error en log de actividades: " . $e->getMessage());
    }
}

/**
 * Sanitizar input (previene XSS)
 */
function sanitizarInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validar email
 */
function validarEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validar contraseña (mínimo 8 caracteres, 1 mayúscula, 1 número)
 */
function validarPassword($password) {
    if (strlen($password) < 8) {
        return false;
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return false;
    }
    if (!preg_match('/[0-9]/', $password)) {
        return false;
    }
    return true;
}

/**
 * Obtener mensaje flash (para mostrar alertas una sola vez)
 */
function obtenerFlashMessage($tipo) {
    if (isset($_SESSION['flash_' . $tipo])) {
        $message = $_SESSION['flash_' . $tipo];
        unset($_SESSION['flash_' . $tipo]);
        return $message;
    }
    return null;
}

/**
 * Generar token CSRF
 */
function generarTokenCSRF() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validar token CSRF
 */
function validarTokenCSRF($token) {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }
    return true;
}

/**
 * Regenerar token CSRF (usar después de operaciones sensibles)
 */
function regenerarTokenCSRF() {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>