<?php
require_once __DIR__ . '/../../includes/auth.php';

requerirRol('admin', BASE_URL . 'index.php');

$error = '';
$success = '';
$csrfToken = generarTokenCSRF();

// ============================================
// PROCESAR ACCIONES POST
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validarTokenCSRF($_POST['csrf_token'])) {
        $error = 'Token de seguridad inválido.';
    } else {
        $accionPost = $_POST['accion'] ?? '';
        
        try {
            switch ($accionPost) {
                case 'crear':
                    $nombre = sanitizarInput($_POST['nombre'] ?? '');
                    $descripcion = sanitizarInput($_POST['descripcion'] ?? '');
                    $color_hex = sanitizarInput($_POST['color_hex'] ?? '#2ecc71');
                    
                    if (empty($nombre)) {
                        throw new Exception('El nombre de la categoría es obligatorio.');
                    }
                    if (strlen($nombre) > 50) {
                        throw new Exception('El nombre no puede exceder 50 caracteres.');
                    }
                    // Validar formato de color hex
                    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color_hex)) {
                        throw new Exception('El color debe tener formato hexadecimal válido (ej: #2ecc71).');
                    }
                    
                    // Verificar nombre único
                    $stmt = $pdo->prepare("SELECT id FROM categorias_residuos WHERE nombre = ?");
                    $stmt->execute([$nombre]);
                    if ($stmt->fetch()) {
                        throw new Exception('Ya existe una categoría con ese nombre.');
                    }
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO categorias_residuos (nombre, descripcion, color_hex, activo)
                        VALUES (?, ?, ?, 1)
                    ");
                    $stmt->execute([$nombre, $descripcion, $color_hex]);
                    
                    registrarActividad($_SESSION['user_id'], 'Crear categoría', 'admin', "Categoría: $nombre");
                    regenerarTokenCSRF();
                    $success = "Categoría '$nombre' creada exitosamente.";
                    break;
                    
                case 'editar':
                    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                    $nombre = sanitizarInput($_POST['nombre'] ?? '');
                    $descripcion = sanitizarInput($_POST['descripcion'] ?? '');
                    $color_hex = sanitizarInput($_POST['color_hex'] ?? '#2ecc71');
                    
                    if (!$id) {
                        throw new Exception('ID de categoría inválido.');
                    }
                    if (empty($nombre)) {
                        throw new Exception('El nombre es obligatorio.');
                    }
                    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color_hex)) {
                        throw new Exception('Color hexadecimal inválido.');
                    }
                    
                    // Verificar nombre único (excluyendo la actual)
                    $stmt = $pdo->prepare("SELECT id FROM categorias_residuos WHERE nombre = ? AND id != ?");
                    $stmt->execute([$nombre, $id]);
                    if ($stmt->fetch()) {
                        throw new Exception('Ya existe otra categoría con ese nombre.');
                    }
                    
                    $stmt = $pdo->prepare("
                        UPDATE categorias_residuos SET nombre=?, descripcion=?, color_hex=?
                        WHERE id=?
                    ");
                    $stmt->execute([$nombre, $descripcion, $color_hex, $id]);
                    
                    registrarActividad($_SESSION['user_id'], 'Editar categoría', 'admin', "Categoría ID: $id");
                    regenerarTokenCSRF();
                    $success = "Categoría actualizada exitosamente.";
                    break;
                    
                case 'toggle_activo':
                    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                    if (!$id) {
                        throw new Exception('ID inválido.');
                    }
                    
                    // Verificar que no sea la única activa
                    $stmt = $pdo->prepare("SELECT activo FROM categorias_residuos WHERE id = ?");
                    $stmt->execute([$id]);
                    $cat = $stmt->fetch();
                    
                    if ($cat && $cat['activo'] == 1) {
                        $stmt = $pdo->query("SELECT COUNT(*) FROM categorias_residuos WHERE activo = 1");
                        if ($stmt->fetchColumn() <= 1) {
                            throw new Exception('Debe haber al menos una categoría activa.');
                        }
                    }
                    
                    $stmt = $pdo->prepare("UPDATE categorias_residuos SET activo = NOT activo WHERE id = ?");
                    $stmt->execute([$id]);
                    
                    registrarActividad($_SESSION['user_id'], 'Cambiar estado categoría', 'admin', "Categoría ID: $id");
                    regenerarTokenCSRF();
                    $success = "Estado de la categoría actualizado.";
                    break;
                    
                case 'eliminar':
                    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                    if (!$id) {
                        throw new Exception('ID inválido.');
                    }
                    
                    // Verificar que no tenga registros asociados
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM registros_residuos WHERE categoria_id = ?");
                    $stmt->execute([$id]);
                    if ($stmt->fetchColumn() > 0) {
                        throw new Exception('No se puede eliminar: esta categoría tiene registros asociados.');
                    }
                    
                    $stmt = $pdo->prepare("DELETE FROM categorias_residuos WHERE id = ?");
                    $stmt->execute([$id]);
                    
                    registrarActividad($_SESSION['user_id'], 'Eliminar categoría', 'admin', "Categoría ID: $id");
                    regenerarTokenCSRF();
                    $success = "Categoría eliminada exitosamente.";
                    break;
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

// ============================================
// OBTENER DATOS
// ============================================
try {
    $stmt = $pdo->query("
        SELECT c.*, 
               (SELECT COUNT(*) FROM registros_residuos WHERE categoria_id = c.id) AS total_usos
        FROM categorias_residuos c
        ORDER BY c.nombre ASC
    ");
    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Categoría a editar
    $categoriaEditar = null;
    if (isset($_GET['accion']) && $_GET['accion'] === 'editar' && isset($_GET['id'])) {
        $idEditar = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $stmt = $pdo->prepare("SELECT * FROM categorias_residuos WHERE id = ?");
        $stmt->execute([$idEditar]);
        $categoriaEditar = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
} catch (PDOException $e) {
    error_log("Error en admin categorías: " . $e->getMessage());
    $categorias = [];
    $error = 'Error al cargar las categorías.';
}

$pageTitle = 'Administración de Categorías - EcoGTO';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="bi bi-tags-fill"></i> Administración de Categorías
    </h2>
    <?php if (!isset($_GET['accion']) || $_GET['accion'] !== 'editar'): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrear">
            <i class="bi bi-plus-circle-fill"></i> Nueva Categoría
        </button>
    <?php else: ?>
        <a href="<?= BASE_URL ?>modules/admin/categorias.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Volver al listado
        </a>
    <?php endif; ?>
</div>

<!-- Alertas -->
<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Formulario de Edición -->
<?php if (isset($_GET['accion']) && $_GET['accion'] === 'editar' && $categoriaEditar): ?>
<div class="card shadow-sm mb-4">
    <div class="card-header bg-warning text-dark">
        <h5 class="mb-0">
            <i class="bi bi-pencil-fill"></i> Editar Categoría #<?= $categoriaEditar['id'] ?>
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <input type="hidden" name="accion" value="editar">
            <input type="hidden" name="id" value="<?= $categoriaEditar['id'] ?>">
            
            <div class="row">
                <div class="col-md-8 mb-3">
                    <label for="edit_nombre" class="form-label">Nombre *</label>
                    <input type="text" class="form-control" id="edit_nombre" name="nombre" 
                           value="<?= htmlspecialchars($categoriaEditar['nombre']) ?>" 
                           maxlength="50" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="edit_color" class="form-label">Color *</label>
                    <div class="input-group">
                        <input type="color" class="form-control form-control-color" 
                               id="edit_color" name="color_hex" 
                               value="<?= htmlspecialchars($categoriaEditar['color_hex']) ?>">
                        <input type="text" class="form-control" 
                               value="<?= htmlspecialchars($categoriaEditar['color_hex']) ?>"
                               id="edit_color_text" readonly>
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="edit_descripcion" class="form-label">Descripción</label>
                <textarea class="form-control" id="edit_descripcion" name="descripcion" 
                          rows="3"><?= htmlspecialchars($categoriaEditar['descripcion'] ?? '') ?></textarea>
            </div>
            
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-warning">
                    <i class="bi bi-check-circle-fill"></i> Guardar Cambios
                </button>
                <a href="<?= BASE_URL ?>modules/admin/categorias.php" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle"></i> Cancelar
                </a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Tabla de Categorías -->
<?php if (!isset($_GET['accion']) || $_GET['accion'] !== 'editar'): ?>
<div class="card shadow-sm">
    <div class="card-body">
        <?php if (empty($categorias)): ?>
            <div class="text-center py-5">
                <i class="bi bi-tags" style="font-size: 3rem; color: #ccc;"></i>
                <p class="text-muted mt-3">No hay categorías registradas.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Color</th>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Usos</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categorias as $cat): ?>
                            <tr>
                                <td>#<?= $cat['id'] ?></td>
                                <td>
                                    <span class="badge" 
                                          style="background-color: <?= htmlspecialchars($cat['color_hex']) ?>; 
                                                 min-width: 60px; padding: 8px;">
                                        <?= htmlspecialchars($cat['color_hex']) ?>
                                    </span>
                                </td>
                                <td><strong><?= htmlspecialchars($cat['nombre']) ?></strong></td>
                                <td>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($cat['descripcion'] ?? '-') ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?= $cat['total_usos'] ?></span>
                                </td>
                                <td>
                                    <?php if ($cat['activo']): ?>
                                        <span class="badge bg-success">Activa</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactiva</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="?accion=editar&id=<?= $cat['id'] ?>" 
                                           class="btn btn-outline-primary" title="Editar">
                                            <i class="bi bi-pencil-fill"></i>
                                        </a>
                                        <form method="POST" action="" class="d-inline"
                                              onsubmit="return confirm('¿Cambiar estado de esta categoría?');">
                                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                            <input type="hidden" name="accion" value="toggle_activo">
                                            <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                            <button type="submit" class="btn btn-outline-warning" 
                                                    title="<?= $cat['activo'] ? 'Desactivar' : 'Activar' ?>">
                                                <i class="bi bi-toggle-<?= $cat['activo'] ? 'on' : 'off' ?>"></i>
                                            </button>
                                        </form>
                                        <?php if ($cat['total_usos'] == 0): ?>
                                            <form method="POST" action="" class="d-inline"
                                                  onsubmit="return confirm('¿ELIMINAR esta categoría?');">
                                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                                <button type="submit" class="btn btn-outline-danger" title="Eliminar">
                                                    <i class="bi bi-trash-fill"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <button class="btn btn-outline-danger" disabled 
                                                    title="No se puede eliminar: tiene registros asociados">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Modal Crear Categoría -->
<div class="modal fade" id="modalCrear" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-plus-circle-fill"></i> Nueva Categoría
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                    <input type="hidden" name="accion" value="crear">
                    
                    <div class="mb-3">
                        <label for="crear_nombre" class="form-label">Nombre *</label>
                        <input type="text" class="form-control" id="crear_nombre" name="nombre" 
                               maxlength="50" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="crear_color" class="form-label">Color *</label>
                        <div class="input-group">
                            <input type="color" class="form-control form-control-color" 
                                   id="crear_color" name="color_hex" value="#2ecc71">
                            <input type="text" class="form-control" value="#2ecc71" 
                                   id="crear_color_text" readonly>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="crear_descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control" id="crear_descripcion" name="descripcion" 
                                  rows="3" placeholder="Describa el tipo de residuo..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle-fill"></i> Crear Categoría
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Sincronizar color picker con texto
document.getElementById('crear_color').addEventListener('input', function(e) {
    document.getElementById('crear_color_text').value = e.target.value.toUpperCase();
});

<?php if ($categoriaEditar): ?>
document.getElementById('edit_color').addEventListener('input', function(e) {
    document.getElementById('edit_color_text').value = e.target.value.toUpperCase();
});
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>