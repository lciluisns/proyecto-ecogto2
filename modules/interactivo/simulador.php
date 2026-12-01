<?php require_once __DIR__ . '/../../includes/auth.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simulador de Impacto - EcoGTO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .simulator-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            margin-top: 30px;
            margin-bottom: 30px;
        }
        .form-control:focus, .form-range:focus {
            border-color: #2ecc71;
            box-shadow: 0 0 0 0.2rem rgba(46, 204, 113, 0.25);
        }
        .result-box {
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            color: white;
        }
        .result-box:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }
        .result-number { 
            font-size: 2.2rem; 
            font-weight: bold;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.2);
        }
        .input-group-text {
            background: #2ecc71;
            color: white;
            border: none;
        }
        .live-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            background: #2ecc71;
            border-radius: 50%;
            animation: blink 1s infinite;
            margin-right: 8px;
        }
        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }
        .science-card {
            background: #f8f9fa;
            border-left: 5px solid;
            border-radius: 8px;
            padding: 20px;
            height: 100%;
            transition: transform 0.2s;
        }
        .science-card:hover {
            transform: translateY(-5px);
            background: #ffffff;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .science-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="simulator-card">
        <div class="text-center mb-4">
            <h1 class="fw-bold">
                <i class="bi bi-calculator-fill text-success"></i>
                Simulador de Impacto Ambiental
            </h1>
            <p class="text-muted fs-5">
                <span class="live-indicator"></span>
                Los resultados se actualizan automáticamente mientras ingresa los datos
            </p>
        </div>

        <div class="row">
            <!-- Panel de Entrada de Datos -->
            <div class="col-md-6">
                <h4 class="mb-4 text-primary">
                    <i class="bi bi-sliders"></i> Datos de su Escuela
                </h4>
                
                <div class="mb-4">
                    <label class="form-label fw-bold fs-5">
                        <i class="bi bi-people-fill text-primary"></i> Número de estudiantes
                    </label>
                    <div class="input-group input-group-lg">
                        <input type="number" class="form-control" 
                               id="numEstudiantes" value="500" min="1" max="10000">
                        <span class="input-group-text">alumnos</span>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold fs-5">
                        <i class="bi bi-trash-fill text-danger"></i> Kg de residuos por día
                    </label>
                    <div class="input-group input-group-lg">
                        <input type="number" class="form-control" 
                               id="kgPorDia" value="50" min="1" max="1000" step="0.1">
                        <span class="input-group-text">kg/día</span>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold fs-5">
                        <i class="bi bi-calendar-week text-info"></i> Días escolares al año
                    </label>
                    <div class="input-group input-group-lg">
                        <input type="number" class="form-control" 
                               id="diasEscolares" value="200" min="1" max="365">
                        <span class="input-group-text">días</span>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold fs-5">
                        <i class="bi bi-percent text-warning"></i> % de residuos desviados del vertedero (compostados o reducidos)
                    </label>
                    <input type="range" class="form-range" id="reduccion" 
                           min="10" max="80" value="60" step="5">
                    <div class="text-center mt-2">
                        <span class="badge bg-warning text-dark fs-3 px-4 py-2" id="reduccionVal">60%</span>
                    </div>
                </div>
            </div>

            <!-- Panel de Resultados -->
            <div class="col-md-6">
                <h4 class="mb-4 text-success">
                    <i class="bi bi-graph-up-arrow"></i> Impacto Anual Proyectado
                </h4>
                
                <div class="result-box" style="background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);">
                    <small class="opacity-90"><i class="bi bi-recycle"></i> Residuos gestionados al año</small>
                    <div class="result-number" id="resTotal">0 kg</div>
                </div>

                <div class="result-box" style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);">
                    <small class="opacity-90"><i class="bi bi-droplet-fill"></i> Agua ahorrada</small>
                    <div class="result-number" id="resAgua">0 L</div>
                </div>

                <div class="result-box" style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);">
                    <small class="opacity-90"><i class="bi bi-cloud-sun-fill"></i> CO₂ evitado</small>
                    <div class="result-number" id="resCO2">0 kg</div>
                </div>

                <div class="result-box" style="background: linear-gradient(135deg, #f39c12 0%, #d68910 100%);">
                    <small class="opacity-90"><i class="bi bi-lightning-charge-fill"></i> Energía salvada</small>
                    <div class="result-number" id="resEnergia">0 kWh</div>
                </div>

                <div class="alert alert-info mt-3 mb-0 border-0" style="background: #e8f4f8;">
                    <i class="bi bi-lightbulb-fill text-warning"></i> 
                    <strong>Equivalencia:</strong> <span id="equivalencia">-</span>
                </div>
            </div>
        </div>

        <!-- Fundamento Científico -->
        <div class="mt-5 pt-4 border-top">
            <h3 class="text-center fw-bold mb-4">
                <i class="bi bi-journal-bookmark-fill text-primary"></i> 
                Fundamento Científico: ¿Cómo calculamos el impacto?
            </h3>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="science-card" style="border-left-color: #3498db;">
                        <div class="science-icon text-primary"><i class="bi bi-droplet-fill"></i></div>
                        <h5 class="fw-bold">Ahorro de Agua</h5>
                        <p class="small text-muted mb-2">
                            <strong>¿Por qué?</strong> Cada kilogramo de comida desperdiciada arrastra consigo toda el agua que se usó para cultivarla (huella hídrica).
                        </p>
                        <p class="small mb-0">
                            <strong>¿Cómo?</strong> Al evitar que 1 kg de comida termine en la basura, salvamos los <strong>100 litros de agua</strong> que se necesitaron para producirlo. Además, el compost resultante retiene humedad en el suelo, reduciendo el riego futuro.
                        </p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="science-card" style="border-left-color: #e74c3c;">
                        <div class="science-icon text-danger"><i class="bi bi-cloud-sun-fill"></i></div>
                        <h5 class="fw-bold">Reducción de CO₂</h5>
                        <p class="small text-muted mb-2">
                            <strong>¿Por qué?</strong> La basura orgánica en vertederos se pudre sin oxígeno (anaeróbicamente), liberando <em>metano</em>, un gas 25 veces más contaminante que el CO₂.
                        </p>
                        <p class="small mb-0">
                            <strong>¿Cómo?</strong> Al desviar los residuos hacia el compostaje (que es aeróbico), evitamos la generación de metano. Por cada kilo compostado, evitamos la emisión de <strong>0.5 kg de CO₂ equivalente</strong> a la atmósfera.
                        </p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="science-card" style="border-left-color: #f39c12;">
                        <div class="science-icon text-warning"><i class="bi bi-lightning-charge-fill"></i></div>
                        <h5 class="fw-bold">Ahorro de Energía</h5>
                        <p class="small text-muted mb-2">
                            <strong>¿Por qué?</strong> La industria química consume cantidades masivas de energía (gas natural) para fabricar fertilizantes sintéticos mediante el proceso Haber-Bosch.
                        </p>
                        <p class="small mb-0">
                            <strong>¿Cómo?</strong> El compost es un fertilizante orgánico natural que sustituye a los químicos. Por cada kilo de compost producido, ahorramos <strong>0.3 kWh</strong> de energía industrial que se hubiera usado para fabricar fertilizante sintético.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Esperar a que el DOM esté completamente cargado
