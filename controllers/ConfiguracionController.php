<?php
// controllers/ConfiguracionController.php

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

if (!file_exists('conexion.php')) {
    mostrarError("Error: No se puede cargar la conexión a la base de datos");
    return;
}

include 'conexion.php';

$es_admin = esAdministrador();
$mensaje = null;
$error = null;
$usuario = $_SESSION['usuario'];
$actividad_reciente = [];

try {
    // Obtener actividad reciente del usuario (últimos 10 registros)
    // Nota: Esto requiere que uses error_log o una tabla de auditoría.
    // Por ahora, simulamos con un array estático, pero puedes reemplazarlo.
    $actividad_reciente = [
        ['accion' => 'LOGIN', 'detalle' => 'Inicio de sesión', 'fecha' => date('Y-m-d H:i:s')],
        ['accion' => 'ACCESO', 'detalle' => 'Acceso a Dashboard', 'fecha' => date('Y-m-d H:i', strtotime('-10 minutes'))],
        ['accion' => 'ACCESO', 'detalle' => 'Acceso a Clasificaciones', 'fecha' => date('Y-m-d H:i', strtotime('-25 minutes'))],
    ];

    // Procesar actualización de perfil (cualquier usuario)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_perfil'])) {
        $nombre = sanitizarEntrada($_POST['nombre'] ?? '');
        $apellido = sanitizarEntrada($_POST['apellido'] ?? '');
        $correo = sanitizarEntrada($_POST['correo'] ?? '');
        $telefono = sanitizarEntrada($_POST['telefono'] ?? '');
        $especialidad = sanitizarEntrada($_POST['especialidad'] ?? '');

        if (empty($nombre) || empty($apellido) || empty($correo)) {
            $error = "Nombre, apellido y correo son obligatorios.";
        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $error = "Formato de correo inválido.";
        } else {
            // Verificar correo único (excluyendo el actual)
            $stmt_dup = $conn->prepare("SELECT COUNT(*) FROM analista WHERE Correo = ? AND ID_Analista != ?");
            $stmt_dup->execute([$correo, $usuario['ID_Analista']]);
            if ($stmt_dup->fetchColumn() > 0) {
                $error = "Ya existe un usuario con ese correo.";
            } else {
                $stmt_upd = $conn->prepare("
                    UPDATE analista 
                    SET Nombre = ?, Apellido = ?, Correo = ?, Telefono = ?, Especialidad = ?
                    WHERE ID_Analista = ?
                ");
                if ($stmt_upd->execute([$nombre, $apellido, $correo, $telefono, $especialidad, $usuario['ID_Analista']])) {
                    // Actualizar sesión
                    $_SESSION['usuario']['Nombre'] = $nombre;
                    $_SESSION['usuario']['Apellido'] = $apellido;
                    $_SESSION['usuario']['Correo'] = $correo;
                    $_SESSION['usuario']['Telefono'] = $telefono;
                    $_SESSION['usuario']['Especialidad'] = $especialidad;

                    $mensaje = "Perfil actualizado correctamente.";
                    registrarActividad("ACTUALIZAR_PERFIL", "Nombre: $nombre $apellido");
                } else {
                    $error = "Error al actualizar el perfil.";
                }
            }
        }
    }

    // Procesar cambio de contraseña (cualquier usuario)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_contrasena'])) {
        $contrasena_actual = $_POST['contrasena_actual'] ?? '';
        $nueva_contrasena = $_POST['nueva_contrasena'] ?? '';
        $confirmar_contrasena = $_POST['confirmar_contrasena'] ?? '';

        if (empty($contrasena_actual) || empty($nueva_contrasena) || empty($confirmar_contrasena)) {
            $error = "Todos los campos de contraseña son obligatorios.";
        } elseif ($nueva_contrasena !== $confirmar_contrasena) {
            $error = "Las nuevas contraseñas no coinciden.";
        } elseif (strlen($nueva_contrasena) < 6) {
            $error = "La nueva contraseña debe tener al menos 6 caracteres.";
        } else {
            // Verificar contraseña actual
            $stmt_check = $conn->prepare("SELECT Contraseña FROM analista WHERE ID_Analista = ?");
            $stmt_check->execute([$usuario['ID_Analista']]);
            $hash_actual = $stmt_check->fetchColumn();

            if ($hash_actual && password_verify($contrasena_actual, $hash_actual)) {
                $nuevo_hash = password_hash($nueva_contrasena, PASSWORD_DEFAULT);
                $stmt_upd = $conn->prepare("UPDATE analista SET Contraseña = ? WHERE ID_Analista = ?");
                if ($stmt_upd->execute([$nuevo_hash, $usuario['ID_Analista']])) {
                    $mensaje = "Contraseña actualizada correctamente.";
                    registrarActividad("CAMBIAR_CONTRASENA", "");
                } else {
                    $error = "Error al actualizar la contraseña.";
                }
            } else {
                $error = "La contraseña actual es incorrecta.";
            }
        }
    }

} catch (Exception $e) {
    $error = "Error interno: " . $e->getMessage();
    registrarActividad("ERROR_CONFIGURACION", $e->getMessage());
}

