<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/pdf_generator.php';

requerirAutenticacion();

// Solo el propio estudiante o admin puede generar su certificado
$usuario_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$usuario_id) {
    $usuario_id = $_SESSION['user_id'];
}

// Validar permisos
if ($_SESSION['user_rol'] !== 'admin' && $usuario_id != $_SESSION['user_id']) {
    $_SESSION['flash_error'] = 'No tiene permisos para generar este certificado.';
    header("Location: " . BASE_URL . "index.php");
    exit();
}

try {
    // Verificar que el usuario tenga registros
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS total, SUM(peso_kg) AS total_kg 
        FROM registros_residuos 
        WHERE usuario_id = ?
    ");
    $stmt->execute([$usuario_id]);
    $datos = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($datos['total'] == 0) {
        $_SESSION['flash_error'] = 'Aún no tiene registros de residuos. Registre al menos uno para obtener su certificado.';
        header("Location: " . BASE_URL . "modules/residuos/registrar.php");
        exit();
    }
    
    // Generar certificado
    $resultado = generarCertificado($usuario_id, $pdo);
    
    if (!$resultado) {
        throw new Exception('Error al generar el certificado.');
    }
    
} catch (Exception $e) {
    error_log("Error en certificado: " . $e->getMessage());
    $_SESSION['flash_error'] = 'Error al generar el certificado: ' . $e->getMessage();
    header("Location: " . BASE_URL . "index.php");
    exit();
}