document.addEventListener('DOMContentLoaded', function() {
    
    // Función para formatear números
    function formatearNumero(num) {
        return num.toLocaleString('es-MX', {maximumFractionDigits: 0});
    }

    // Función principal de cálculo
    function calcular() {
        try {
            // Obtener valores de los inputs
            const estudiantes = parseFloat(document.getElementById('numEstudiantes').value) || 0;
            const kgDia = parseFloat(document.getElementById('kgPorDia').value) || 0;
            const dias = parseFloat(document.getElementById('diasEscolares').value) || 0;
            const reduccion = parseFloat(document.getElementById('reduccion').value) || 0;

            // Actualizar el badge del porcentaje
            document.getElementById('reduccionVal').textContent = reduccion + '%';

            // Calcular resultados
            const totalAnual = kgDia * dias;
            const gestionado = totalAnual * (reduccion / 100);
            const agua = gestionado * 100;
            const co2 = gestionado * 0.5;
            const energia = gestionado * 0.3;

            // Mostrar resultados formateados
            document.getElementById('resTotal').textContent = formatearNumero(gestionado) + ' kg';
            document.getElementById('resAgua').textContent = formatearNumero(agua) + ' L';
            document.getElementById('resCO2').textContent = formatearNumero(co2) + ' kg';
            document.getElementById('resEnergia').textContent = formatearNumero(energia) + ' kWh';

            // Calcular equivalencias
            const arboles = Math.round(co2 / 22);
            const autos = Math.round(co2 / 0.25);
            const focos = Math.round(energia / 0.01);
            
            document.getElementById('equivalencia').innerHTML = 
                '🌳 Equivale a plantar <strong>' + formatearNumero(arboles) + ' árboles</strong> | ' +
                '🚗 Retirar <strong>' + formatearNumero(autos) + ' km</strong> de autos | ' +
                '💡 Mantener <strong>' + formatearNumero(focos) + ' focos LED</strong> encendidos 1 hora';
            
        } catch (error) {
            console.error('Error en cálculo:', error);
        }
    }

    // Adjuntar event listeners a todos los inputs
    const inputs = ['numEstudiantes', 'kgPorDia', 'diasEscolares'];
    inputs.forEach(function(id) {
        const elemento = document.getElementById(id);
        if (elemento) {
            elemento.addEventListener('input', calcular);
            elemento.addEventListener('change', calcular);
            elemento.addEventListener('keyup', calcular);
        }
    });

    // Adjuntar event listener al slider
    const slider = document.getElementById('reduccion');
    if (slider) {
        slider.addEventListener('input', calcular);
        slider.addEventListener('change', calcular);
    }

    // Calcular al cargar la página
    calcular();
    
    console.log('Simulador inicializado correctamente');
});
</script>
</body>
</html>