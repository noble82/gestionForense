<!-- views/clasificacion/index.php -->
<div class="container-fluid">
    <?php if (isset($_SESSION['mensaje'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>
        <?php echo htmlspecialchars($_SESSION['mensaje']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['mensaje']); endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <?php echo htmlspecialchars($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['error']); endif; ?>

    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php?pagina=dashboard">Inicio</a></li>
            <li class="breadcrumb-item active" aria-current="page">Clasificaciones</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="bi bi-folder me-2"></i>Gestión de Clasificaciones</h2>
            <p class="text-muted">Categorías para organizar documentos</p>
        </div>
        <?php if ($es_administrador): ?>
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
                    <h3><?php echo count($clasificaciones); ?></h3>
                    <small>Categorías disponibles</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white text-center p-3">
                <div class="card-body">
                    <i class="bi bi-files display-6 mb-2"></i>
                    <h5>Documentos Clasificados</h5>
                    <h3><?php echo array_sum($conteo_documentos); ?></h3>
                    <small>Documentos organizados</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-info text-white text-center p-3">
                <div class="card-body">
                    <i class="bi bi-folder-plus display-6 mb-2"></i>
                    <h5>Clasificaciones Vacías</h5>
                    <h3><?php echo count(array_filter($conteo_documentos, fn($c) => $c == 0)); ?></h3>
                    <small>Sin documentos asociados</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0"><i class="bi bi-list me-2"></i>Listado de Clasificaciones</h5>
            <span class="badge bg-secondary"><?php echo count($clasificaciones); ?> clasificaciones</span>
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
                            <?php if ($es_administrador): ?><th>Acciones</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clasificaciones as $clas): ?>
                        <tr>
                            <td><?php echo $clas['ID_Clasificacion']; ?></td>
                            <td><i class="bi bi-folder-fill text-warning me-2"></i> <?php echo htmlspecialchars($clas['Nombre_Clasificacion']); ?></td>
                            <td><?php echo htmlspecialchars($clas['Descripcion'] ?? 'Sin descripción'); ?></td>
                            <td>
                                <span class="badge bg-light text-dark">
                                    <?php echo $conteo_documentos[$clas['ID_Clasificacion']] ?? 0; ?> documentos
                                </span>
                            </td>
                            <?php if ($es_administrador): ?>
                            <td>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-outline-warning"
                                        onclick="editarClasificacion(<?php echo $clas['ID_Clasificacion']; ?>, '<?php echo addslashes($clas['Nombre_Clasificacion']); ?>', '<?php echo addslashes($clas['Descripcion'] ?? ''); ?>')">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <?php if (($conteo_documentos[$clas['ID_Clasificacion']] ?? 0) == 0): ?>
                                    <button class="btn btn-sm btn-outline-danger"
                                        onclick="eliminarClasificacion(<?php echo $clas['ID_Clasificacion']; ?>)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    <?php else: ?>
                                    <button class="btn btn-sm btn-outline-secondary" disabled>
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

<!-- Modal (solo si es admin) -->
<?php if ($es_administrador): ?>
<div class="modal fade" id="clasificacionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-folder-plus me-2"></i>Nueva Clasificación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="id_clasificacion" id="id_clasificacion">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nombre *</label>
                        <input type="text" name="nombre_clasificacion" id="nombre_clasificacion" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea name="descripcion" id="descripcion" class="form-control" rows="3"></textarea>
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
    document.querySelector('button[name="guardar_clasificacion"]').innerHTML = '<i class="bi bi-save me-2"></i>Actualizar';
    new bootstrap.Modal(document.getElementById('clasificacionModal')).show();
}

function eliminarClasificacion(id) {
    if (confirm('¿Está seguro de eliminar esta clasificación?')) {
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
    document.querySelector('button[name="guardar_clasificacion"]').innerHTML = '<i class="bi bi-save me-2"></i>Guardar';
});
</script>
<?php endif; ?>