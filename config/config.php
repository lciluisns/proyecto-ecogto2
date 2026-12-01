<?php
/**
 * EcoGTO - Constantes y configuración global
 */
// MODO DEBUG - Actívelo temporalmente
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
// Ruta base del proyecto
define('BASE_URL', 'http://localhost/ecogto/');
define('BASE_PATH', __DIR__ . '/../');

// Configuración de subida de archivos
define('UPLOAD_DIR', BASE_PATH . 'uploads/residuos/');
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5 MB
define('UPLOAD_ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

// Zona horaria
date_default_timezone_set('America/Mexico_City');

// Iniciar sesión de forma segura
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// Incluir conexión a BD
require_once BASE_PATH . 'config/database.php';
?>