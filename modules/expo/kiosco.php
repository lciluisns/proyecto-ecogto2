<?php
require_once __DIR__ . '/../../includes/auth.php';

// Obtener datos en tiempo real
try {
    $stmt = $pdo->query("
        SELECT 
            SUM(peso_kg) AS total_kg,
            COUNT(*) AS total_registros,
            COUNT(DISTINCT usuario_id) AS total_usuarios
        FROM registros_residuos
    ");
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Últimos 5 registros
    $stmt = $pdo->query("
        SELECT r.*, u.nombre, u.apellidos, u.grupo, c.nombre AS categoria
        FROM registros_residuos r
        INNER JOIN usuarios u ON r.usuario_id = u.id
        INNER JOIN categorias_residuos c ON r.categoria_id = c.id
        ORDER BY r.fecha_registro DESC
        LIMIT 5
    ");
    $ultimos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Ranking de grupos
    $stmt = $pdo->query("
        SELECT grupo_registro, SUM(peso_kg) AS total
        FROM registros_residuos
        WHERE grupo_registro IS NOT NULL
        GROUP BY grupo_registro
        ORDER BY total DESC
        LIMIT 5
    ");
    $ranking = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $stats = ['total_kg' => 0, 'total_registros' => 0, 'total_usuarios' => 0];
    $ultimos = [];
    $ranking = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>EcoGTO - Modo Expo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #0f2027 0%, #203a43 50%, #2c5364 100%);
            color: white;
            font-family: 'Segoe UI', sans-serif;
            overflow: hidden;
        }
        .kpi-card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            border: 2px solid rgba(46, 204, 113, 0.3);
        }
        .kpi-number {
            font-size: 4rem;
            font-weight: bold;
            color: #2ecc71;
            text-shadow: 0 0 20px rgba(46, 204, 113, 0.5);
        }
        .feed-item {
            background: rgba(255,255,255,0.05);
            border-left: 4px solid #2ecc71;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            animation: slideIn 0.5s ease-out;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }
        .ranking-item {
            display: flex;
            align-items: center;
            padding: 12px;
            background: rgba(255,255,255,0.05);
            margin-bottom: 8px;
            border-radius: 10px;
        }
        .ranking-position {
            font-size: 1.5rem;
            font-weight: bold;
            width: 50px;
            color: #f1c40f;
        }
        .live-indicator {
            display: inline-block;
            width: 12px;
            height: 12px;
            background: #e74c3c;
            border-radius: 50%;
            animation: pulse 1.5s infinite;
            margin-right: 8px;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <!-- Header -->
        <div class="row mb-4">
            <div class="col-12 text-center">
                <h1 class="display-3 fw-bold">
                    <i class="bi bi-recycle"></i> EcoGTO
                </h1>
                <p class="lead">
                    <span class="live-indicator"></span>
                    MONITOREO EN VIVO - Expo Emprende STEM 2026
                </p>
            </div>
        </div>

        <!-- KPIs -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="kpi-card">
                    <i class="bi bi-recycle" style="font-size: 3rem; color: #2ecc71;"></i>
                    <div class="kpi-number" id="totalKg"><?= number_format($stats['total_kg'], 1) ?></div>
                    <p class="mb-0 fs-4">Kilogramos Registrados</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="kpi-card">
                    <i class="bi bi-cloud-sun" style="font-size: 3rem; color: #3498db;"></i>
                    <div class="kpi-number" id="co2"><?= number_format($stats['total_kg'] * 0.5, 1) ?></div>
                    <p class="mb-0 fs-4">Kg de CO₂ Evitados</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="kpi-card">
                    <i class="bi bi-droplet" style="font-size: 3rem; color: #1abc9c;"></i>
                    <div class="kpi-number" id="agua"><?= number_format($stats['total_kg'] * 100, 0) ?></div>
                    <p class="mb-0 fs-4">Litros de Agua Ahorrados</p>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Feed en vivo -->
            <div class="col-md-7">
                <div class="kpi-card">
                    <h3 class="mb-3"><i class="bi bi-broadcast"></i> Actividad en Vivo</h3>
                    <div id="feedContainer">
                        <?php foreach ($ultimos as $reg): ?>
                            <div class="feed-item">
                                <strong><?= htmlspecialchars($reg['nombre'] . ' ' . $reg['apellidos']) ?></strong>
                                <span class="badge bg-info ms-2"><?= $reg['grupo'] ?></span>
                                <span class="ms-2">registró</span>
                                <strong class="text-success"><?= $reg['peso_kg'] ?> kg</strong>
                                <span class="ms-2">de</span>
                                <em><?= htmlspecialchars($reg['categoria']) ?></em>
                                <small class="d-block text-muted mt-1">
                                    <i class="bi bi-clock"></i> hace <?= time() - strtotime($reg['fecha_registro']) ?> segundos
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Ranking -->
            <div class="col-md-5">
                <div class="kpi-card">
                    <h3 class="mb-3"><i class="bi bi-trophy-fill" style="color: #f1c40f;"></i> Ranking de Grupos</h3>
                    <div id="rankingContainer">
                        <?php foreach ($ranking as $index => $grupo): ?>
                            <div class="ranking-item">
                                <div class="ranking-position">#<?= $index + 1 ?></div>
                                <div class="flex-grow-1">
                                    <strong class="fs-4"><?= htmlspecialchars($grupo['grupo_registro']) ?></strong>
                                </div>
                                <div class="text-end">
                                    <span class="fs-3 fw-bold text-success"><?= number_format($grupo['total'], 1) ?> kg</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Actualización automática cada 5 segundos
        setInterval(function() {
            location.reload();
        }, 5000);
    </script>
</body>
</html>