<?php
require_once __DIR__ . '/../../includes/auth.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = sanitizarInput($_POST['nombre'] ?? '');
    $apellidos = sanitizarInput($_POST['apellidos'] ?? '');
    $email = sanitizarInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $rol = sanitizarInput($_POST['rol'] ?? 'estudiante');
    $grupo = !empty($_POST['grupo']) ? sanitizarInput($_POST['grupo']) : null;
    $materia = !empty($_POST['materia']) ? sanitizarInput($_POST['materia']) : null;
    
    // Validaciones
    if (empty($nombre) || empty($apellidos) || empty($email) || empty($password)) {
        $error = 'Por favor, complete todos los campos obligatorios.';
    } elseif (!validarEmail($email)) {
        $error = 'El correo electrónico no es válido.';
    } elseif (!validarPassword($password)) {
        $error = 'La contraseña debe tener al menos 8 caracteres, una mayúscula y un número.';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Las contraseñas no coinciden.';
    } elseif ($rol === 'estudiante' && empty($grupo)) {
        $error = 'Los estudiantes deben indicar su grupo.';
    } elseif ($rol === 'docente' && empty($materia)) {
        $error = 'Los docentes deben indicar la materia que imparten.';
    } else {
        $resultado = registrarUsuario($nombre, $apellidos, $email, $password, $rol, $grupo, $materia);
        
        if ($resultado['success']) {
            $_SESSION['flash_success'] = 'Registro exitoso. Ahora puede iniciar sesión.';
            header("Location: login.php");
            exit();
        } else {
            $error = $resultado['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - EcoGTO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 0;
        }
        .register-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
            max-width: 550px;
            width: 100%;
        }
        .logo-container {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo-container img {
            max-width: 120px;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-register {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px;
            font-weight: 600;
        }
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .password-requirements {
            font-size: 0.85rem;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="register-card">
            <div class="logo-container">
                <img src="../../assets/images/ecogto-logo.png" alt="EcoGTO Logo">
                <h3 class="mt-3">Crear Cuenta</h3>
                <p class="text-muted">EcoGTO - Gestión Inteligente de Residuos</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="nombre" class="form-label">Nombre *</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" 
                               value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="apellidos" class="form-label">Apellidos *</label>
                        <input type="text" class="form-control" id="apellidos" name="apellidos" 
                               value="<?= htmlspecialchars($_POST['apellidos'] ?? '') ?>" required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="email" class="form-label">
                        <i class="bi bi-envelope-fill"></i> Correo Electrónico *
                    </label>
                    <input type="email" class="form-control" id="email" name="email" 
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
                
                <div class="mb-3">
                    <label for="rol" class="form-label">
                        <i class="bi bi-person-badge-fill"></i> Tipo de Usuario *
                    </label>
                    <select class="form-select" id="rol" name="rol" required onchange="toggleCamposRol()">
                        <option value="estudiante" <?= ($_POST['rol'] ?? '') === 'estudiante' ? 'selected' : '' ?>>Estudiante</option>
                        <option value="docente" <?= ($_POST['rol'] ?? '') === 'docente' ? 'selected' : '' ?>>Docente</option>
                        <option value="admin" <?= ($_POST['rol'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrador</option>
                    </select>
                </div>
                
                <div class="mb-3" id="campoGrupo">
                    <label for="grupo" class="form-label">Grupo (ej: 1-A, 2-B)</label>
                    <input type="text" class="form-control" id="grupo" name="grupo" 
                           value="<?= htmlspecialchars($_POST['grupo'] ?? '') ?>" 
                           placeholder="Solo para estudiantes">
                </div>
                
                <div class="mb-3" id="campoMateria" style="display: none;">
                    <label for="materia" class="form-label">Materia que imparte</label>
                    <input type="text" class="form-control" id="materia" name="materia" 
                           value="<?= htmlspecialchars($_POST['materia'] ?? '') ?>" 
                           placeholder="Solo para docentes">
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="password" class="form-label">
                            <i class="bi bi-lock-fill"></i> Contraseña *
                        </label>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <div class="password-requirements mt-1">
                            <i class="bi bi-info-circle"></i> Mínimo 8 caracteres, 1 mayúscula, 1 número
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="password_confirm" class="form-label">
                            <i class="bi bi-lock-fill"></i> Confirmar Contraseña *
                        </label>
                        <input type="password" class="form-control" id="password_confirm" name="password_confirm" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary btn-register w-100">
                    <i class="bi bi-person-plus-fill"></i> Crear Cuenta
                </button>
            </form>
            
            <div class="text-center mt-4">
                <p class="mb-0">¿Ya tiene cuenta? 
                    <a href="login.php" class="text-decoration-none">Inicie sesión aquí</a>
                </p>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleCamposRol() {
            const rol = document.getElementById('rol').value;
            const campoGrupo = document.getElementById('campoGrupo');
            const campoMateria = document.getElementById('campoMateria');
            
            if (rol === 'estudiante') {
                campoGrupo.style.display = 'block';
                campoMateria.style.display = 'none';
            } else if (rol === 'docente') {
                campoGrupo.style.display = 'none';
                campoMateria.style.display = 'block';
            } else {
                campoGrupo.style.display = 'none';
                campoMateria.style.display = 'none';
            }
        }
        
        // Ejecutar al cargar la página
        toggleCamposRol();
    </script>
</body>
</html>