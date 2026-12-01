<?php
/**
 * EcoGTO - Generador de PDFs (versión FPDF)
 * Compatible con PHP 5.6+
 */

require_once __DIR__ . '/../config/config.php';

// Ruta a FPDF
$fpdf_paths = [
    __DIR__ . '/../vendor/fpdf/fpdf.php',
    'C:/AppServ/www/ecogto/vendor/fpdf/fpdf.php'
];

$fpdf_loaded = false;
foreach ($fpdf_paths as $path) {
    if (file_exists($path)) {
        require_once $path;
        $fpdf_loaded = true;
        break;
    }
}

if (!$fpdf_loaded) {
    die('Error: FPDF no está instalado. Descárguelo de http://www.fpdf.org/ y colóquelo en vendor/fpdf/');
}

/**
 * Generar Certificado Individual para Estudiante
 */
function generarCertificado($usuario_id, $pdo) {
    // Obtener datos del usuario
    $stmt = $pdo->prepare("
        SELECT u.*, 
               SUM(r.peso_kg) AS total_kg,
               COUNT(r.id) AS total_registros
        FROM usuarios u
        LEFT JOIN registros_residuos r ON u.id = r.usuario_id
        WHERE u.id = ?
        GROUP BY u.id
    ");
    $stmt->execute([$usuario_id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$usuario) {
        return false;
    }
    
    // Calcular impacto
    $co2 = $usuario['total_kg'] * 0.5;
    $agua = $usuario['total_kg'] * 100;
    $energia = $usuario['total_kg'] * 0.3;
    
    // Crear PDF en orientación horizontal (landscape)
    $pdf = new FPDF('L', 'mm', 'A4');
    $pdf->AddPage();
    
    // Borde decorativo
    $pdf->SetDrawColor(46, 204, 113);
    $pdf->SetLineWidth(2);
    $pdf->Rect(10, 10, 277, 190);
    $pdf->SetLineWidth(0.5);
    $pdf->Rect(13, 13, 271, 184);
    
    // Título
    $pdf->SetFont('Arial', 'B', 28);
    $pdf->SetTextColor(26, 82, 118);
    $pdf->SetY(30);
    $pdf->Cell(0, 15, 'CERTIFICADO DE PARTICIPACION', 0, 1, 'C');
    
    // Subtítulo
    $pdf->SetFont('Arial', '', 12);
    $pdf->SetTextColor(127, 140, 141);
    $pdf->Cell(0, 10, 'EcoGTO - Gestion Inteligente de Residuos Organicos', 0, 1, 'C');
    
    // Texto de otorgamiento
    $pdf->SetFont('Arial', '', 11);
    $pdf->SetTextColor(44, 62, 80);
    $pdf->SetY(70);
    $pdf->Cell(0, 10, 'Se otorga el presente certificado a:', 0, 1, 'C');
    
    // Nombre del estudiante
    $pdf->SetFont('Arial', 'B', 22);
    $pdf->SetTextColor(46, 204, 113);
    $pdf->Cell(0, 15, utf8_decode($usuario['nombre'] . ' ' . $usuario['apellidos']), 0, 1, 'C');
    
    // Grupo
    if (!empty($usuario['grupo'])) {
        $pdf->SetFont('Arial', '', 11);
        $pdf->SetTextColor(127, 140, 141);
        $pdf->Cell(0, 8, 'Grupo: ' . $usuario['grupo'], 0, 1, 'C');
    }
    
    // Descripción
    $pdf->SetFont('Arial', '', 10);
    $pdf->SetTextColor(44, 62, 80);
    $pdf->SetY(110);
    $pdf->MultiCell(0, 6, utf8_decode(
        'Por su destacada participacion en el programa de gestion de residuos organicos, ' .
        'habiendo registrado un total de ' . number_format($usuario['total_kg'], 2) . ' kilogramos ' .
        'de residuos organicos, contribuyendo activamente a la sustentabilidad ambiental ' .
        'de nuestra institucion educativa.'
    ), 0, 'C');
    
    // Estadísticas de impacto
    $pdf->SetY(140);
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->SetTextColor(26, 82, 118);
    $pdf->Cell(0, 10, 'IMPACTO AMBIENTAL GENERADO', 0, 1, 'C');
    
    $pdf->SetFont('Arial', '', 10);
    $pdf->SetTextColor(44, 62, 80);
    
    $pdf->SetX(30);
    $pdf->Cell(70, 8, utf8_decode('CO2 Evitado: ') . number_format($co2, 2) . ' kg', 0, 0, 'L');
    $pdf->Cell(70, 8, utf8_decode('Agua Ahorrada: ') . number_format($agua, 0) . ' L', 0, 0, 'L');
    $pdf->Cell(70, 8, utf8_decode('Energia Salvada: ') . number_format($energia, 2) . ' kWh', 0, 1, 'L');
    
    // Fecha y folio
    $pdf->SetY(165);
    $pdf->SetFont('Arial', 'I', 8);
    $pdf->SetTextColor(127, 140, 141);
    $folio = 'ECOGTO-' . str_pad($usuario['id'], 5, '0', STR_PAD_LEFT) . '-' . date('Y');
    $pdf->Cell(0, 6, 'Folio: ' . $folio . ' | Fecha de emision: ' . date('d/m/Y'), 0, 1, 'C');
    
    // Firma
    $pdf->SetY(172);
    $pdf->SetDrawColor(44, 62, 80);
    $pdf->SetLineWidth(0.3);
    $pdf->Line(100, 178, 180, 178);
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(44, 62, 80);
    $pdf->SetXY(100, 179);
    $pdf->Cell(80, 5, 'Coordinacion EcoGTO', 0, 0, 'C');
    
    // Salida
    $nombre_archivo = 'certificado_' . $usuario['id'] . '_' . date('Ymd') . '.pdf';
    $pdf->Output($nombre_archivo, 'D');
    return true;
}

/**
 * Generar Reporte Grupal para Docente
 */
function generarReporteGrupo($grupo, $fecha_inicio, $fecha_fin, $pdo) {
    $stmt = $pdo->prepare("
        SELECT 
            r.grupo_registro,
            COUNT(DISTINCT r.usuario_id) AS total_estudiantes,
            COUNT(r.id) AS total_registros,
            SUM(r.peso_kg) AS total_kg
        FROM registros_residuos r
        WHERE r.grupo_registro = ?
        AND DATE(r.fecha_registro) BETWEEN ? AND ?
        GROUP BY r.grupo_registro
    ");
    $stmt->execute([$grupo, $fecha_inicio, $fecha_fin]);
    $datos = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$datos) {
        return false;
    }
    
    // Obtener registros detallados
    $stmt = $pdo->prepare("
        SELECT u.nombre, u.apellidos, 
               COUNT(r.id) AS registros,
               SUM(r.peso_kg) AS peso_total
        FROM registros_residuos r
        INNER JOIN usuarios u ON r.usuario_id = u.id
        WHERE r.grupo_registro = ?
        AND DATE(r.fecha_registro) BETWEEN ? AND ?
        GROUP BY u.id
        ORDER BY peso_total DESC
    ");
    $stmt->execute([$grupo, $fecha_inicio, $fecha_fin]);
    $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Crear PDF
    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->AddPage();
    
    // Título
    $pdf->SetFont('Arial', 'B', 18);
    $pdf->SetTextColor(26, 82, 118);
    $pdf->Cell(0, 15, 'REPORTE DE IMPACTO AMBIENTAL', 0, 1, 'C');
    
    $pdf->SetFont('Arial', '', 11);
    $pdf->SetTextColor(46, 204, 113);
    $pdf->Cell(0, 10, 'Grupo: ' . $grupo, 0, 1, 'C');
    
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(127, 140, 141);
    $pdf->Cell(0, 8, 'Periodo: ' . date('d/m/Y', strtotime($fecha_inicio)) . ' - ' . date('d/m/Y', strtotime($fecha_fin)), 0, 1, 'C');
    
    // KPIs
    $pdf->Ln(5);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(26, 82, 118);
    $pdf->Cell(0, 8, 'RESUMEN GENERAL', 0, 1, 'L');
    
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(44, 62, 80);
    
    $co2 = $datos['total_kg'] * 0.5;
    $agua = $datos['total_kg'] * 100;
    
    $kpis = array(
        array('Total de Estudiantes Participantes:', $datos['total_estudiantes']),
        array('Total de Registros:', $datos['total_registros']),
        array('Total de Kilogramos Registrados:', number_format($datos['total_kg'], 2) . ' kg'),
        array(utf8_decode('CO2 Evitado:'), number_format($co2, 2) . ' kg'),
        array(utf8_decode('Agua Ahorrada:'), number_format($agua, 0) . ' litros')
    );
    
    foreach ($kpis as $kpi) {
        $pdf->Cell(95, 7, $kpi[0], 0, 0, 'L');
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(95, 7, $kpi[1], 0, 1, 'L');
        $pdf->SetFont('Arial', '', 9);
    }
    
    // Tabla de estudiantes
    $pdf->Ln(5);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(26, 82, 118);
    $pdf->Cell(0, 8, 'RANKING DE ESTUDIANTES', 0, 1, 'L');
    
    // Encabezado
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetFillColor(46, 204, 113);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(10, 7, '#', 1, 0, 'C', true);
    $pdf->Cell(80, 7, 'Estudiante', 1, 0, 'L', true);
    $pdf->Cell(40, 7, 'Registros', 1, 0, 'C', true);
    $pdf->Cell(40, 7, 'Peso (kg)', 1, 1, 'C', true);
    
    // Datos
    $pdf->SetFont('Arial', '', 8);
    $pdf->SetTextColor(44, 62, 80);
    $fill = false;
    
    foreach ($estudiantes as $index => $est) {
        $pdf->SetFillColor($fill ? 240 : 255, $fill ? 248 : 255, $fill ? 240 : 255);
        $pdf->Cell(10, 6, ($index + 1), 1, 0, 'C', true);
        $pdf->Cell(80, 6, utf8_decode($est['nombre'] . ' ' . $est['apellidos']), 1, 0, 'L', true);
        $pdf->Cell(40, 6, $est['registros'], 1, 0, 'C', true);
        $pdf->Cell(40, 6, number_format($est['peso_total'], 2), 1, 1, 'C', true);
        $fill = !$fill;
    }
    
    // Pie
    $pdf->Ln(5);
    $pdf->SetFont('Arial', 'I', 7);
    $pdf->SetTextColor(127, 140, 141);
    $pdf->Cell(0, 6, 'Reporte generado automaticamente por EcoGTO - ' . date('d/m/Y H:i'), 0, 1, 'C');
    
    $nombre_archivo = 'reporte_grupo_' . $grupo . '_' . date('Ymd') . '.pdf';
    $pdf->Output($nombre_archivo, 'D');
    return true;
}

/**
 * Generar Reporte General (Admin)
 */
function generarReporteGeneral($fecha_inicio, $fecha_fin, $pdo) {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT r.usuario_id) AS total_participantes,
            COUNT(DISTINCT r.grupo_registro) AS total_grupos,
            COUNT(r.id) AS total_registros,
            SUM(r.peso_kg) AS total_kg
        FROM registros_residuos r
        WHERE DATE(r.fecha_registro) BETWEEN ? AND ?
    ");
    $stmt->execute([$fecha_inicio, $fecha_fin]);
    $datos = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Categorías
    $stmt = $pdo->prepare("
        SELECT c.nombre, SUM(r.peso_kg) AS total_kg
        FROM categorias_residuos c
        INNER JOIN registros_residuos r ON c.id = r.categoria_id
        WHERE DATE(r.fecha_registro) BETWEEN ? AND ?
        GROUP BY c.id
        ORDER BY total_kg DESC
    ");
    $stmt->execute([$fecha_inicio, $fecha_fin]);
    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Grupos
    $stmt = $pdo->prepare("
        SELECT r.grupo_registro, COUNT(r.id) AS registros, SUM(r.peso_kg) AS total_kg
        FROM registros_residuos r
        WHERE DATE(r.fecha_registro) BETWEEN ? AND ?
        GROUP BY r.grupo_registro
        ORDER BY total_kg DESC
    ");
    $stmt->execute([$fecha_inicio, $fecha_fin]);
    $grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->AddPage();
    
    // Título
    $pdf->SetFont('Arial', 'B', 18);
    $pdf->SetTextColor(26, 82, 118);
    $pdf->Cell(0, 15, 'REPORTE GENERAL ECOGTO', 0, 1, 'C');
    
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(127, 140, 141);
    $pdf->Cell(0, 8, 'Periodo: ' . date('d/m/Y', strtotime($fecha_inicio)) . ' - ' . date('d/m/Y', strtotime($fecha_fin)), 0, 1, 'C');
    
    // KPIs
    $pdf->Ln(3);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(26, 82, 118);
    $pdf->Cell(0, 8, 'INDICADORES GENERALES', 0, 1, 'L');
    
    $co2 = $datos['total_kg'] * 0.5;
    $agua = $datos['total_kg'] * 100;
    $energia = $datos['total_kg'] * 0.3;
    
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(44, 62, 80);
    
    $kpis = array(
        array('Participantes:', $datos['total_participantes']),
        array('Grupos Activos:', $datos['total_grupos']),
        array('Total Registros:', $datos['total_registros']),
        array('Kilogramos Registrados:', number_format($datos['total_kg'], 2) . ' kg'),
        array(utf8_decode('CO2 Evitado:'), number_format($co2, 2) . ' kg'),
        array(utf8_decode('Agua Ahorrada:'), number_format($agua, 0) . ' litros'),
        array(utf8_decode('Energia Salvada:'), number_format($energia, 2) . ' kWh')
    );
    
    foreach ($kpis as $kpi) {
        $pdf->Cell(95, 7, $kpi[0], 0, 0, 'L');
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(95, 7, $kpi[1], 0, 1, 'L');
        $pdf->SetFont('Arial', '', 9);
    }
    
    // Tabla de categorías
    $pdf->Ln(5);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(26, 82, 118);
    $pdf->Cell(0, 8, utf8_decode('RESIDUOS POR CATEGORIA'), 0, 1, 'L');
    
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetFillColor(46, 204, 113);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(100, 7, 'Categoria', 1, 0, 'L', true);
    $pdf->Cell(40, 7, 'Kilogramos', 1, 0, 'C', true);
    $pdf->Cell(40, 7, 'Porcentaje', 1, 1, 'C', true);
    
    $pdf->SetFont('Arial', '', 8);
    $pdf->SetTextColor(44, 62, 80);
    $fill = false;
    $totalGeneral = $datos['total_kg'];
    
    foreach ($categorias as $cat) {
        $porcentaje = $totalGeneral > 0 ? ($cat['total_kg'] / $totalGeneral) * 100 : 0;
        $pdf->SetFillColor($fill ? 240 : 255, $fill ? 248 : 255, $fill ? 240 : 255);
        $pdf->Cell(100, 6, utf8_decode($cat['nombre']), 1, 0, 'L', true);
        $pdf->Cell(40, 6, number_format($cat['total_kg'], 2), 1, 0, 'C', true);
        $pdf->Cell(40, 6, number_format($porcentaje, 1) . '%', 1, 1, 'C', true);
        $fill = !$fill;
    }
    
    // Tabla de grupos
    $pdf->Ln(5);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(26, 82, 118);
    $pdf->Cell(0, 8, 'RANKING POR GRUPO', 0, 1, 'L');
    
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetFillColor(46, 204, 113);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(10, 7, '#', 1, 0, 'C', true);
    $pdf->Cell(50, 7, 'Grupo', 1, 0, 'L', true);
    $pdf->Cell(50, 7, 'Registros', 1, 0, 'C', true);
    $pdf->Cell(50, 7, 'Kilogramos', 1, 1, 'C', true);
    
    $pdf->SetFont('Arial', '', 8);
    $pdf->SetTextColor(44, 62, 80);
    $fill = false;
    
    foreach ($grupos as $index => $grupo) {
        $pdf->SetFillColor($fill ? 240 : 255, $fill ? 248 : 255, $fill ? 240 : 255);
        $pdf->Cell(10, 6, ($index + 1), 1, 0, 'C', true);
        $pdf->Cell(50, 6, $grupo['grupo_registro'], 1, 0, 'L', true);
        $pdf->Cell(50, 6, $grupo['registros'], 1, 0, 'C', true);
        $pdf->Cell(50, 6, number_format($grupo['total_kg'], 2), 1, 1, 'C', true);
        $fill = !$fill;
    }
    
    // Pie
    $pdf->Ln(5);
    $pdf->SetFont('Arial', 'I', 7);
    $pdf->SetTextColor(127, 140, 141);
    $pdf->Cell(0, 6, 'Reporte generado automaticamente por EcoGTO - ' . date('d/m/Y H:i'), 0, 1, 'C');
    
    $nombre_archivo = 'reporte_general_' . date('Ymd') . '.pdf';
    $pdf->Output($nombre_archivo, 'D');
    return true;
}
?>