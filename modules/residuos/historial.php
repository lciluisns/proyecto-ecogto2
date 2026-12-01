<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/upload_handler.php';

requerirAutenticacion();

// Paginación
$porPagina = 15;
$pagina = max(1, filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT) ?? 1);
$offset = ($pagina - 1) * $porPagina;

// Filtros
$filtroCategoria = filter_input(INPUT_GET, 'categoria', FILTER_VALIDATE_INT);
$filtroFecha = $_GET['fecha'] ?? '';

// Construir query
$where = [];
$params = [];

if ($_SESSION['user_rol'] === 'estudiante') {
    $where[] = "r.usuario_id = ?";
    $params[] = $_SESSION['user_id'];
} elseif ($_SESSION['user_rol'] === 'docente') {
    // Docentes ven registros de su materia (si aplica)
    // Por ahora, ven todos los registros
}

if ($filtroCategoria) {
    $where[] = "r.categoria_id = ?";
    $params[] = $filtroCategoria;
}

if ($filtroFecha) {
    $where[] = "DATE(r.fecha_registro) = ?";
    $params[] = $filtroFecha;
}

$whereSQL = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

try {
    // Contar total de registros
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM registros_residuos r $whereSQL");
    $countStmt->execute($params);
    $totalRegistros = $countStmt->fetchColumn();
    $totalPaginas = ceil($totalRegistros / $porPagina);
    
    // Obtener registros
    $stmt = $pdo->prepare("
        SELECT r.*, c.nombre AS categoria_nombre, c.color_hex,
               u.nombre, u.apellidos
        FROM registros_residuos r
        INNER JOIN categorias_residuos c ON r.categoria_id = c.id
        INNER JOIN usuarios u ON r.usuario_id = u.id
        $whereSQL
        ORDER BY r.fecha_registro DESC
        LIMIT ? OFFSET ?
    ");
    
    $params[] = $porPagina;
    $params[] = $offset;
    $stmt->execute($params);
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener categorías para filtro
    $catStmt = $pdo->query("SELECT id, nombre FROM categorias_residuos WHERE activo = 1 ORDER BY nombre");
    $categorias = $catStmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Error en historial: " . $e->getMessage());
    $registros = [];
    $categorias = [];
    $totalPaginas = 0;
}

$pageTitle = 'Historial de Registros - EcoGTO';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="bi bi-clock-history"></i> Historial de Registros
    </h2>
    <a href="<?= BASE_URL ?>modules/residuos/registrar.php" class="btn btn-primary">
        <i class="bi bi-plus-circle-fill"></i> Nuevo Registro
    </a>
</div>

<!-- Filtros -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <label for="categoria" class="form-label">Categoría</label>
                <select class="form-select" id="categoria" name="categoria">
                    <option value="">Todas las categorías</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= $cat['id'] ?>" 
                                <?= ($filtroCategoria == $cat['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="fecha" class="form-label">Fecha</label>
                <input type="date" class="form-control" id="fecha" name="fecha" 
                       value="<?= htmlspecialchars($filtroFecha) ?>">
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-outline-primary me-2">
                    <i class="bi bi-funnel-fill"></i> Filtrar
                </button>
                <a href="<?= BASE_URL ?>modules/residuos/historial.php" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle"></i> Limpiar
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Tabla de registros -->
<div class="card shadow-sm">
    <div class="card-body">
        <?php if (empty($registros)): ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                <p class="text-muted mt-3">No hay registros que mostrar.</p>
                <a href="<?= BASE_URL ?>modules/residuos/registrar.php" class="btn btn-primary mt-3">
                    <i class="bi bi-plus-circle-fill"></i> Registrar primer residuo
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Fecha</th>
                            <th>Categoría</th>
                            <th>Peso (kg)</th>
                            <th>Registrado por</th>
                            <th>Foto</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($registros as $reg): ?>
                            <tr>
                                <td>#<?= $reg['id'] ?></td>
                                <td>
                                    <small><?= date('d/m/Y H:i', strtotime($reg['fecha_registro'])) ?></small>
                                </td>
                                <td>
                                    <span class="badge" style="background-color: <?= $reg['color_hex'] ?>">
                                        <?= htmlspecialchars($reg['categoria_nombre']) ?>
                                    </span>
                                </td>
                                <td><strong><?= number_format($reg['peso_kg'], 3) ?> kg</strong></td>
                                <td><?= htmlspecialchars($reg['nombre'] . ' ' . $reg['apellidos']) ?></td>
                                <td>
                                    <?php if ($reg['foto_ruta']): ?>
                                        <a href="<?= obtenerUrlImagen($reg['foto_ruta']) ?>" 
                                           target="_blank" 
                                           class="btn btn-sm btn-outline-primary"
                                           title="Ver foto">
                                            <i class="bi bi-image-fill"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="<?= BASE_URL ?>modules/residuos/detalle.php?id=<?= $reg['id'] ?>" 
                                       class="btn btn-sm btn-outline-info"
                                       title="Ver detalles">
                                        <i class="bi bi-eye-fill"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Paginación -->
            <?php if ($totalPaginas > 1): ?>
                <nav aria-label="Navegación de páginas" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php if ($pagina > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?pagina=<?= $pagina - 1 ?>&categoria=<?= $filtroCategoria ?>&fecha=<?= $filtroFecha ?>">
                                    <i class="bi bi-chevron-left"></i> Anterior
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                            <li class="page-item <?= ($i == $pagina) ? 'active' : '' ?>">
                                <a class="page-link" href="?pagina=<?= $i ?>&categoria=<?= $filtroCategoria ?>&fecha=<?= $filtroFecha ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($pagina < $totalPaginas): ?>
                            <li class="page-item">
                                <a class="page-link" href="?pagina=<?= $pagina + 1 ?>&categoria=<?= $filtroCategoria ?>&fecha=<?= $filtroFecha ?>">
                                    Siguiente <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>