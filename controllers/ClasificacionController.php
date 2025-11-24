<?php
// controllers/ClasificacionController.php

// Verificar autenticación (ya está hecha en index.php, pero reforzamos)
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

// Verificar dependencias
if (!file_exists('conexion.php')) {
    mostrarError("Error: No se puede cargar la conexión a la base de datos");
    return;
}

include 'conexion.php';

// Función para obtener todas las clasificaciones + conteo de documentos (optimizado)
function obtenerClasificacionesConConteo($conn) {
    $stmt = $conn->prepare("
        SELECT 
            c.ID_Clasificacion,
            c.Nombre_Clasificacion,
            c.Descripcion,
            COUNT(d.ID_Documento) AS total_documentos
        FROM clasificacion c
        LEFT JOIN documento d ON c.ID_Clasificacion = d.ID_Clasificacion
        GROUP BY c.ID_Clasificacion, c.Nombre_Clasificacion, c.Descripcion
        ORDER BY c.Nombre_Clasificacion
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Variables para la vista
$es_admin = esAdministrador();
$mensaje = null;
$error = null;

try {
    $clasificaciones = obtenerClasificacionesConConteo($conn);
    $total_clasificaciones = count($clasificaciones);
    $total_documentos = array_sum(array_column($clasificaciones, 'total_documentos'));
    $clasificaciones_vacias = count(array_filter($clasificaciones, fn($c) => $c['total_documentos'] == 0));

    // Procesar formulario de guardado (solo admin)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_clasificacion']) && $es_admin) {
        // Validar CSRF (opcional pero recomendado)
        // if (!verificarTokenCSRF($_POST['csrf_token'] ?? '')) {
        //     $error = "Token CSRF inválido.";
        // } else {

        $id = validarId($_POST['id_clasificacion'] ?? null);
        $nombre = sanitizarEntrada($_POST['nombre_clasificacion'] ?? '');
        $descripcion = sanitizarEntrada($_POST['descripcion'] ?? '');

        // Validaciones
        if (empty($nombre)) {
            $error = "El nombre de la clasificación es obligatorio.";
        } elseif (strlen($nombre) > 100) {
            $error = "El nombre no debe exceder los 100 caracteres.";
        } else {
            // Verificar duplicado (excluyendo actual si es edición)
            $sql_dup = "SELECT COUNT(*) FROM clasificacion WHERE Nombre_Clasificacion = ?";
            $params = [$nombre];
            if ($id) {
                $sql_dup .= " AND ID_Clasificacion != ?";
                $params[] = $id;
            }
            $stmt_dup = $conn->prepare($sql_dup);
            $stmt_dup->execute($params);
            if ($stmt_dup->fetchColumn() > 0) {
                $error = "Ya existe una clasificación con ese nombre.";
            } else {
                if ($id) {
                    // Actualizar
                    $stmt = $conn->prepare("UPDATE clasificacion SET Nombre_Clasificacion = ?, Descripcion = ? WHERE ID_Clasificacion = ?");
                    if ($stmt->execute([$nombre, $descripcion, $id])) {
                        $mensaje = "Clasificación actualizada correctamente.";
                        registrarActividad("ACTUALIZAR_CLASIFICACION", "ID: $id, Nombre: $nombre");
                    } else {
                        $error = "Error al actualizar la clasificación.";
                    }
                } else {
                    // Crear
                    $stmt = $conn->prepare("INSERT INTO clasificacion (Nombre_Clasificacion, Descripcion) VALUES (?, ?)");
                    if ($stmt->execute([$nombre, $descripcion])) {
                        $mensaje = "Clasificación creada correctamente.";
                        registrarActividad("CREAR_CLASIFICACION", "Nombre: $nombre");
                    } else {
                        $error = "Error al crear la clasificación.";
                    }
                }
                // Recargar lista tras éxito
                if (!$error) {
                    $clasificaciones = obtenerClasificacionesConConteo($conn);
                    $total_clasificaciones = count($clasificaciones);
                    $total_documentos = array_sum(array_column($clasificaciones, 'total_documentos'));
                    $clasificaciones_vacias = count(array_filter($clasificaciones, fn($c) => $c['total_documentos'] == 0));
                }
            }
        }
        // }
    }

    // Procesar eliminación (solo admin)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_clasificacion']) && $es_admin) {
        $id = validarId($_POST['id_clasificacion'] ?? null);
        
        if (!$id) {
            $error = "ID de clasificación inválido.";
        } else {
            // Verificar que exista y no tenga documentos
            $stmt_check = $conn->prepare("SELECT c.Nombre_Clasificacion, COUNT(d.ID_Documento) as docs FROM clasificacion c LEFT JOIN documento d ON c.ID_Clasificacion = d.ID_Clasificacion WHERE c.ID_Clasificacion = ? GROUP BY c.ID_Clasificacion, c.Nombre_Clasificacion");
            $stmt_check->execute([$id]);
            $data = $stmt_check->fetch(PDO::FETCH_ASSOC);

            if (!$data) {
                $error = "Clasificación no encontrada.";
            } elseif ($data['docs'] > 0) {
                $error = "No se puede eliminar: la clasificación '{$data['Nombre_Clasificacion']}' tiene {$data['docs']} documentos asociados.";
            } else {
                $stmt = $conn->prepare("DELETE FROM clasificacion WHERE ID_Clasificacion = ?");
                if ($stmt->execute([$id])) {
                    $mensaje = "Clasificación '{$data['Nombre_Clasificacion']}' eliminada correctamente.";
                    registrarActividad("ELIMINAR_CLASIFICACION", "ID: $id, Nombre: {$data['Nombre_Clasificacion']}");
                    // Recargar lista
                    $clasificaciones = obtenerClasificacionesConConteo($conn);
                    $total_clasificaciones = count($clasificaciones);
                    $total_documentos = array_sum(array_column($clasificaciones, 'total_documentos'));
                    $clasificaciones_vacias = count(array_filter($clasificaciones, fn($c) => $c['total_documentos'] == 0));
                } else {
                    $error = "Error al eliminar la clasificación.";
                }
            }
        }
    }

} catch (Exception $e) {
    $error = "Error interno: " . $e->getMessage();
    registrarActividad("ERROR_CLASIFICACIONES", $e->getMessage());
}

