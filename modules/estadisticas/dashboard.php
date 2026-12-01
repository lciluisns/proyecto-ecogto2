<?php
require_once __DIR__ . '/../../includes/auth.php';

requerirAutenticacion();

// Filtros
$filtroFechaInicio = $_GET['fecha_inicio'] ?? date('Y-m-01'); // Primer día del mes actual
$filtroFechaFin = $_GET['fecha_fin'] ?? date('Y-m-d'); // Hoy
$filtroCategoria = filter_input(INPUT_GET, 'categoria', FILTER_VALIDATE_INT);
$filtroGrupo = $_GET['grupo'] ?? '';

// Construir WHERE dinámico
$where = [];
$params = [];

if ($filtroFechaInicio) {
    $where[] = "DATE(r.fecha_registro) >= ?";
    $params[] = $filtroFechaInicio;
}

if ($filtroFechaFin) {
    $where[] = "DATE(r.fecha_registro) <= ?";
    $params[] = $filtroFechaFin;
}

if ($filtroCategoria) {
    $where[] = "r.categoria_id = ?";
    $params[] = $filtroCategoria;
}

if ($filtroGrupo) {
    $where[] = "r.grupo_registro = ?";
    $params[] = $filtroGrupo;
}

$whereSQL = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

try {
    // KPIs principales
    $kpiStmt = $pdo->prepare("
        SELECT 
            COUNT(r.id) AS total_registros,
            COALESCE(SUM(r.peso_kg), 0) AS total_kg,
            COUNT(DISTINCT r.usuario_id) AS total_usuarios,
            COUNT(DISTINCT r.grupo_registro) AS total_grupos
        FROM registros_residuos r
        $whereSQL
    ");
    $kpiStmt->execute($params);
    $kpis = $kpiStmt->fetch(PDO::FETCH_ASSOC);
    
    // Calcular impacto ambiental
    $co2_evitado = $kpis['total_kg'] * 0.5; // 0.5 kg CO2 por kg de residuo
    $agua_ahorrada = $kpis['total_kg'] * 100; // 100 litros por kg
    $energia_salvada = $kpis['total_kg'] * 0.3; // 0.3 kWh por kg
    
    // Gráfica 1: Residuos por categoría
    $catStmt = $pdo->prepare("
        SELECT c.nombre, c.color_hex, COALESCE(SUM(r.peso_kg), 0) AS total_kg
        FROM categorias_residuos c
        LEFT JOIN registros_residuos r ON c.id = r.categoria_id $whereSQL
        GROUP BY c.id, c.nombre, c.color_hex
        ORDER BY total_kg DESC
    ");
    $catStmt->execute($params);
    $datosCategoria = $catStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Gráfica 2: Tendencia temporal (últimos 7 días)
    $tendenciaStmt = $pdo->prepare("
        SELECT DATE(fecha_registro) AS fecha, SUM(peso_kg) AS total_kg
        FROM registros_residuos
        WHERE fecha_registro >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(fecha_registro)
        ORDER BY fecha ASC
    ");
    $tendenciaStmt->execute();
    $datosTendencia = $tendenciaStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Gráfica 3: Ranking por grupo
    $grupoStmt = $pdo->prepare("
        SELECT r.grupo_registro AS grupo, 
               COUNT(r.id) AS total_registros,
               SUM(r.peso_kg) AS total_kg
        FROM registros_residuos r
        $whereSQL
        GROUP BY r.grupo_registro
        ORDER BY total_kg DESC
        LIMIT 10
    ");
    $grupoStmt->execute($params);
    $datosGrupo = $grupoStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Gráfica 4: Distribución porcentual
    $distribucionStmt = $pdo->prepare("
        SELECT c.nombre, COALESCE(SUM(r.peso_kg), 0) AS total_kg
        FROM categorias_residuos c
        LEFT JOIN registros_residuos r ON c.id = r.categoria_id $whereSQL
        GROUP BY c.id, c.nombre
        HAVING total_kg > 0
        ORDER BY total_kg DESC
    ");
    $distribucionStmt->execute($params);
    $datosDistribucion = $distribucionStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener categorías para filtro
    $catFiltroStmt = $pdo->query("SELECT id, nombre FROM categorias_residuos WHERE activo = 1 ORDER BY nombre");
    $categoriasFiltro = $catFiltroStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener grupos únicos para filtro
    $grupoFiltroStmt = $pdo->query("SELECT DISTINCT grupo_registro FROM registros_residuos WHERE grupo_registro IS NOT NULL ORDER BY grupo_registro");
    $gruposFiltro = $grupoFiltroStmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (PDOException $e) {
    error_log("Error en dashboard: " . $e->getMessage());
    $kpis = ['total_registros' => 0, 'total_kg' => 0, 'total_usuarios' => 0, 'total_grupos' => 0];
    $datosCategoria = [];
    $datosTendencia = [];
    $datosGrupo = [];
    $datosDistribucion = [];
    $categoriasFiltro = [];
    $gruposFiltro = [];
}

$pageTitle = 'Dashboard de Estadísticas - EcoGTO';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="bi bi-graph-up"></i> Dashboard de Estadísticas
    </h2>
    <div class="btn-group">
        <?php if ($_SESSION['user_rol'] === 'admin'): ?>
            <a href="<?= BASE_URL ?>modules/reportes/reporte_general.php?fecha_inicio=<?= $filtroFechaInicio ?>&fecha_fin=<?= $filtroFechaFin ?>" 
               class="btn btn-success">
                <i class="bi bi-file-earmark-pdf-fill"></i> Reporte General
            </a>
        <?php endif; ?>
        
        <?php if (!empty($filtroGrupo) && in_array($_SESSION['user_rol'], ['docente', 'admin'])): ?>
            <a href="<?= BASE_URL ?>modules/reportes/reporte_grupo.php?grupo=<?= urlencode($filtroGrupo) ?>&fecha_inicio=<?= $filtroFechaInicio ?>&fecha_fin=<?= $filtroFechaFin ?>" 
               class="btn btn-info">
                <i class="bi bi-file-earmark-pdf-fill"></i> Reporte Grupo <?= htmlspecialchars($filtroGrupo) ?>
            </a>
        <?php endif; ?>
        
        <?php if ($_SESSION['user_rol'] === 'estudiante'): ?>
            <a href="<?= BASE_URL ?>modules/reportes/certificado.php?id=<?= $_SESSION['user_id'] ?>" 
               class="btn btn-primary">
                <i class="bi bi-award-fill"></i> Mi Certificado
            </a>
        <?php endif; ?>
        
        <button onclick="window.print()" class="btn btn-outline-primary">
            <i class="bi bi-printer"></i> Imprimir
        </button>
    </div>
</div>

<!-- Filtros -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-3">
                <label for="fecha_inicio" class="form-label">Fecha Inicio</label>
                <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio" 
                       value="<?= htmlspecialchars($filtroFechaInicio) ?>">
            </div>
            <div class="col-md-3">
                <label for="fecha_fin" class="form-label">Fecha Fin</label>
                <input type="date" class="form-control" id="fecha_fin" name="fecha_fin" 
                       value="<?= htmlspecialchars($filtroFechaFin) ?>">
            </div>
            <div class="col-md-3">
                <label for="categoria" class="form-label">Categoría</label>
                <select class="form-select" id="categoria" name="categoria">
                    <option value="">Todas</option>
                    <?php foreach ($categoriasFiltro as $cat): ?>
                        <option value="<?= $cat['id'] ?>" 
                                <?= ($filtroCategoria == $cat['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="grupo" class="form-label">Grupo</label>
                <select class="form-select" id="grupo" name="grupo">
                    <option value="">Todos</option>
                    <?php foreach ($gruposFiltro as $grupo): ?>
                        <option value="<?= htmlspecialchars($grupo) ?>" 
                                <?= ($filtroGrupo == $grupo) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($grupo) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-funnel-fill"></i> Aplicar Filtros
                </button>
                <a href="<?= BASE_URL ?>modules/estadisticas/dashboard.php" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle"></i> Limpiar
                </a>
            </div>
        </form>
    </div>
</div>

<!-- KPIs -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card shadow-sm border-primary">
            <div class="card-body text-center">
                <i class="bi bi-file-earmark-text-fill text-primary" style="font-size: 2.5rem;"></i>
                <h3 class="mt-2 mb-0"><?= number_format($kpis['total_registros']) ?></h3>
                <p class="text-muted mb-0">Total Registros</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-success">
            <div class="card-body text-center">
                <i class="bi bi-recycle text-success" style="font-size: 2.5rem;"></i>
                <h3 class="mt-2 mb-0"><?= number_format($kpis['total_kg'], 2) ?></h3>
                <p class="text-muted mb-0">Kilogramos</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-info">
            <div class="card-body text-center">
                <i class="bi bi-people-fill text-info" style="font-size: 2.5rem;"></i>
                <h3 class="mt-2 mb-0"><?= number_format($kpis['total_usuarios']) ?></h3>
                <p class="text-muted mb-0">Participantes</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-warning">
            <div class="card-body text-center">
                <i class="bi bi-trophy-fill text-warning" style="font-size: 2.5rem;"></i>
                <h3 class="mt-2 mb-0"><?= number_format($kpis['total_grupos']) ?></h3>
                <p class="text-muted mb-0">Grupos</p>
            </div>
        </div>
    </div>
</div>

<!-- Impacto Ambiental -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-success text-white">
        <h5 class="mb-0">
            <i class="bi bi-tree-fill"></i> Impacto Ambiental
        </h5>
    </div>
    <div class="card-body">
        <div class="row text-center">
            <div class="col-md-4">
                <div class="p-3">
                    <i class="bi bi-cloud-sun-fill text-primary" style="font-size: 3rem;"></i>
                    <h4 class="mt-2"><?= number_format($co2_evitado, 2) ?> kg</h4>
                    <p class="text-muted mb-0">CO₂ Evitado</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3">
                    <i class="bi bi-droplet-fill text-info" style="font-size: 3rem;"></i>
                    <h4 class="mt-2"><?= number_format($agua_ahorrada, 0) ?> L</h4>
                    <p class="text-muted mb-0">Agua Ahorrada</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3">
                    <i class="bi bi-lightning-charge-fill text-warning" style="font-size: 3rem;"></i>
                    <h4 class="mt-2"><?= number_format($energia_salvada, 2) ?> kWh</h4>
                    <p class="text-muted mb-0">Energía Salvada</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Gráficas -->
<div class="row g-4">
    <!-- Gráfica de Barras: Residuos por Categoría -->
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-bar-chart-fill"></i> Residuos por Categoría
                </h5>
            </div>
            <div class="card-body">
                <canvas id="graficaCategoria"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Gráfica de Línea: Tendencia Temporal -->
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-graph-up"></i> Tendencia (Últimos 7 días)
                </h5>
            </div>
            <div class="card-body">
                <canvas id="graficaTendencia"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Gráfica de Dona: Distribución Porcentual -->
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-pie-chart-fill"></i> Distribución Porcentual
                </h5>
            </div>
            <div class="card-body">
                <canvas id="graficaDistribucion"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Gráfica de Barras Horizontales: Ranking por Grupo -->
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-trophy-fill"></i> Ranking por Grupo
                </h5>
            </div>
            <div class="card-body">
                <canvas id="graficaGrupo"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Tabla de Resumen -->
<div class="card shadow-sm mt-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-table"></i> Resumen por Categoría
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Categoría</th>
                        <th>Total (kg)</th>
                        <th>Porcentaje</th>
                        <th>CO₂ Evitado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $totalGeneral = array_sum(array_column($datosDistribucion, 'total_kg'));
                    foreach ($datosDistribucion as $dist): 
                        $porcentaje = $totalGeneral > 0 ? ($dist['total_kg'] / $totalGeneral) * 100 : 0;
                        $co2 = $dist['total_kg'] * 0.5;
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($dist['nombre']) ?></td>
                            <td><strong><?= number_format($dist['total_kg'], 2) ?> kg</strong></td>
                            <td>
                                <div class="progress" style="height: 20px;">
                                    <div class="progress-bar" role="progressbar" 
                                         style="width: <?= $porcentaje ?>%" 
                                         aria-valuenow="<?= $porcentaje ?>" 
                                         aria-valuemin="0" 
                                         aria-valuemax="100">
                                        <?= number_format($porcentaje, 1) ?>%
                                    </div>
                                </div>
                            </td>
                            <td><?= number_format($co2, 2) ?> kg</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Datos para gráficas
const datosCategoria = <?= json_encode($datosCategoria) ?>;
const datosTendencia = <?= json_encode($datosTendencia) ?>;
const datosDistribucion = <?= json_encode($datosDistribucion) ?>;
const datosGrupo = <?= json_encode($datosGrupo) ?>;

// Gráfica 1: Barras por Categoría
const ctxCategoria = document.getElementById('graficaCategoria').getContext('2d');
new Chart(ctxCategoria, {
    type: 'bar',
    data: {
        labels: datosCategoria.map(d => d.nombre),
        datasets: [{
            label: 'Kilogramos',
            data: datosCategoria.map(d => d.total_kg),
            backgroundColor: datosCategoria.map(d => d.color_hex),
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: { beginAtZero: true }
        }
    }
});

// Gráfica 2: Línea de Tendencia
const ctxTendencia = document.getElementById('graficaTendencia').getContext('2d');
new Chart(ctxTendencia, {
    type: 'line',
    data: {
        labels: datosTendencia.map(d => d.fecha),
        datasets: [{
            label: 'Kilogramos',
            data: datosTendencia.map(d => d.total_kg),
            borderColor: '#3498db',
            backgroundColor: 'rgba(52, 152, 219, 0.1)',
            borderWidth: 2,
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: { beginAtZero: true }
        }
    }
});

// Gráfica 3: Dona de Distribución
const ctxDistribucion = document.getElementById('graficaDistribucion').getContext('2d');
new Chart(ctxDistribucion, {
    type: 'doughnut',
    data: {
        labels: datosDistribucion.map(d => d.nombre),
        datasets: [{
            data: datosDistribucion.map(d => d.total_kg),
            backgroundColor: ['#2ecc71', '#3498db', '#e74c3c', '#f39c12', '#9b59b6', '#1abc9c', '#e67e22', '#95a5a6']
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom' }
        }
    }
});

// Gráfica 4: Barras Horizontales por Grupo
const ctxGrupo = document.getElementById('graficaGrupo').getContext('2d');
new Chart(ctxGrupo, {
    type: 'bar',
    data: {
        labels: datosGrupo.map(d => d.grupo),
        datasets: [{
            label: 'Kilogramos',
            data: datosGrupo.map(d => d.total_kg),
            backgroundColor: '#9b59b6',
            borderWidth: 1
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        plugins: {
            legend: { display: false }
        },
        scales: {
            x: { beginAtZero: true }
        }
    }
});
</script>
<script>
// Actualización automática cada 10 segundos
setInterval(function() {
    location.reload();
}, 10000);

// Notificación sonora cuando hay nuevos registros
let ultimoTotal = <?= $kpis['total_registros'] ?>;
setInterval(function() {
    fetch('<?= BASE_URL ?>modules/api/total_registros.php')
        .then(r => r.json())
        .then(data => {
            if (data.total > ultimoTotal) {
                // Sonido sutil
                const audio = new Audio('<?= BASE_URL ?>assets/sounds/notification.mp3');
                audio.volume = 0.3;
                audio.play().catch(() => {});
                ultimoTotal = data.total;
            }
        });
}, 5000);
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>