<?php
require_once __DIR__ . '/../../includes/auth.php';

// Solo administradores pueden acceder
requerirRol('admin', BASE_URL . 'index.php');

$error = '';
$success = '';
$accion = $_GET['accion'] ?? 'listar';

// Generar token CSRF
$csrfToken = generarTokenCSRF();

// ============================================
// PROCESAR ACCIONES POST
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar CSRF
    if (!isset($_POST['csrf_token']) || !validarTokenCSRF($_POST['csrf_token'])) {
        $error = 'Token de seguridad inválido. Intente nuevamente.';
    } else {
        $accionPost = $_POST['accion'] ?? '';
        
        try {
            switch ($accionPost) {
                case 'crear':
                    $nombre = sanitizarInput($_POST['nombre'] ?? '');
                    $apellidos = sanitizarInput($_POST['apellidos'] ?? '');
                    $email = sanitizarInput($_POST['email'] ?? '');
                    $password = $_POST['password'] ?? '';
                    $rol = sanitizarInput($_POST['rol'] ?? 'estudiante');
                    $grupo = !empty($_POST['grupo']) ? sanitizarInput($_POST['grupo']) : null;
                    $materia = !empty($_POST['materia']) ? sanitizarInput($_POST['materia']) : null;
                    
                    // Validaciones
                    if (empty($nombre) || empty($apellidos) || empty($email) || empty($password)) {
                        throw new Exception('Todos los campos obligatorios deben estar completos.');
                    }
                    if (!validarEmail($email)) {
                        throw new Exception('El correo electrónico no es válido.');
                    }
                    if (!validarPassword($password)) {
                        throw new Exception('La contraseña debe tener al menos 8 caracteres, una mayúscula y un número.');
                    }
                    
                    // Verificar email único
                    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
                    $stmt->execute([$email]);
                    if ($stmt->fetch()) {
                        throw new Exception('El correo electrónico ya está registrado.');
                    }
                    
                    // Verificar que no sea el último admin si se intenta crear otro admin
                    // (no aplica aquí, pero es buena práctica)
                    
                    $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO usuarios (nombre, apellidos, email, password, rol, grupo, materia, activo)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 1)
                    ");
                    $stmt->execute([$nombre, $apellidos, $email, $passwordHash, $rol, $grupo, $materia]);
                    
                    registrarActividad($_SESSION['user_id'], 'Crear usuario', 'admin', "Usuario creado: $email (Rol: $rol)");
                    regenerarTokenCSRF();
                    $success = "Usuario '$nombre $apellidos' creado exitosamente.";
                    break;
                    
                case 'editar':
                    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                    $nombre = sanitizarInput($_POST['nombre'] ?? '');
                    $apellidos = sanitizarInput($_POST['apellidos'] ?? '');
                    $email = sanitizarInput($_POST['email'] ?? '');
                    $rol = sanitizarInput($_POST['rol'] ?? 'estudiante');
                    $grupo = !empty($_POST['grupo']) ? sanitizarInput($_POST['grupo']) : null;
                    $materia = !empty($_POST['materia']) ? sanitizarInput($_POST['materia']) : null;
                    $password = $_POST['password'] ?? '';
                    
                    if (!$id) {
                        throw new Exception('ID de usuario inválido.');
                    }
                    if (empty($nombre) || empty($apellidos) || empty($email)) {
                        throw new Exception('Los campos nombre, apellidos y email son obligatorios.');
                    }
                    if (!validarEmail($email)) {
                        throw new Exception('El correo electrónico no es válido.');
                    }
                    
                    // Verificar que no se esté editando a sí mismo para cambiar el rol
                    if ($id == $_SESSION['user_id'] && $rol !== 'admin') {
                        throw new Exception('No puede cambiar su propio rol de administrador.');
                    }
                    
                    // Verificar email único (excluyendo el usuario actual)
                    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
                    $stmt->execute([$email, $id]);
                    if ($stmt->fetch()) {
                        throw new Exception('El correo electrónico ya está en uso por otro usuario.');
                    }
                    
                    // Actualizar datos
                    if (!empty($password)) {
                        if (!validarPassword($password)) {
                            throw new Exception('La contraseña debe tener al menos 8 caracteres, una mayúscula y un número.');
                        }
                        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
                        $stmt = $pdo->prepare("
                            UPDATE usuarios SET nombre=?, apellidos=?, email=?, password=?, rol=?, grupo=?, materia=?
                            WHERE id=?
                        ");
                        $stmt->execute([$nombre, $apellidos, $email, $passwordHash, $rol, $grupo, $materia, $id]);
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE usuarios SET nombre=?, apellidos=?, email=?, rol=?, grupo=?, materia=?
                            WHERE id=?
                        ");
                        $stmt->execute([$nombre, $apellidos, $email, $rol, $grupo, $materia, $id]);
                    }
                    
                    registrarActividad($_SESSION['user_id'], 'Editar usuario', 'admin', "Usuario editado ID: $id");
                    regenerarTokenCSRF();
                    $success = "Usuario actualizado exitosamente.";
                    break;
                    
                case 'toggle_activo':
                    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                    
                    if (!$id) {
                        throw new Exception('ID de usuario inválido.');
                    }
                    if ($id == $_SESSION['user_id']) {
                        throw new Exception('No puede desactivar su propia cuenta.');
                    }
                    
                    // Verificar que no sea el último admin activo
                    $stmt = $pdo->prepare("SELECT rol, activo FROM usuarios WHERE id = ?");
                    $stmt->execute([$id]);
                    $usuario = $stmt->fetch();
                    
                    if ($usuario && $usuario['rol'] === 'admin' && $usuario['activo'] == 1) {
                        // Contar admins activos
                        $stmt = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'admin' AND activo = 1");
                        if ($stmt->fetchColumn() <= 1) {
                            throw new Exception('No puede desactivar al último administrador activo.');
                        }
                    }
                    
                    $stmt = $pdo->prepare("UPDATE usuarios SET activo = NOT activo WHERE id = ?");
                    $stmt->execute([$id]);
                    
                    registrarActividad($_SESSION['user_id'], 'Cambiar estado usuario', 'admin', "Usuario ID: $id");
                    regenerarTokenCSRF();
                    $success = "Estado del usuario actualizado.";
                    break;
                    
                case 'eliminar':
                    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                    
                    if (!$id) {
                        throw new Exception('ID de usuario inválido.');
                    }
                    if ($id == $_SESSION['user_id']) {
                        throw new Exception('No puede eliminar su propia cuenta.');
                    }
                    
                    // Verificar que no sea el último admin
                    $stmt = $pdo->prepare("SELECT rol FROM usuarios WHERE id = ?");
                    $stmt->execute([$id]);
                    $usuario = $stmt->fetch();
                    
                    if ($usuario && $usuario['rol'] === 'admin') {
                        $stmt = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'admin' AND activo = 1");
                        if ($stmt->fetchColumn() <= 1) {
                            throw new Exception('No puede eliminar al último administrador.');
                        }
                    }
                    
                    $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
                    $stmt->execute([$id]);
                    
                    registrarActividad($_SESSION['user_id'], 'Eliminar usuario', 'admin', "Usuario ID: $id");
                    regenerarTokenCSRF();
                    $success = "Usuario eliminado exitosamente.";
                    break;
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

// ============================================
// OBTENER DATOS PARA LISTADO Y FORMULARIOS
// ============================================
try {
    // Filtros de búsqueda
    $busqueda = $_GET['busqueda'] ?? '';
    $filtroRol = $_GET['rol'] ?? '';
    
    $where = [];
    $params = [];
    
    if (!empty($busqueda)) {
        $where[] = "(u.nombre LIKE ? OR u.apellidos LIKE ? OR u.email LIKE ? OR u.grupo LIKE ?)";
        $busq = "%$busqueda%";
        $params = array_merge($params, [$busq, $busq, $busq, $busq]);
    }
    
    if (!empty($filtroRol)) {
        $where[] = "u.rol = ?";
        $params[] = $filtroRol;
    }
    
    $whereSQL = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
    
    $stmt = $pdo->prepare("
        SELECT u.*, 
               (SELECT COUNT(*) FROM registros_residuos WHERE usuario_id = u.id) AS total_registros
        FROM usuarios u
        $whereSQL
        ORDER BY u.fecha_registro DESC
    ");
    $stmt->execute($params);
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Usuario a editar (si aplica)
    $usuarioEditar = null;
    if ($accion === 'editar' && isset($_GET['id'])) {
        $idEditar = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmt->execute([$idEditar]);
        $usuarioEditar = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
} catch (PDOException $e) {
    error_log("Error en admin usuarios: " . $e->getMessage());
    $usuarios = [];
    $error = 'Error al cargar los usuarios.';
}

$pageTitle = 'Administración de Usuarios - EcoGTO';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="bi bi-people-fill"></i> Administración de Usuarios
    </h2>
    <?php if ($accion === 'listar'): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrear">
            <i class="bi bi-person-plus-fill"></i> Nuevo Usuario
        </button>
    <?php else: ?>
        <a href="<?= BASE_URL ?>modules/admin/usuarios.php" class="btn btn-outline-secondary">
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

<!-- Filtros y Búsqueda -->
<?php if ($accion === 'listar'): ?>
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <input type="hidden" name="accion" value="listar">
            <div class="col-md-6">
                <label for="busqueda" class="form-label">Buscar</label>
                <input type="text" class="form-control" id="busqueda" name="busqueda" 
                       value="<?= htmlspecialchars($busqueda) ?>" 
                       placeholder="Nombre, email o grupo...">
            </div>
            <div class="col-md-4">
                <label for="rol" class="form-label">Filtrar por Rol</label>
                <select class="form-select" id="rol" name="rol">
                    <option value="">Todos los roles</option>
                    <option value="admin" <?= $filtroRol === 'admin' ? 'selected' : '' ?>>Administrador</option>
                    <option value="docente" <?= $filtroRol === 'docente' ? 'selected' : '' ?>>Docente</option>
                    <option value="estudiante" <?= $filtroRol === 'estudiante' ? 'selected' : '' ?>>Estudiante</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Buscar
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Tabla de Usuarios -->
<div class="card shadow-sm">
    <div class="card-body">
        <?php if (empty($usuarios)): ?>
            <div class="text-center py-5">
                <i class="bi bi-people" style="font-size: 3rem; color: #ccc;"></i>
                <p class="text-muted mt-3">No se encontraron usuarios.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Grupo/Materia</th>
                            <th>Registros</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $u): ?>
                            <tr class="<?= $u['id'] == $_SESSION['user_id'] ? 'table-info' : '' ?>">
                                <td>#<?= $u['id'] ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($u['nombre'] . ' ' . $u['apellidos']) ?></strong>
                                    <?php if ($u['id'] == $_SESSION['user_id']): ?>
                                        <span class="badge bg-info ms-1">Tú</span>
                                    <?php endif; ?>
                                </td>
                                <td><small><?= htmlspecialchars($u['email']) ?></small></td>
                                <td>
                                <?php
                                    switch ($u['rol']) {
                                        case 'admin':
                                            $badgeClass = 'bg-danger';
                                            break;
                                        case 'docente':
                                            $badgeClass = 'bg-info';
                                            break;
                                        case 'estudiante':
                                            $badgeClass = 'bg-success';
                                            break;
                                        default:
                                            $badgeClass = 'bg-secondary';
                                    }
                                ?>
                                    <span class="badge <?= $badgeClass ?>"><?= ucfirst($u['rol']) ?></span>
                                </td>
                                <td>
                                    <small>
                                        <?= htmlspecialchars($u['grupo'] ?? $u['materia'] ?? '-') ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?= $u['total_registros'] ?></span>
                                </td>
                                <td>
                                    <?php if ($u['activo']): ?>
                                        <span class="badge bg-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="?accion=editar&id=<?= $u['id'] ?>" 
                                           class="btn btn-outline-primary" title="Editar">
                                            <i class="bi bi-pencil-fill"></i>
                                        </a>
                                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                            <form method="POST" action="" class="d-inline" 
                                                  onsubmit="return confirm('¿Cambiar estado de este usuario?');">
                                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                <input type="hidden" name="accion" value="toggle_activo">
                                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                                <button type="submit" class="btn btn-outline-warning" 
                                                        title="<?= $u['activo'] ? 'Desactivar' : 'Activar' ?>">
                                                    <i class="bi bi-<?= $u['activo'] ? 'person-x' : 'person-check' ?>-fill"></i>
                                                </button>
                                            </form>
                                            <form method="POST" action="" class="d-inline"
                                                  onsubmit="return confirm('¿ELIMINAR este usuario? Esta acción no se puede deshacer.');">
                                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                                <button type="submit" class="btn btn-outline-danger" title="Eliminar">
                                                    <i class="bi bi-trash-fill"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="mt-3">
                <small class="text-muted">
                    <i class="bi bi-info-circle"></i> Total: <?= count($usuarios) ?> usuarios | 
                    <span class="badge bg-danger">Admin</span> 
                    <span class="badge bg-info">Docente</span> 
                    <span class="badge bg-success">Estudiante</span>
                </small>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Formulario de Edición -->
<?php if ($accion === 'editar' && $usuarioEditar): ?>
<div class="card shadow-sm">
    <div class="card-header bg-warning text-dark">
        <h5 class="mb-0">
            <i class="bi bi-pencil-fill"></i> Editar Usuario #<?= $usuarioEditar['id'] ?>
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <input type="hidden" name="accion" value="editar">
            <input type="hidden" name="id" value="<?= $usuarioEditar['id'] ?>">
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="nombre" class="form-label">Nombre *</label>
                    <input type="text" class="form-control" id="nombre" name="nombre" 
                           value="<?= htmlspecialchars($usuarioEditar['nombre']) ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="apellidos" class="form-label">Apellidos *</label>
                    <input type="text" class="form-control" id="apellidos" name="apellidos" 
                           value="<?= htmlspecialchars($usuarioEditar['apellidos']) ?>" required>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="email" class="form-label">Email *</label>
                <input type="email" class="form-control" id="email" name="email" 
                       value="<?= htmlspecialchars($usuarioEditar['email']) ?>" required>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="rol" class="form-label">Rol *</label>
                    <select class="form-select" id="rol" name="rol" required onchange="toggleCamposRolEdit()">
                        <option value="estudiante" <?= $usuarioEditar['rol'] === 'estudiante' ? 'selected' : '' ?>>Estudiante</option>
                        <option value="docente" <?= $usuarioEditar['rol'] === 'docente' ? 'selected' : '' ?>>Docente</option>
                        <option value="admin" <?= $usuarioEditar['rol'] === 'admin' ? 'selected' : '' ?>>Administrador</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3" id="campoGrupoEdit" style="<?= $usuarioEditar['rol'] === 'estudiante' ? '' : 'display:none;' ?>">
                    <label for="grupo" class="form-label">Grupo</label>
                    <input type="text" class="form-control" id="grupo" name="grupo" 
                           value="<?= htmlspecialchars($usuarioEditar['grupo'] ?? '') ?>">
                </div>
                <div class="col-md-4 mb-3" id="campoMateriaEdit" style="<?= $usuarioEditar['rol'] === 'docente' ? '' : 'display:none;' ?>">
                    <label for="materia" class="form-label">Materia</label>
                    <input type="text" class="form-control" id="materia" name="materia" 
                           value="<?= htmlspecialchars($usuarioEditar['materia'] ?? '') ?>">
                </div>
            </div>
            
            <div class="mb-3">
                <label for="password" class="form-label">
                    Nueva Contraseña <small class="text-muted">(dejar vacío para no cambiar)</small>
                </label>
                <input type="password" class="form-control" id="password" name="password" 
                       placeholder="Mínimo 8 caracteres, 1 mayúscula, 1 número">
                <div class="form-text">Si no desea cambiar la contraseña, deje este campo vacío.</div>
            </div>
            
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-warning">
                    <i class="bi bi-check-circle-fill"></i> Guardar Cambios
                </button>
                <a href="<?= BASE_URL ?>modules/admin/usuarios.php" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle"></i> Cancelar
                </a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Modal Crear Usuario -->
<div class="modal fade" id="modalCrear" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-person-plus-fill"></i> Crear Nuevo Usuario
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                    <input type="hidden" name="accion" value="crear">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="crear_nombre" class="form-label">Nombre *</label>
                            <input type="text" class="form-control" id="crear_nombre" name="nombre" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="crear_apellidos" class="form-label">Apellidos *</label>
                            <input type="text" class="form-control" id="crear_apellidos" name="apellidos" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="crear_email" class="form-label">Email *</label>
                        <input type="email" class="form-control" id="crear_email" name="email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="crear_password" class="form-label">Contraseña *</label>
                        <input type="password" class="form-control" id="crear_password" name="password" required>
                        <div class="form-text">Mínimo 8 caracteres, 1 mayúscula, 1 número</div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="crear_rol" class="form-label">Rol *</label>
                            <select class="form-select" id="crear_rol" name="rol" required onchange="toggleCamposRolCrear()">
                                <option value="estudiante">Estudiante</option>
                                <option value="docente">Docente</option>
                                <option value="admin">Administrador</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3" id="crear_campoGrupo">
                            <label for="crear_grupo" class="form-label">Grupo</label>
                            <input type="text" class="form-control" id="crear_grupo" name="grupo" 
                                   placeholder="Ej: 1-A">
                        </div>
                        <div class="col-md-4 mb-3" id="crear_campoMateria" style="display:none;">
                            <label for="crear_materia" class="form-label">Materia</label>
                            <input type="text" class="form-control" id="crear_materia" name="materia" 
                                   placeholder="Ej: TICS">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle-fill"></i> Crear Usuario
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleCamposRolCrear() {
    const rol = document.getElementById('crear_rol').value;
    document.getElementById('crear_campoGrupo').style.display = rol === 'estudiante' ? 'block' : 'none';
    document.getElementById('crear_campoMateria').style.display = rol === 'docente' ? 'block' : 'none';
}

function toggleCamposRolEdit() {
    const rol = document.getElementById('rol').value;
    document.getElementById('campoGrupoEdit').style.display = rol === 'estudiante' ? 'block' : 'none';
    document.getElementById('campoMateriaEdit').style.display = rol === 'docente' ? 'block' : 'none';
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>