<!-- views/reportes/index.php -->

<div class="container-fluid">
    <?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php?pagina=dashboard">Inicio</a></li>
            <li class="breadcrumb-item active" aria-current="page">Reportes</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="bi bi-graph-up me-2"></i>Reportes Estadísticos</h2>
            <p class="text-muted">Análisis de actividad en el sistema documental</p>
        </div>
        <div class="btn-group">
            <button class="btn btn-outline-secondary" onclick="window.print()">
                <i class="bi bi-printer me-2"></i>Imprimir
            </button>
        </div>
    </div>

    <!-- Filtros -->
    <div class="card mb-4">
        <div class="card-header">
            <h5><i class="bi bi-funnel me-2"></i>Filtros de Reporte</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="pagina" value="reportes">
                <div class="col-md-4">
                    <label class="form-label">Fecha Inicio</label>
                    <input type="date" name="fecha_inicio" class="form-control" 
                           value="<?= htmlspecialchars($fecha_inicio ?? date('Y-m-d', strtotime('-1 month'))) ?>" 
                           max="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Fecha Fin</label>
                    <input type="date" name="fecha_fin" class="form-control" 
                           value="<?= htmlspecialchars($fecha_fin ?? date('Y-m-d')) ?>" 
                           max="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-2"></i>Aplicar Filtros
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Resumen -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white text-center p-3">
                <div class="card-body">
                    <i class="bi bi-files display-6 mb-2"></i>
                    <h5>Total Documentos</h5>
                    <h3><?= isset($total_docs) ? $total_docs : 0 ?></h3>
                    <small>
                        <?= $fecha_inicio ? formatearFecha($fecha_inicio) : '—' ?> 
                        a 
                        <?= $fecha_fin ? formatearFecha($fecha_fin) : '—' ?>
                    </small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white text-center p-3">
                <div class="card-body">
                    <i class="bi bi-folder display-6 mb-2"></i>
                    <h5>Clasificaciones</h5>
                    <h3><?= is_array($docs_por_clasificacion) ? count($docs_por_clasificacion) : 0 ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white text-center p-3">
                <div class="card-body">
                    <i class="bi bi-people display-6 mb-2"></i>
                    <h5>Analist. Activos</h5>
                    <h3><?= is_array($docs_por_analista) ? count($docs_por_analista) : 0 ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark text-center p-3">
                <div class="card-body">
                    <i class="bi bi-bar-chart display-6 mb-2"></i>
                    <h5>Estados</h5>
                    <h3><?= is_array($docs_por_estado) ? count($docs_por_estado) : 0 ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Reporte 1: Por Clasificación -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-folder me-2"></i>Documentos por Clasificación</h5>
                    <span class="badge bg-secondary">
                        <?= is_array($docs_por_clasificacion) ? count($docs_por_clasificacion) : 0 ?> categorías
                    </span>
                </div>
                <div class="card-body">
                    <?php if (is_array($docs_por_clasificacion) && !empty($docs_por_clasificacion)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm">
                            <thead>
                                <tr>
                                    <th>Clasificación</th>
                                    <th class="text-end">Documentos</th>
                                    <th class="text-end">%</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($docs_por_clasificacion as $item): ?>
                                <tr>
                                    <td><i class="bi bi-folder-fill text-warning me-2"></i> 
                                        <?= htmlspecialchars($item['Nombre_Clasificacion'] ?? 'Sin nombre') ?>
                                    </td>
                                    <td class="text-end"><?= $item['total'] ?? 0 ?></td>
                                    <td class="text-end">
                                        <?php if (isset($total_docs) && $total_docs > 0): ?>
                                            <?= number_format((($item['total'] ?? 0) / $total_docs) * 100, 1) ?>%
                                        <?php else: ?>
                                            0%
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="table-light">
                                    <th>Total</th>
                                    <th class="text-end"><?= isset($total_docs) ? $total_docs : 0 ?></th>
                                    <th class="text-end">100%</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-folder-x display-4 d-block mb-2"></i>
                        <p>No hay datos disponibles para este reporte.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Reporte 2: Por Analista -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h5><i class="bi bi-person me-2"></i>Documentos por Analista</h5>
                </div>
                <div class="card-body">
                    <?php if (is_array($docs_por_analista) && !empty($docs_por_analista)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm">
                            <thead>
                                <tr>
                                    <th>Analista</th>
                                    <th>Rol</th>
                                    <th class="text-end">Documentos</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($docs_por_analista as $item): ?>
                                <tr>
                                    <td><i class="bi bi-person-circle text-primary me-2"></i> 
                                        <?= htmlspecialchars($item['Analista'] ?? '—') ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $rol = $item['rol'] ?? 'Analista';
                                        $badge_class = $rol === 'Administrador' ? 'bg-danger' : 'bg-info';
                                        ?>
                                        <span class="badge <?= $badge_class ?> text-uppercase">
                                            <?= htmlspecialchars($rol) ?>
                                        </span>
                                    </td>
                                    <td class="text-end"><?= $item['total'] ?? 0 ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-person-x display-4 d-block mb-2"></i>
                        <p>No hay documentos asignados a analistas en este período.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Reporte 3: Por Estado -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h5><i class="bi bi-check-circle me-2"></i>Documentos por Estado</h5>
                </div>
                <div class="card-body">
                    <?php if (is_array($docs_por_estado) && !empty($docs_por_estado)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm">
                            <thead>
                                <tr>
                                    <th>Estado</th>
                                    <th class="text-end">Documentos</th>
                                    <th class="text-end">%</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($docs_por_estado as $item): ?>
                                <tr>
                                    <td>
                                        <?php 
                                        $estado = htmlspecialchars($item['Estado'] ?? 'Desconocido');
                                        $badge_class = match($estado) {
                                            'Pendiente' => 'bg-warning text-dark',
                                            'En Proceso' => 'bg-info',
                                            'Completado' => 'bg-success',
                                            'Rechazado' => 'bg-danger',
                                            default => 'bg-secondary'
                                        };
                                        ?>
                                        <span class="badge <?= $badge_class ?>"><?= $estado ?></span>
                                    </td>
                                    <td class="text-end"><?= $item['total'] ?? 0 ?></td>
                                    <td class="text-end">
                                        <?php if (isset($total_docs) && $total_docs > 0): ?>
                                            <?= number_format((($item['total'] ?? 0) / $total_docs) * 100, 1) ?>%
                                        <?php else: ?>
                                            0%
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-check-circle-fill display-4 d-block mb-2"></i>
                        <p>No hay documentos en este período.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Reporte 4: Por Grupo -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h5><i class="bi bi-people me-2"></i>Documentos por Grupo</h5>
                </div>
                <div class="card-body">
                    <?php if (is_array($docs_por_grupo) && !empty($docs_por_grupo)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm">
                            <thead>
                                <tr>
                                    <th>Grupo</th>
                                    <th class="text-end">Documentos</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($docs_por_grupo as $item): ?>
                                <tr>
                                    <td><i class="bi bi-people-fill text-info me-2"></i> 
                                        <?= htmlspecialchars($item['grupo'] ?? 'Sin grupo') ?>
                                    </td>
                                    <td class="text-end"><?= $item['total'] ?? 0 ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-people-slash display-4 d-block mb-2"></i>
                        <p>No hay documentos asignados a grupos en este período.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Documentos Recientes -->
    <div class="card">
        <div class="card-header">
            <h5><i class="bi bi-clock-history me-2"></i>Documentos Recientes (Últimos 5)</h5>
        </div>
        <div class="card-body">
            <?php if (is_array($docs_recientes) && !empty($docs_recientes)): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Documento</th>
                            <th>Clasificación</th>
                            <th>Analista</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($docs_recientes as $doc): ?>
                        <tr>
                            <td><?= htmlspecialchars($doc['ID_Documento'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($doc['Nombre_Documento'] ?? 'Sin nombre') ?></td>
                            <td>
                                <span class="badge bg-warning text-dark">
                                    <?= htmlspecialchars($doc['Nombre_Clasificacion'] ?? 'Sin clasif.') ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($doc['Analista'] ?? '—') ?></td>
                            <td><?= !empty($doc['Fecha_Subida']) ? formatearFechaHora($doc['Fecha_Subida']) : '—' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-4 text-muted">
                <i class="bi bi-file-earmark-x display-4 d-block mb-2"></i>
                <p>No hay documentos recientes en este período.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-4 text-center text-muted">
        <small>
            Reporte generado el <?= formatearFechaHora(date('Y-m-d H:i:s')) ?> 
            por <?= htmlspecialchars($_SESSION['usuario']['Nombre'] ?? 'Usuario') ?>
        </small>
    </div>
</div>