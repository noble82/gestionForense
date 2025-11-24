<?php
// controllers/AnalistasController.php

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
$analistas = []; // ✅ Inicialización segura

try {
    // Obtener todos los analistas
    $stmt = $conn->prepare("
        SELECT 
            ID_Analista, 
            Nombre, 
            Apellido, 
            Correo, 
            Especialidad, 
            oni, 
            grupo, 
            rol
        FROM analista 
        ORDER BY Apellido, Nombre
    ");
    $stmt->execute();
    $analistas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Procesar creación/edición (solo admin)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_analista']) && $es_admin) {
        $id = validarId($_POST['id_analista'] ?? null);
        $nombre = sanitizarEntrada($_POST['nombre'] ?? '');
        $apellido = sanitizarEntrada($_POST['apellido'] ?? '');
        $correo = sanitizarEntrada($_POST['correo'] ?? '');
        $especialidad = sanitizarEntrada($_POST['especialidad'] ?? '');
        $oni = sanitizarEntrada($_POST['oni'] ?? '');
        $grupo = sanitizarEntrada($_POST['grupo'] ?? '');
        $rol = in_array($_POST['rol'] ?? 'Analista', ['Analista', 'Administrador']) 
               ? $_POST['rol'] 
               : 'Analista';

        // Validaciones
        if (empty($nombre) || empty($apellido) || empty($correo) || empty($especialidad) || empty($oni)) {
            $error = "Nombre, apellido, correo, especialidad y ONI son obligatorios.";
        } else {
            // Verificar correo único (excluyendo el actual en edición)
            $sql_dup = "SELECT COUNT(*) FROM analista WHERE Correo = ?";
            $params = [$correo];
            if ($id) {
                $sql_dup .= " AND ID_Analista != ?";
                $params[] = $id;
            }
            $stmt_dup = $conn->prepare($sql_dup);
            $stmt_dup->execute($params);
            if ($stmt_dup->fetchColumn() > 0) {
                $error = "Ya existe un analista con ese correo.";
            } else {
                if ($id) {
                    // No permitir cambiar su propio rol o eliminarse
                    if ($id == getIdUsuarioActual()) {
                        $error = "No puedes modificar tu propio rol desde aquí.";
                    } else {
                        $stmt_upd = $conn->prepare("
                            UPDATE analista 
                            SET Nombre = ?, Apellido = ?, Correo = ?, Especialidad = ?, oni = ?, grupo = ?, rol = ?
                            WHERE ID_Analista = ?
                        ");
                        if ($stmt_upd->execute([$nombre, $apellido, $correo, $especialidad, $oni, $grupo, $rol, $id])) {
                            $mensaje = "Analista actualizado correctamente.";
                            registrarActividad("ACTUALIZAR_ANALISTA", "ID: $id, Nombre: $nombre $apellido");
                        } else {
                            $error = "Error al actualizar el analista.";
                        }
                    }
                } else {
                    // Crear nuevo analista
                    $stmt_ins = $conn->prepare("
                        INSERT INTO analista (Nombre, Apellido, Correo, Especialidad, oni, grupo, rol)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    if ($stmt_ins->execute([$nombre, $apellido, $correo, $especialidad, $oni, $grupo, $rol])) {
                        $mensaje = "Analista creado correctamente.";
                        registrarActividad("CREAR_ANALISTA", "Nombre: $nombre $apellido, ONI: $oni");
                    } else {
                        $error = "Error al crear el analista.";
                    }
                }
                // Recargar lista
                $stmt->execute();
                $analistas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        }
    }

    // Procesar eliminación (solo admin)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_analista']) && $es_admin) {
        $id = validarId($_POST['id_analista'] ?? null);
        
        if ($id) {
            // No permitir auto-eliminación
            if ($id == getIdUsuarioActual()) {
                $error = "No puedes eliminarte a ti mismo.";
            } else {
                $stmt_del = $conn->prepare("DELETE FROM analista WHERE ID_Analista = ?");
                if ($stmt_del->execute([$id])) {
                    $mensaje = "Analista eliminado correctamente.";
                    registrarActividad("ELIMINAR_ANALISTA", "ID: $id");
                    // Recargar
                    $stmt->execute();
                    $analistas = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    $error = "Error al eliminar el analista.";
                }
            }
        } else {
            $error = "ID de analista inválido.";
        }
    }

} catch (Exception $e) {
    $error = "Error interno: " . $e->getMessage();
    registrarActividad("ERROR_ANALISTAS", $e->getMessage());
}

$title = "Analistas - Sistema Documental Forense";

ob_start();
?>

<!-- Contenido: views/analistas/index.php -->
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
            <li class="breadcrumb-item active" aria-current="page">Analistas</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="bi bi-people me-2"></i>Gestión de Analistas</h2>
            <p class="text-muted">Lista y administración de analistas del sistema</p>
        </div>
        <?php if ($es_admin): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#analistaModal">
            <i class="bi bi-plus-circle me-2"></i>Nuevo Analista
        </button>
        <?php endif; ?>
    </div>

    <!-- Estadísticas -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card bg-primary text-white text-center p-3">
                <div class="card-body">
                    <i class="bi bi-people display-6 mb-2"></i>
                    <h5>Total Analistas</h5>
                    <h3><?= is_array($analistas) ? count($analistas) : 0 ?></h3>
                    <small>Activos en el sistema</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white text-center p-3">
                <div class="card-body">
                    <i class="bi bi-shield-lock display-6 mb-2"></i>
                    <h5>Administradores</h5>
                    <h3><?= is_array($analistas) ? count(array_filter($analistas, fn($a) => $a['rol'] === 'Administrador')) : 0 ?></h3>
                    <small>Con acceso total</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-info text-white text-center p-3">
                <div class="card-body">
                    <i class="bi bi-person-badge display-6 mb-2"></i>
                    <h5>Especialistas</h5>
                    <h3><?= is_array($analistas) ? count(array_unique(array_column($analistas, 'Especialidad'))) : 0 ?></h3>
                    <small>Áreas de especialización</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0"><i class="bi bi-list me-2"></i>Listado de Analistas</h5>
            <span class="badge bg-secondary"><?= is_array($analistas) ? count($analistas) : 0 ?> analistas</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre Completo</th>
                            <th>Correo</th>
                            <th>Especialidad</th>
                            <th>ONI</th>
                            <th>Grupo</th>
                            <th>Rol</th>
                            <?php if ($es_admin): ?><th>Acciones</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($analistas as $a): ?>
                        <tr>
                            <td><?= $a['ID_Analista'] ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <?php
                                    $iniciales = substr($a['Nombre'], 0, 1) . substr($a['Apellido'], 0, 1);
                                    ?>
                                    <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center me-2" style="width: 30px; height: 30px; font-size: 12px;">
                                        <?= htmlspecialchars($iniciales) ?>
                                    </div>
                                    <?= htmlspecialchars($a['Nombre'] . ' ' . $a['Apellido']) ?>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($a['Correo']) ?></td>
                            <td><?= htmlspecialchars($a['Especialidad']) ?></td>
                            <td><?= htmlspecialchars($a['oni']) ?></td>
                            <td><?= htmlspecialchars($a['grupo'] ?: 'Sin grupo') ?></td>
                            <td>
                                <span class="badge <?= $a['rol'] === 'Administrador' ? 'bg-danger' : 'bg-info' ?> text-uppercase">
                                    <?= htmlspecialchars($a['rol']) ?>
                                </span>
                            </td>
                            <?php if ($es_admin): ?>
                            <td>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-outline-warning"
                                        onclick="editarAnalista(
                                            <?= $a['ID_Analista'] ?>,
                                            '<?= addslashes($a['Nombre']) ?>',
                                            '<?= addslashes($a['Apellido']) ?>',
                                            '<?= addslashes($a['Correo']) ?>',
                                            '<?= addslashes($a['Especialidad']) ?>',
                                            '<?= addslashes($a['oni']) ?>',
                                            '<?= addslashes($a['grupo'] ?? '') ?>',
                                            '<?= addslashes($a['rol']) ?>'
                                        )">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <?php if ($a['ID_Analista'] != getIdUsuarioActual()): ?>
                                    <button class="btn btn-sm btn-outline-danger"
                                        onclick="eliminarAnalista(<?= $a['ID_Analista'] ?>)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal (solo admin) -->
<?php if ($es_admin): ?>
<div class="modal fade" id="analistaModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Nuevo Analista</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="id_analista" id="id_analista">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nombre *</label>
                            <input type="text" name="nombre" id="nombre" class="form-control" required maxlength="50">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Apellido *</label>
                            <input type="text" name="apellido" id="apellido" class="form-control" required maxlength="50">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Correo Electrónico *</label>
                        <input type="email" name="correo" id="correo" class="form-control" required maxlength="100">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Especialidad *</label>
                            <input type="text" name="especialidad" id="especialidad" class="form-control" required maxlength="100">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Número ONI *</label>
                            <input type="text" name="oni" id="oni" class="form-control" required maxlength="20">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Grupo</label>
                            <input type="text" name="grupo" id="grupo" class="form-control" maxlength="50">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Rol *</label>
                            <select name="rol" id="rol" class="form-control" required>
                                <option value="Analista">Analista</option>
                                <option value="Administrador">Administrador</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" name="guardar_analista" class="btn btn-primary">
                        <i class="bi bi-save me-2"></i>Guardar Analista
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editarAnalista(id, nombre, apellido, correo, especialidad, oni, grupo, rol) {
    document.getElementById('id_analista').value = id;
    document.getElementById('nombre').value = nombre;
    document.getElementById('apellido').value = apellido;
    document.getElementById('correo').value = correo;
    document.getElementById('especialidad').value = especialidad;
    document.getElementById('oni').value = oni;
    document.getElementById('grupo').value = grupo;
    document.getElementById('rol').value = rol;
    document.querySelector('.modal-title').innerHTML = '<i class="bi bi-pencil me-2"></i>Editar Analista';
    document.querySelector('button[name="guardar_analista"]').innerHTML = '<i class="bi bi-save me-2"></i>Actualizar Analista';
    new bootstrap.Modal(document.getElementById('analistaModal')).show();
}

function eliminarAnalista(id) {
    if (confirm('¿Está seguro de eliminar este analista? Esta acción no se puede deshacer.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `<input type="hidden" name="id_analista" value="${id}"><input type="hidden" name="eliminar_analista" value="1">`;
        document.body.appendChild(form);
        form.submit();
    }
}

document.getElementById('analistaModal').addEventListener('hidden.bs.modal', () => {
    document.getElementById('id_analista').value = '';
    document.getElementById('nombre').value = '';
    document.getElementById('apellido').value = '';
    document.getElementById('correo').value = '';
    document.getElementById('especialidad').value = '';
    document.getElementById('oni').value = '';
    document.getElementById('grupo').value = '';
    document.getElementById('rol').value = 'Analista';
    document.querySelector('.modal-title').innerHTML = '<i class="bi bi-person-plus me-2"></i>Nuevo Analista';
    document.querySelector('button[name="guardar_analista"]').innerHTML = '<i class="bi bi-save me-2"></i>Guardar Analista';
});
</script>
<?php endif; ?>

<?php
$content = ob_get_clean();
include 'view/layout.php';
?>