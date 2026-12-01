<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/pdf_generator.php';

requerirAutenticacion();

// Solo docentes y admin pueden acceder
if (!in_array($_SESSION['user_rol'], ['docente', 'admin'])) {
    $_SESSION['flash_error'] = 'No tiene permisos para generar reportes.';
    header("Location: " . BASE_URL . "index.php");
    exit();
}

$grupo = $_GET['grupo'] ?? '';
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');

if (empty($grupo)) {
    $_SESSION['flash_error'] = 'Debe especificar un grupo.';
    header("Location: " . BASE_URL . "modules/estadisticas/dashboard.php");
    exit();
}

try {
    $resultado = generarReporteGrupo($grupo, $fecha_inicio, $fecha_fin, $pdo);
    
    if (!$resultado) {
        throw new Exception('No hay datos para el grupo seleccionado en el periodo indicado.');
    }
    
} catch (Exception $e) {
    error_log("Error en reporte grupo: " . $e->getMessage());
    $_SESSION['flash_error'] = 'Error al generar el reporte: ' . $e->getMessage();
    header("Location: " . BASE_URL . "modules/estadisticas/dashboard.php");
    exit();
}