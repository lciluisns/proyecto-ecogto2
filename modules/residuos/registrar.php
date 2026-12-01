<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/upload_handler.php';

requerirAutenticacion();

$error = '';
$success = '';

// Obtener categorías activas
try {
    $stmt = $pdo->query("SELECT id, nombre, color_hex FROM categorias_residuos WHERE activo = 1 ORDER BY nombre");
    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener categorías: " . $e->getMessage());
    $categorias = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoria_id = filter_input(INPUT_POST, 'categoria_id', FILTER_VALIDATE_INT);
    $peso_kg = filter_input(INPUT_POST, 'peso_kg', FILTER_VALIDATE_FLOAT);
    $descripcion = sanitizarInput($_POST['descripcion'] ?? '');
    $fotos = $_FILES['fotos'] ?? null;
    
    // Validaciones
    if (!$categoria_id) {
        $error = 'Debe seleccionar una categoría válida.';
    } elseif (!$peso_kg || $peso_kg <= 0) {
        $error = 'El peso debe ser un número mayor a cero.';
    } elseif ($peso_kg > 1000) {
        $error = 'El peso no puede ser mayor a 1000 kg en un solo registro.';
    } else {
        try {
            // Insertar registro de residuo
            $stmt = $pdo->prepare("
                INSERT INTO registros_residuos (usuario_id, categoria_id, peso_kg, descripcion, grupo_registro)
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $_SESSION['user_id'],
                $categoria_id,
                $peso_kg,
                !empty($descripcion) ? $descripcion : null,
                $_SESSION['user_grupo']
            ]);
            
            $registroId = $pdo->lastInsertId();
            
            // Procesar múltiples fotos si se subieron
            if ($fotos && !empty($fotos['name'][0])) {
                $totalFotos = count($fotos['name']);
                $fotosSubidas = 0;
                $erroresSubida = [];
                
                for ($i = 0; $i < $totalFotos; $i++) {
                    // Crear estructura de archivo individual
                    $file = [
                        'name' => $fotos['name'][$i],
                        'type' => $fotos['type'][$i],
                        'tmp_name' => $fotos['tmp_name'][$i],
                        'error' => $fotos['error'][$i],
                        'size' => $fotos['size'][$i]
                    ];
                    
                    // Subir cada foto
                    $resultadoSubida = subirImagenResiduo($file);
                    
                    if ($resultadoSubida['success']) {
                        // Insertar en tabla de fotos
                        $stmtFoto = $pdo->prepare("
                            INSERT INTO fotos_residuos (registro_id, foto_ruta, foto_nombre_original, orden)
                            VALUES (?, ?, ?, ?)
                        ");
                        
                        $stmtFoto->execute([
                            $registroId,
                            $resultadoSubida['filename'],
                            $file['name'],
                            $i
                        ]);
                        
                        $fotosSubidas++;
                    } else {
                        $erroresSubida[] = $file['name'] . ': ' . $resultadoSubida['message'];
                    }
                }
                
                if ($fotosSubidas > 0) {
                    $success = "Residuo registrado exitosamente con {$fotosSubidas} foto(s).";
                }
                
                if (!empty($erroresSubida)) {
                    $error = "Algunas fotos no pudieron subirse:<br>" . implode('<br>', $erroresSubida);
                }
            } else {
                $success = 'Residuo registrado exitosamente (sin fotos).';
            }
            
            // Registrar en log
            registrarActividad(
                $_SESSION['user_id'],
                'Registro de residuo',
                'residuos',
                "Categoría ID: {$categoria_id}, Peso: {$peso_kg} kg, ID: {$registroId}"
            );
            
            // Limpiar formulario
            $_POST = [];
            
        } catch (PDOException $e) {
            error_log("Error al registrar residuo: " . $e->getMessage());
            $error = 'Error al guardar el registro en la base de datos.';
        }
    }
}

