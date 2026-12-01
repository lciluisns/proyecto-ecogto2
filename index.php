<?php
/**
 * EcoGTO - Página Principal (Dashboard)
 * Punto de entrada de la aplicación
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

if (estaAutenticado()):
    
    $user_name = $_SESSION['user_name'];
    $user_rol = $_SESSION['user_rol'];
    $user_email = $_SESSION['user_email'];
    
    switch ($user_rol) {
        case 'admin':
            $mensaje = "Panel de Administración";
            $icono = "bi-shield-lock-fill";
            $color = "danger";
            break;
        case 'docente':
            $mensaje = "Panel Docente";
            $icono = "bi-mortarboard-fill";
            $color = "info";
            break;
        case 'estudiante':
            $mensaje = "Panel de Estudiante";
            $icono = "bi-person-fill";
            $color = "success";
            break;
        default:
            $mensaje = "Bienvenido";
            $icono = "bi-house-fill";
            $color = "primary";
    }
    
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>EcoGTO - Inicio</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
        <style>
            body { background: #f8f9fa; }
            .welcome-card {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                border-radius: 15px;
                padding: 40px;
                margin-bottom: 30px;
            }
            .action-card {
                transition: transform 0.2s, box-shadow 0.2s;
                border: none;
                border-radius: 10px;
                height: 100%;
                cursor: pointer;
            }
            .action-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 10px 20px rgba(0,0,0,0.15);
            }
            .action-card .icon-wrapper {
                width: 80px;
                height: 80px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 0 auto 15px;
                font-size: 2.5rem;
            }
            .certificate-card {
                border: 2px solid #0d6efd;
                background: linear-gradient(to right, #f8f9fa, #e9ecef);
            }
            .interactive-section {
                background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
                color: white;
                border-radius: 15px;
                padding: 30px;
                margin-top: 30px;
            }
            .interactive-card {
                background: rgba(255,255,255,0.95);
                color: #333;
                border-radius: 15px;
                padding: 25px;
                transition: all 0.3s;
                height: 100%;
            }
            .interactive-card:hover {
                transform: translateY(-8px);
                box-shadow: 0 15px 30px rgba(0,0,0,0.2);
            }
            .badge-new {
                position: absolute;
                top: -10px;
                right: -10px;
                background: #e74c3c;
                color: white;
                padding: 5px 12px;
                border-radius: 20px;
                font-size: 0.75rem;
                font-weight: bold;
                animation: pulse 2s infinite;
            }
            @keyframes pulse {
                0%, 100% { transform: scale(1); }
                50% { transform: scale(1.1); }
            }
        </style>
    </head>
    <body>
        <!-- Navbar -->
        <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
            <div class="container">
                <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>index.php">
                    <i class="bi bi-recycle"></i> EcoGTO
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="nav">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>modules/residuos/registrar.php">
                                <i class="bi bi-plus-circle"></i> Registrar
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>modules/residuos/historial.php">
                                <i class="bi bi-clock-history"></i> Historial
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>modules/estadisticas/dashboard.php">
                                <i class="bi bi-graph-up"></i> Estadísticas
                            </a>
                        </li>
                        <!-- NUEVO: Acceso a módulos interactivos -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-joystick"></i> Interactivo
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>modules/expo/kiosco.php" target="_blank">
                                    <i class="bi bi-tv-fill"></i> Modo Kiosco
                                </a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>modules/interactivo/simulador.php">
                                    <i class="bi bi-calculator-fill"></i> Simulador de Impacto
                                </a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>modules/interactivo/reto.php">
                                    <i class="bi bi-trophy-fill"></i> Reto del Día
                                </a></li>
                            </ul>
                        </li>
                        <?php if ($user_rol === 'admin'): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-gear-fill"></i> Admin
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>modules/admin/usuarios.php">Usuarios</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>modules/admin/categorias.php">Categorías</a></li>
                            </ul>
                        </li>
                        <?php endif; ?>
                    </ul>
                    <ul class="navbar-nav">
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle"></i> <?= htmlspecialchars($user_name) ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><span class="dropdown-item-text">
                                    <small class="text-muted"><?= htmlspecialchars($user_email) ?></small><br>
                                    <span class="badge bg-<?= $color ?>"><?= ucfirst($user_rol) ?></span>
                                </span></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>modules/auth/logout.php">
                                    <i class="bi bi-box-arrow-right"></i> Cerrar Sesión
                                </a></li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
        
        <!-- Contenido Principal -->
        <div class="container mt-4 mb-5">
            <!-- Bienvenida -->
            <div class="welcome-card">
                <h1 class="fw-bold"><i class="bi <?= $icono ?>"></i> <?= $mensaje ?></h1>
                <p class="lead mb-1">Hola <?= htmlspecialchars($user_name) ?>, bienvenido a EcoGTO</p>
                <small class="opacity-75">Gestión Inteligente de Residuos Orgánicos | Expo Emprende STEM 2026</small>
            </div>
            
            <!-- Acciones Rápidas -->
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <a href="<?= BASE_URL ?>modules/residuos/registrar.php" class="text-decoration-none">
                        <div class="card action-card">
                            <div class="card-body text-center p-4">
                                <div class="icon-wrapper bg-success bg-opacity-10 text-success">
                                    <i class="bi bi-plus-circle-fill"></i>
                                </div>
                                <h5 class="mt-3 fw-bold">Registrar Residuo</h5>
                                <p class="text-muted mb-0">Registre un nuevo residuo orgánico con evidencia fotográfica</p>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="<?= BASE_URL ?>modules/residuos/historial.php" class="text-decoration-none">
                        <div class="card action-card">
                            <div class="card-body text-center p-4">
                                <div class="icon-wrapper bg-primary bg-opacity-10 text-primary">
                                    <i class="bi bi-clock-history"></i>
                                </div>
                                <h5 class="mt-3 fw-bold">Ver Historial</h5>
                                <p class="text-muted mb-0">Consulte sus registros anteriores y sus fotos</p>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="<?= BASE_URL ?>modules/estadisticas/dashboard.php" class="text-decoration-none">
                        <div class="card action-card">
                            <div class="card-body text-center p-4">
                                <div class="icon-wrapper bg-warning bg-opacity-10 text-warning">
                                    <i class="bi bi-graph-up"></i>
                                </div>
                                <h5 class="mt-3 fw-bold">Estadísticas</h5>
                                <p class="text-muted mb-0">Vea el impacto ambiental en tiempo real</p>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- ============================================ -->
            <!-- NUEVA SECCIÓN: MÓDULOS INTERACTIVOS -->
            <!-- ============================================ -->
            <div class="interactive-section">
                <div class="text-center mb-4">
                    <h2 class="fw-bold">
                        <i class="bi bi-stars"></i> Experiencias Interactivas
                    </h2>
                    <p class="mb-0 opacity-90">
                        Explore nuestros módulos especiales diseñados para la Expo Emprende STEM 2026
                    </p>
                </div>
                
                <div class="row g-4">
                    <!-- Modo Kiosco -->
                    <div class="col-md-6">
                        <a href="<?= BASE_URL ?>modules/expo/kiosco.php" target="_blank" class="text-decoration-none">
                            <div class="interactive-card position-relative">
                                <span class="badge-new">NUEVO</span>
                                <div class="text-center">
                                    <div class="icon-wrapper bg-dark bg-opacity-10 text-dark mx-auto">
                                        <i class="bi bi-tv-fill"></i>
                                    </div>
                                    <h4 class="fw-bold mt-3">Modo Kiosco</h4>
                                    <p class="text-muted">
                                        Pantalla de monitoreo en vivo para proyectar en la Expo. 
                                        Muestra estadísticas actualizándose en tiempo real con animaciones.
                                    </p>
                                    <span class="btn btn-dark btn-lg mt-2">
                                        <i class="bi bi-box-arrow-up-right"></i> Abrir en pantalla completa
                                    </span>
                                </div>
                            </div>
                        </a>
                    </div>
                    
                    <!-- Simulador de Impacto -->
                    <div class="col-md-6">
                        <a href="<?= BASE_URL ?>modules/interactivo/simulador.php" class="text-decoration-none">
                            <div class="interactive-card position-relative">
                                <span class="badge-new">INTERACTIVO</span>
                                <div class="text-center">
                                    <div class="icon-wrapper bg-success bg-opacity-10 text-success mx-auto">
                                        <i class="bi bi-calculator-fill"></i>
                                    </div>
                                    <h4 class="fw-bold mt-3">Simulador de Impacto</h4>
                                    <p class="text-muted">
                                        Calcule el impacto ambiental proyectado de cualquier escuela. 
                                        Ingrese datos y vea resultados en tiempo real.
                                    </p>
                                    <span class="btn btn-success btn-lg mt-2">
                                        <i class="bi bi-play-circle-fill"></i> Iniciar Simulación
                                    </span>
                                </div>
                            </div>
                        </a>
                    </div>
                    
                    <!-- Reto del Día -->
                    <div class="col-md-6">
                        <a href="<?= BASE_URL ?>modules/interactivo/reto.php" class="text-decoration-none">
                            <div class="interactive-card position-relative">
                                <span class="badge-new">COMPETENCIA</span>
                                <div class="text-center">
                                    <div class="icon-wrapper bg-warning bg-opacity-10 text-warning mx-auto">
                                        <i class="bi bi-trophy-fill"></i>
                                    </div>
                                    <h4 class="fw-bold mt-3">Reto del Visitante</h4>
                                    <p class="text-muted">
                                        Registre un residuo de prueba y compita con otros visitantes 
                                        en el ranking del día. ¡Gane medallas!
                                    </p>
                                    <span class="btn btn-warning btn-lg mt-2 text-dark">
                                        <i class="bi bi-flag-fill"></i> Participar en el Reto
                                    </span>
                                </div>
                            </div>
                        </a>
                    </div>
                    
                    <!-- Certificados -->
                    <?php if ($user_rol === 'estudiante'): ?>
                    <div class="col-md-6">
                        <a href="<?= BASE_URL ?>modules/reportes/certificado.php?id=<?= $_SESSION['user_id'] ?>" class="text-decoration-none">
                            <div class="interactive-card">
                                <div class="text-center">
                                    <div class="icon-wrapper bg-primary bg-opacity-10 text-primary mx-auto">
                                        <i class="bi bi-award-fill"></i>
                                    </div>
                                    <h4 class="fw-bold mt-3">Mi Certificado</h4>
                                    <p class="text-muted">
                                        Descargue su certificado PDF con su impacto ambiental acumulado.
                                    </p>
                                    <span class="btn btn-primary btn-lg mt-2">
                                        <i class="bi bi-download"></i> Descargar PDF
                                    </span>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php else: ?>
                    <div class="col-md-6">
                        <a href="<?= BASE_URL ?>modules/reportes/reporte_general.php?fecha_inicio=<?= date('Y-m-01') ?>&fecha_fin=<?= date('Y-m-d') ?>" class="text-decoration-none">
                            <div class="interactive-card">
                                <div class="text-center">
                                    <div class="icon-wrapper bg-info bg-opacity-10 text-info mx-auto">
                                        <i class="bi bi-file-earmark-pdf-fill"></i>
                                    </div>
                                    <h4 class="fw-bold mt-3">Reportes PDF</h4>
                                    <p class="text-muted">
                                        Genere reportes detallados en PDF con estadísticas completas.
                                    </p>
                                    <span class="btn btn-info btn-lg mt-2 text-white">
                                        <i class="bi bi-printer-fill"></i> Generar Reporte
                                    </span>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Información de sesión -->
            <div class="alert alert-info mt-4 shadow-sm">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <i class="bi bi-info-circle-fill"></i> 
                        Sesión iniciada como: <strong><?= htmlspecialchars($user_name) ?></strong> 
                        <span class="badge bg-<?= $color ?> ms-2"><?= ucfirst($user_rol) ?></span>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <small class="text-muted d-block">
                            <i class="bi bi-clock"></i> Último acceso: <?= date('d/m/Y H:i') ?>
                        </small>
                        <small class="text-success">
                            <i class="bi bi-shield-check"></i> Conexión segura
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <footer class="bg-dark text-white text-center py-3 mt-auto">
            <div class="container">
                <small class="d-block mb-1">EcoGTO &copy; <?= date('Y') ?> - Gestión Inteligente de Residuos</small>
                <small class="text-muted">Desarrollado con estándares de ciberseguridad para la Expo Emprende STEM Guanajuato 2026</small>
            </div>
        </footer>
        
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
    
else:
    header("Location: " . BASE_URL . "modules/auth/login.php");
    exit();
endif;
?>