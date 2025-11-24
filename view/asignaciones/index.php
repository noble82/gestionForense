<!-- views/asignaciones/index.php -->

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
            <li class="breadcrumb-item active" aria-current="page">Asignaciones</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="bi bi-journal-text me-2"></i>Gestión de Asignaciones</h2>
            <p class="text-muted">Documentos asignados a analistas para procesamiento</p>
        </div>
        <?php if ($es_admin): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#asignacionModal">
            <i class="bi bi-plus-circle me-2"></i>Nueva Asignación
        </button>
        <?php endif; ?>
    </div>

    <!-- Estadísticas -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card bg-primary text-white text-center p-3">
                <div class="card-body">
                    <i class="bi bi-journal-text display-6 mb-2"></i>
                    <h5>Total Asignaciones</h5>
                    <h3><?= is_array($asignaciones) ? count($asignaciones) : 0 ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white text-center p-3">
                <div class="card-body">
                    <i class="bi bi-files display-6 mb-2"></i>
                    <h5>Documentos Asignados</h5>
                    <h3><?= is_array($asignaciones) ? count($asignaciones) : 0 ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-info text-white text-center p-3">
                <div class="card-body">
                    <i class="bi bi-people display-6 mb-2"></i>
                    <h5>Analistas Asignados</h5>
                    <h3><?= is_array($asignaciones) ? count(array_unique(array_column($asignaciones, 'ID_Analista'))) : 0 ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0"><i class="bi bi-list me-2"></i>Listado de Asignaciones</h5>
            <span class="badge bg-secondary"><?= is_array($asignaciones) ? count($asignaciones) : 0 ?> asignaciones</span>
        </div>
        <div class="card-body">
            <?php if (is_array($asignaciones) && !empty($asignaciones)): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Documento</th>
                            <th>Clasificación</th>
                            <th>Analista</th>
                            <th>Rol</th>
                            <th>Fecha Recepción</th>
                            <th>Fecha Asignación</th>
                            <?php if ($es_admin): ?><th>Acciones</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($asignaciones as $asig): ?>
                        <tr>
                            <td><?= $asig['ID_Asignacion'] ?></td>
                            <td><i class="bi bi-file-earmark me-2"></i> <?= htmlspecialchars($asig['Nombre_Documento']) ?></td>
                            <td>
                                <span class="badge bg-warning text-dark">
                                    <?= htmlspecialchars($asig['Nombre_Clasificacion'] ?? 'Sin clasif.') ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($asig['Analista']) ?></td>
                            <td>
                                <span class="badge <?= $asig['Rol_Analista'] === 'Administrador' ? 'bg-danger' : 'bg-info' ?> text-uppercase">
                                    <?= htmlspecialchars($asig['Rol_Analista']) ?>
                                </span>
                            </td>
                            <td><?= formatearFecha($asig['Fecha_Recepcion']) ?></td>
                            <td><?= formatearFechaHora($asig['Fecha_Asignacion']) ?></td>
                            <?php if ($es_admin): ?>
                            <td>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-outline-warning"
                                        onclick="editarAsignacion(
                                            <?= $asig['ID_Asignacion'] ?>,
                                            <?= $asig['ID_Documento'] ?>,
                                            <?= $asig['ID_Analista'] ?>
                                        )">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger"
                                        onclick="eliminarAsignacion(<?= $asig['ID_Asignacion'] ?>)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-4 text-muted">
                <i class="bi bi-journal-x display-4 d-block mb-2"></i>
                <p>No hay asignaciones registradas.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal (solo admin) -->
<?php if ($es_admin): ?>
<div class="modal fade" id="asignacionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Nueva Asignación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="id_asignacion" id="id_asignacion">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Documento *</label>
                        <select name="id_documento" id="id_documento" class="form-select" required>
                            <option value="">Seleccione un documento</option>
                            <?php foreach ($documentos_disponibles as $doc): ?>
                            <option value="<?= $doc['ID_Documento'] ?>">
                                <?= htmlspecialchars($doc['Nombre_Documento']) ?> (<?= formatearFecha($doc['Fecha_Recepcion']) ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Analista *</label>
                        <select name="id_analista" id="id_analista" class="form-select" required>
                            <option value="">Seleccione un analista</option>
                            <?php foreach ($analistas_disponibles as $analista): ?>
                            <option value="<?= $analista['ID_Analista'] ?>">
                                <?= htmlspecialchars($analista['Nombre'] . ' ' . $analista['Apellido']) ?>
                                <?= $analista['grupo'] ? " — " . htmlspecialchars($analista['grupo']) : '' ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" name="guardar_asignacion" class="btn btn-primary">
                        <i class="bi bi-save me-2"></i>Asignar Documento
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editarAsignacion(id, idDoc, idAnalista) {
    document.getElementById('id_asignacion').value = id;
    document.getElementById('id_documento').value = idDoc;
    document.getElementById('id_analista').value = idAnalista;
    document.querySelector('.modal-title').innerHTML = '<i class="bi bi-pencil me-2"></i>Editar Asignación';
    document.querySelector('button[name="guardar_asignacion"]').textContent = 'Actualizar Asignación';
    new bootstrap.Modal(document.getElementById('asignacionModal')).show();
}

function eliminarAsignacion(id) {
    if (confirm('¿Está seguro de eliminar esta asignación?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `<input type="hidden" name="id_asignacion" value="${id}"><input type="hidden" name="eliminar_asignacion" value="1">`;
        document.body.appendChild(form);
        form.submit();
    }
}

document.getElementById('asignacionModal').addEventListener('hidden.bs.modal', () => {
    document.getElementById('id_asignacion').value = '';
    document.getElementById('id_documento').value = '';
    document.getElementById('id_analista').value = '';
    document.querySelector('.modal-title').innerHTML = '<i class="bi bi-plus-circle me-2"></i>Nueva Asignación';
    document.querySelector('button[name="guardar_asignacion"]').textContent = 'Asignar Documento';
});
</script>
<?php endif; ?>