$pageTitle = 'Registrar Residuo - EcoGTO';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">
                    <i class="bi bi-plus-circle-fill"></i> Registrar Nuevo Residuo
                </h4>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i> <?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" enctype="multipart/form-data" id="formRegistro">
                    <!-- Categoría -->
                    <div class="mb-4">
                        <label for="categoria_id" class="form-label fw-bold">
                            <i class="bi bi-tag-fill"></i> Categoría de Residuo *
                        </label>
                        <select class="form-select form-select-lg" id="categoria_id" name="categoria_id" required>
                            <option value="">-- Seleccione una categoría --</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?= $cat['id'] ?>" 
                                        <?= (isset($_POST['categoria_id']) && $_POST['categoria_id'] == $cat['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Seleccione el tipo de residuo orgánico que está registrando.</div>
                    </div>
                    
                    <!-- Peso -->
                    <div class="mb-4">
                        <label for="peso_kg" class="form-label fw-bold">
                            <i class="bi bi-speedometer2"></i> Peso (kg) *
                        </label>
                        <div class="input-group input-group-lg">
                            <input type="number" 
                                   class="form-control" 
                                   id="peso_kg" 
                                   name="peso_kg" 
                                   step="0.001" 
                                   min="0.001" 
                                   max="1000"
                                   value="<?= htmlspecialchars($_POST['peso_kg'] ?? '') ?>"
                                   required>
                            <span class="input-group-text">kg</span>
                        </div>
                        <div class="form-text">Ingrese el peso en kilogramos (ej: 2.500 para 2 kilos y medio).</div>
                    </div>
                    
                    <!-- Descripción -->
                    <div class="mb-4">
                        <label for="descripcion" class="form-label fw-bold">
                            <i class="bi bi-chat-left-text-fill"></i> Descripción (Opcional)
                        </label>
                        <textarea class="form-control" 
                                  id="descripcion" 
                                  name="descripcion" 
                                  rows="3"
                                  maxlength="500"
                                  placeholder="Describa brevemente el residuo (ej: Restos de manzana y plátano de la cafetería)"><?= htmlspecialchars($_POST['descripcion'] ?? '') ?></textarea>
                        <div class="form-text">Máximo 500 caracteres.</div>
                    </div>
                    
                    <!-- Fotos Múltiples -->
                    <div class="mb-4">
                        <label for="fotos" class="form-label fw-bold">
                            <i class="bi bi-images"></i> Fotos de Evidencia (Opcional, múltiples)
                        </label>
                        <input type="file" 
                               class="form-control form-control-lg" 
                               id="fotos" 
                               name="fotos[]" 
                               multiple
                               accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">
                            <i class="bi bi-info-circle"></i> Puede seleccionar múltiples fotos. Formatos: JPG, PNG, WebP. Máximo 5 MB por foto.
                        </div>
                        
                        <!-- Preview de imágenes múltiples -->
                        <div id="previewContainer" class="mt-3" style="display: none;">
                            <label class="form-label">Vista previa (<span id="contadorFotos">0</span> fotos seleccionadas):</label>
                            <div id="previewGrid" class="row g-3">
                                <!-- Las vistas previas se agregarán aquí dinámicamente -->
                            </div>
                        </div>
                    </div>
                    
                    <!-- Botones -->
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="<?= BASE_URL ?>modules/residuos/historial.php" class="btn btn-outline-secondary btn-lg">
                            <i class="bi bi-arrow-left"></i> Cancelar
                        </a>
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-check-circle-fill"></i> Registrar Residuo
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Información adicional -->
        <div class="card mt-4 shadow-sm">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="bi bi-lightbulb-fill text-warning"></i> ¿Sabía que?
                </h5>
                <p class="card-text">
                    Cada kilogramo de residuo orgánico que se registra y compostea correctamente evita la emisión de aproximadamente 0.5 kg de CO₂ a la atmósfera. ¡Su contribución hace la diferencia!
                </p>
            </div>
        </div>
    </div>
</div>

<script>
// Preview de múltiples imágenes
document.getElementById('fotos').addEventListener('change', function(e) {
    const files = Array.from(e.target.files);
    const previewContainer = document.getElementById('previewContainer');
    const previewGrid = document.getElementById('previewGrid');
    const contadorFotos = document.getElementById('contadorFotos');
    
    // Limpiar previews anteriores
    previewGrid.innerHTML = '';
    
    if (files.length > 0) {
        previewContainer.style.display = 'block';
        contadorFotos.textContent = files.length;
        
        files.forEach((file, index) => {
            // Validar tamaño en cliente (5 MB)
            if (file.size > 5 * 1024 * 1024) {
                alert(`La foto "${file.name}" excede el tamaño máximo de 5 MB.`);
                return;
            }
            
            // Validar tipo MIME
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                alert(`La foto "${file.name}" no es un formato válido (JPG, PNG o WebP).`);
                return;
            }
            
            const reader = new FileReader();
            reader.onload = function(e) {
                const col = document.createElement('div');
                col.className = 'col-md-4 col-sm-6';
                col.innerHTML = `
                    <div class="card">
                        <img src="${e.target.result}" class="card-img-top" alt="Preview ${index + 1}" style="height: 150px; object-fit: cover;">
                        <div class="card-body p-2">
                            <small class="text-muted">${file.name.substring(0, 20)}...</small>
                        </div>
                    </div>
                `;
                previewGrid.appendChild(col);
            }
            reader.readAsDataURL(file);
        });
    } else {
        previewContainer.style.display = 'none';
    }
});

// Validación de peso en tiempo real
document.getElementById('peso_kg').addEventListener('input', function(e) {
    const valor = parseFloat(e.target.value);
    if (valor > 1000) {
        e.target.setCustomValidity('El peso no puede ser mayor a 1000 kg');
    } else if (valor <= 0) {
        e.target.setCustomValidity('El peso debe ser mayor a cero');
    } else {
        e.target.setCustomValidity('');
    }
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>