$title = "Configuración - Sistema Documental Forense";

ob_start();
?>

<div class="container-fluid">
    <?php if ($mensaje): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>
        <?= htmlspecialchars($mensaje) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php?pagina=dashboard">Inicio</a></li>
            <li class="breadcrumb-item active" aria-current="page">Configuración</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="bi bi-gear me-2"></i>Configuración de Cuenta</h2>
            <p class="text-muted">Gestiona tu perfil y preferencias</p>
        </div>
    </div>

    <div class="row">
        <!-- Perfil -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-person me-2"></i>Mi Perfil</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Nombre *</label>
                            <input type="text" name="nombre" class="form-control" 
                                   value="<?= htmlspecialchars($usuario['Nombre']) ?>" required maxlength="50">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Apellido *</label>
                            <input type="text" name="apellido" class="form-control" 
                                   value="<?= htmlspecialchars($usuario['Apellido']) ?>" required maxlength="50">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Correo Electrónico *</label>
                            <input type="email" name="correo" class="form-control" 
                                   value="<?= htmlspecialchars($usuario['Correo']) ?>" required maxlength="100">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Teléfono</label>
                            <input type="tel" name="telefono" class="form-control" 
                                   value="<?= htmlspecialchars($usuario['Telefono'] ?? '') ?>" maxlength="20">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Especialidad</label>
                            <input type="text" name="especialidad" class="form-control" 
                                   value="<?= htmlspecialchars($usuario['Especialidad'] ?? '') ?>" maxlength="100">
                        </div>
                        <div class="d-grid">
                            <button type="submit" name="guardar_perfil" class="btn btn-primary">
                                <i class="bi bi-save me-2"></i>Actualizar Perfil
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Contraseña -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-shield-lock me-2"></i>Cambio de Contraseña</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Contraseña Actual *</label>
                            <input type="password" name="contrasena_actual" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nueva Contraseña *</label>
                            <input type="password" name="nueva_contrasena" class="form-control" required minlength="6">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirmar Nueva Contraseña *</label>
                            <input type="password" name="confirmar_contrasena" class="form-control" required minlength="6">
                        </div>
                        <div class="d-grid">
                            <button type="submit" name="cambiar_contrasena" class="btn btn-warning text-white">
                                <i class="bi bi-key me-2"></i>Cambiar Contraseña
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Preferencias -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-sliders me-2"></i>Preferencias</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Tema</label>
                            <select class="form-select">
                                <option value="claro">Claro</option>
                                <option value="oscuro" selected>Oscuro</option>
                            </select>
                        </div>
                        <div class="mb-3 form-check">
                            <input class="form-check-input" type="checkbox" id="notificaciones_email" checked>
                            <label class="form-check-label" for="notificaciones_email">
                                Notificaciones por email
                            </label>
                        </div>
                        <div class="mb-3 form-check">
                            <input class="form-check-input" type="checkbox" id="notificaciones_desktop" checked>
                            <label class="form-check-label" for="notificaciones_desktop">
                                Notificaciones de escritorio
                            </label>
                        </div>
                        <div class="d-grid">
                            <button type="button" class="btn btn-secondary" disabled>
                                <i class="bi bi-check me-2"></i>Guardar Preferencias (Próximamente)
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Actividad Reciente -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-clock-history me-2"></i>Actividad Reciente</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($actividad_reciente)): ?>
                    <div class="list-group">
                        <?php foreach ($actividad_reciente as $act): ?>
                        <div class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">
                                    <i class="bi bi-<?= match($act['accion']) {
                                        'LOGIN' => 'box-arrow-in-right',
                                        'LOGOUT' => 'box-arrow-right',
                                        'ACTUALIZAR_PERFIL' => 'person-gear',
                                        'CAMBIAR_CONTRASENA' => 'key',
                                        default => 'activity'
                                    } ?> me-2"></i>
                                    <?= htmlspecialchars($act['accion']) ?>
                                </h6>
                                <small><?= formatearFechaHora($act['fecha']) ?></small>
                            </div>
                            <p class="mb-1"><?= htmlspecialchars($act['detalle']) ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-clock display-4 d-block mb-2"></i>
                        <p>No hay actividad reciente.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'view/layout.php';
?>