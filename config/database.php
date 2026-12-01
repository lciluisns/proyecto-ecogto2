<?php
/**
 * EcoGTO - Conexión segura a Base de Datos
 * Usa PDO con Prepared Statements (previene SQL Injection)
 */

// Configuración
define('DB_HOST', 'localhost');
define('DB_NAME', 'ecogto');
define('DB_USER', 'root');
define('DB_PASS', 'jisr2531'); // AppServ por defecto viene sin contraseña
define('DB_CHARSET', 'utf8mb4');

// Opciones PDO para seguridad y rendimiento
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false, // Desactiva emulación (más seguro)
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
];

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // En producción, loguear el error, no mostrarlo al usuario
    error_log("Error de conexión DB: " . $e->getMessage());
    die("Error de conexión a la base de datos. Contacte al administrador.");
}
?>