<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/pdf_generator.php';

// Solo admin puede generar reporte general
requerirRol('admin', BASE_URL . 'index.php');

$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');

try {
    $resultado = generarReporteGeneral($fecha_inicio, $fecha_fin, $pdo);
    
    if (!$resultado) {
        throw new Exception('Error al generar el reporte general.');
    }
    
} catch (Exception $e) {
    error_log("Error en reporte general: " . $e->getMessage());
    $_SESSION['flash_error'] = 'Error al generar el reporte: ' . $e->getMessage();
    header("Location: " . BASE_URL . "modules/estadisticas/dashboard.php");
    exit();
}