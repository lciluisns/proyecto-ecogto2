<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/upload_handler.php';

requerirAutenticacion();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    $_SESSION['flash_error'] = 'ID de registro inválido.';
    header("Location: " . BASE_URL . "modules/residuos/historial.php");
    exit();
}

try {
    $stmt = $pdo->prepare("
        SELECT r.*, c.nombre AS categoria_nombre, c.color_hex, c.descripcion AS categoria_descripcion,
               u.nombre, u.apellidos, u.email, u.rol, u.grupo
        FROM registros_residuos r
        INNER JOIN categorias_residuos c ON r.categoria_id = c.id
        INNER JOIN usuarios u ON r.usuario_id = u.id
        WHERE r.id = ?
    ");
    $stmt->execute([$id]);
    $registro = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$registro) {
        $_SESSION['flash_error'] = 'Registro no encontrado.';
        header("Location: " . BASE_URL . "modules/residuos/historial.php");
        exit();
    }
    
    // Obtener todas las fotos del registro
    $stmtFotos = $pdo->prepare("
        SELECT foto_ruta, foto_nombre_original, orden
        FROM fotos_residuos 
        WHERE registro_id = ? 
        ORDER BY orden ASC
    ");
    $stmtFotos->execute([$id]);
    $fotos = $stmtFotos->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Error en detalle: " . $e->getMessage());
    $_SESSION['flash_error'] = 'Error al cargar el registro.';
    header("Location: " . BASE_URL . "modules/residuos/historial.php");
    exit();
}

$pageTitle = 'Detalle de Registro #' . $registro['id'] . ' - EcoGTO';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h4 class="mb-0">
                    <i class="bi bi-file-earmark-text-fill"></i> Detalle de Registro #<?= $registro['id'] ?>
                </h4>
                <a href="<?= BASE_URL ?>modules/residuos/historial.php" class="btn btn-light btn-sm">
                    <i class="bi bi-arrow-left"></i> Volver
                </a>
            </div>
            <div class="card-body">
                <!-- Información del registro -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h6 class="text-muted">Categoría</h6>
                        <p>
                            <span class="badge fs-6" style="background-color: <?= $registro['color_hex'] ?>">
                                <?= htmlspecialchars($registro['categoria_nombre']) ?>
                            </span>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Peso</h6>
                        <p class="fs-4 fw-bold text-primary">
                            <?= number_format($registro['peso_kg'], 3) ?> kg
                        </p>
                    </div>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h6 class="text-muted">Fecha de Registro</h6>
                        <p>
                            <i class="bi bi-calendar-event"></i> 
                            <?= date('d/m/Y H:i:s', strtotime($registro['fecha_registro'])) ?>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Registrado por</h6>
                        <p>
                            <i class="bi bi-person-fill"></i> 
                            <?= htmlspecialchars($registro['nombre'] . ' ' . $registro['apellidos']) ?>
                            <br>
                            <small class="text-muted"><?= htmlspecialchars($registro['email']) ?></small>
                            <?php if ($registro['grupo']): ?>
                                <br>
                                <small class="text-muted">Grupo: <?= htmlspecialchars($registro['grupo']) ?></small>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                
                <?php if (!empty($registro['descripcion'])): ?>
                    <div class="mb-4">
                        <h6 class="text-muted">Descripción</h6>
                        <div class="border rounded p-3 bg-light">
                            <?= nl2br(htmlspecialchars($registro['descripcion'])) ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Fotos de Evidencia -->
                <div class="mb-4">
                    <h6 class="text-muted">
                        <i class="bi bi-images"></i> Fotos de Evidencia 
                        <?php if (!empty($fotos)): ?>
                            <span class="badge bg-secondary"><?= count($fotos) ?></span>
                        <?php endif; ?>
                    </h6>
                    
                    <?php if (empty($fotos)): ?>
                        <div class="alert alert-secondary">
                            <i class="bi bi-info-circle"></i> Este registro no tiene fotos adjuntas.
                        </div>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($fotos as $index => $foto): ?>
                                <div class="col-md-4 col-sm-6">
                                    <div class="card shadow-sm h-100">
                                        <a href="<?= obtenerUrlImagen($foto['foto_ruta']) ?>" target="_blank">
                                            <img src="<?= obtenerUrlImagen($foto['foto_ruta']) ?>" 
                                                 alt="Foto del residuo" 
                                                 class="card-img-top"
                                                 style="height: 200px; object-fit: cover; cursor: pointer;">
                                        </a>
                                        <div class="card-body p-2">
                                            <small class="text-muted d-block text-truncate" title="<?= htmlspecialchars($foto['foto_nombre_original']) ?>">
                                                <i class="bi bi-file-earmark-image"></i> 
                                                <?= htmlspecialchars($foto['foto_nombre_original']) ?>
                                            </small>
                                            <a href="<?= obtenerUrlImagen($foto['foto_ruta']) ?>" 
                                               target="_blank" 
                                               class="btn btn-sm btn-outline-primary mt-2 w-100">
                                                <i class="bi bi-zoom-in"></i> Ver completa
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Impacto ambiental -->
                <div class="alert alert-success">
                    <h6><i class="bi bi-tree-fill"></i> Impacto Ambiental Estimado</h6>
                    <ul class="mb-0">
                        <li>💧 Agua ahorrada: <strong><?= number_format($registro['peso_kg'] * 100, 0) ?> litros</strong></li>
                        <li>🌍 CO₂ evitado: <strong><?= number_format($registro['peso_kg'] * 0.5, 2) ?> kg</strong></li>
                        <li>⚡ Energía salvada: <strong><?= number_format($registro['peso_kg'] * 0.3, 2) ?> kWh</strong></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>