// Preparar contenido para la vista
$title = "Clasificaciones - Sistema Documental Forense";

// Buffer de salida para el contenido
ob_start();
?>

<!-- Contenido específico de clasificaciones (como en tu vista antigua, pero simplificado) -->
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
            <li class="breadcrumb-item active" aria-current="page">Clasificaciones</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="bi bi-folder me-2"></i>Gestión de Clasificaciones</h2>
            <p class="text-muted">Categorías para organizar documentos forenses</p>
        </div>
        <?php if ($es_admin): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#clasificacionModal">
            <i class="bi bi-plus-circle me-2"></i>Nueva Clasificación
        </button>
        <?php endif; ?>
    </div>

    <!-- Estadísticas -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card bg-primary text-white text-center p-3">
                <div class="card-body">
                    <i class="bi bi-folder display-6 mb-2"></i>
                    <h5>Total Clasificaciones</h5>
                    <h3><?= $total_clasificaciones ?></h3>
                    <small>Categorías disponibles</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white text-center p-3">
                <div class="card-body">
                    <i class="bi bi-files display-6 mb-2"></i>
                    <h5>Documentos Clasificados</h5>
                    <h3><?= $total_documentos ?></h3>
                    <small>Documentos organizados</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-info text-white text-center p-3">
                <div class="card-body">
                    <i class="bi bi-folder-plus display-6 mb-2"></i>
                    <h5>Clasificaciones Vacías</h5>
                    <h3><?= $clasificaciones_vacias ?></h3>
                    <small>Sin documentos asociados</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0"><i class="bi bi-list me-2"></i>Listado de Clasificaciones</h5>
            <span class="badge bg-secondary"><?= $total_clasificaciones ?> clasificaciones</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Documentos</th>
                            <?php if ($es_admin): ?><th>Acciones</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clasificaciones as $c): ?>
                        <tr>
                            <td><?= $c['ID_Clasificacion'] ?></td>
                            <td><i class="bi bi-folder-fill text-warning me-2"></i> <?= htmlspecialchars($c['Nombre_Clasificacion']) ?></td>
                            <td><?= htmlspecialchars($c['Descripcion'] ?? 'Sin descripción') ?></td>
                            <td>
                                <span class="badge bg-light text-dark">
                                    <?= $c['total_documentos'] ?> documentos
                                </span>
                            </td>
                            <?php if ($es_admin): ?>
                            <td>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-outline-warning"
                                        onclick="editarClasificacion(<?= $c['ID_Clasificacion'] ?>, '<?= addslashes($c['Nombre_Clasificacion']) ?>', '<?= addslashes($c['Descripcion'] ?? '') ?>')">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <?php if ($c['total_documentos'] == 0): ?>
                                    <button class="btn btn-sm btn-outline-danger"
                                        onclick="eliminarClasificacion(<?= $c['ID_Clasificacion'] ?>)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    <?php else: ?>
                                    <button class="btn btn-sm btn-outline-secondary" disabled title="Tiene documentos asociados">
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
<div class="modal fade" id="clasificacionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-folder-plus me-2"></i>Nueva Clasificación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <!-- <input type="hidden" name="csrf_token" value="<?= generarTokenCSRF() ?>"> -->
                <input type="hidden" name="id_clasificacion" id="id_clasificacion">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nombre *</label>
                        <input type="text" name="nombre_clasificacion" id="nombre_clasificacion" class="form-control" required maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea name="descripcion" id="descripcion" class="form-control" rows="3" maxlength="255"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" name="guardar_clasificacion" class="btn btn-primary">
                        <i class="bi bi-save me-2"></i>Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editarClasificacion(id, nombre, descripcion) {
    document.getElementById('id_clasificacion').value = id;
    document.getElementById('nombre_clasificacion').value = nombre;
    document.getElementById('descripcion').value = descripcion;
    document.querySelector('.modal-title').innerHTML = '<i class="bi bi-pencil me-2"></i>Editar Clasificación';
    document.querySelector('button[name="guardar_clasificacion"]').textContent = 'Actualizar';
    new bootstrap.Modal(document.getElementById('clasificacionModal')).show();
}

function eliminarClasificacion(id) {
    if (confirm('¿Está seguro de eliminar esta clasificación? Esta acción no se puede deshacer.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `<input type="hidden" name="id_clasificacion" value="${id}"><input type="hidden" name="eliminar_clasificacion" value="1">`;
        document.body.appendChild(form);
        form.submit();
    }
}

// Reset modal
document.getElementById('clasificacionModal').addEventListener('hidden.bs.modal', () => {
    document.getElementById('id_clasificacion').value = '';
    document.getElementById('nombre_clasificacion').value = '';
    document.getElementById('descripcion').value = '';
    document.querySelector('.modal-title').innerHTML = '<i class="bi bi-folder-plus me-2"></i>Nueva Clasificación';
    document.querySelector('button[name="guardar_clasificacion"]').textContent = 'Guardar';
});
</script>
<?php endif; ?>

<?php
$content = ob_get_clean();

// Incluir layout (¡igual que tus otros controladores!)
include 'view/layout.php';
?>