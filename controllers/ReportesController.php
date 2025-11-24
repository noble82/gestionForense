<?php
// controllers/ReportesController.php

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

if (!file_exists('conexion.php')) {
    mostrarError("Error: No se puede cargar la conexión a la base de datos");
    return;
}

include 'conexion.php';

$mensaje = null;
$error = null;

// ✅ Inicialización segura de todas las variables
$total_docs = 0;
$docs_por_clasificacion = [];
$docs_por_analista = [];
$docs_por_estado = [];
$docs_por_grupo = [];
$docs_recientes = [];

try {
    // Fechas por defecto: último mes
    $fecha_inicio_def = date('Y-m-d', strtotime('-1 month'));
    $fecha_fin_def = date('Y-m-d');

    // Obtener fechas del formulario
    $fecha_inicio = sanitizarEntrada($_POST['fecha_inicio'] ?? $_GET['fecha_inicio'] ?? $fecha_inicio_def);
    $fecha_fin = sanitizarEntrada($_POST['fecha_fin'] ?? $_GET['fecha_fin'] ?? $fecha_fin_def);

    // Validar y corregir fechas
    if (!strtotime($fecha_inicio) || !strtotime($fecha_fin)) {
        $error = "Fechas inválidas. Usando rango predeterminado.";
        $fecha_inicio = $fecha_inicio_def;
        $fecha_fin = $fecha_fin_def;
    }
    if ($fecha_inicio > $fecha_fin) {
        $temp = $fecha_inicio;
        $fecha_inicio = $fecha_fin;
        $fecha_fin = $temp;
    }

    // 1. Total documentos en rango (usando Fecha_Recepcion)
    try {
        $stmt_total = $conn->prepare("SELECT COUNT(*) FROM documento WHERE DATE(Fecha_Recepcion) BETWEEN ? AND ?");
        $stmt_total->execute([$fecha_inicio, $fecha_fin]);
        $total_docs = $stmt_total->fetchColumn();
    } catch (Exception $e) {
        $error = "Error al contar documentos: " . $e->getMessage();
        registrarActividad("ERROR_REPORTES", "COUNT DOCUMENTOS: " . $e->getMessage());
    }

    // 2. Documentos por clasificación
    try {
        $stmt1 = $conn->prepare("
            SELECT 
                c.Nombre_Clasificacion,
                COUNT(d.ID_Documento) AS total
            FROM clasificacion c
            LEFT JOIN documento d ON c.ID_Clasificacion = d.ID_Clasificacion
                AND DATE(d.Fecha_Recepcion) BETWEEN ? AND ?
            GROUP BY c.ID_Clasificacion, c.Nombre_Clasificacion
            ORDER BY total DESC
        ");
        $stmt1->execute([$fecha_inicio, $fecha_fin]);
        $docs_por_clasificacion = $stmt1->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        $error = "Error en reporte por clasificación: " . $e->getMessage();
        registrarActividad("ERROR_REPORTES", "CLASIFICACION: " . $e->getMessage());
    }

    // 3. Documentos por analista (usando tabla asignacion)
    try {
        $stmt2 = $conn->prepare("
            SELECT 
                CONCAT(a.Nombre, ' ', a.Apellido) AS Analista,
                a.rol,
                COUNT(d.ID_Documento) AS total
            FROM analista a
            INNER JOIN asignacion asig ON a.ID_Analista = asig.ID_Analista
            INNER JOIN documento d ON asig.ID_Documento = d.ID_Documento
                AND DATE(d.Fecha_Recepcion) BETWEEN ? AND ?
            GROUP BY a.ID_Analista, a.Nombre, a.Apellido, a.rol
            ORDER BY total DESC
        ");
        $stmt2->execute([$fecha_inicio, $fecha_fin]);
        $docs_por_analista = $stmt2->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        $error = "Error en reporte por analista: " . $e->getMessage();
        registrarActividad("ERROR_REPORTES", "ANALISTA: " . $e->getMessage());
    }

    // 4. Documentos por estado
    try {
        $stmt3 = $conn->prepare("
            SELECT 
                d.Estado,
                COUNT(d.ID_Documento) AS total
            FROM documento d
            WHERE DATE(d.Fecha_Recepcion) BETWEEN ? AND ?
            GROUP BY d.Estado
            ORDER BY 
                CASE d.Estado 
                    WHEN 'Pendiente' THEN 1
                    WHEN 'En Proceso' THEN 2
                    WHEN 'Completado' THEN 3
                    WHEN 'Rechazado' THEN 4
                    ELSE 5
                END
        ");
        $stmt3->execute([$fecha_inicio, $fecha_fin]);
        $docs_por_estado = $stmt3->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        $error = "Error en reporte por estado: " . $e->getMessage();
        registrarActividad("ERROR_REPORTES", "ESTADO: " . $e->getMessage());
    }

    // 5. Documentos por grupo (usando tabla asignacion)
    try {
        $stmt4 = $conn->prepare("
            SELECT 
                a.grupo,
                COUNT(d.ID_Documento) AS total
            FROM analista a
            INNER JOIN asignacion asig ON a.ID_Analista = asig.ID_Analista
            INNER JOIN documento d ON asig.ID_Documento = d.ID_Documento
                AND DATE(d.Fecha_Recepcion) BETWEEN ? AND ?
            WHERE a.grupo IS NOT NULL AND a.grupo != ''
            GROUP BY a.grupo
            ORDER BY total DESC
        ");
        $stmt4->execute([$fecha_inicio, $fecha_fin]);
        $docs_por_grupo = $stmt4->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        $error = "Error en reporte por grupo: " . $e->getMessage();
        registrarActividad("ERROR_REPORTES", "GRUPO: " . $e->getMessage());
    }

    // 6. Documentos recientes (últimos 5) - incluyendo analista si está asignado
    try {
        $stmt_recientes = $conn->prepare("
            SELECT 
                d.ID_Documento,
                d.Nombre_Documento,
                d.Fecha_Recepcion,
                c.Nombre_Clasificacion,
                CONCAT(a.Nombre, ' ', a.Apellido) AS Analista
            FROM documento d
            LEFT JOIN clasificacion c ON d.ID_Clasificacion = c.ID_Clasificacion
            LEFT JOIN asignacion asig ON d.ID_Documento = asig.ID_Documento
            LEFT JOIN analista a ON asig.ID_Analista = a.ID_Analista
            WHERE DATE(d.Fecha_Recepcion) BETWEEN ? AND ?
            ORDER BY d.Fecha_Recepcion DESC
            LIMIT 5
        ");
        $stmt_recientes->execute([$fecha_inicio, $fecha_fin]);
        $docs_recientes = $stmt_recientes->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        $error = "Error en documentos recientes: " . $e->getMessage();
        registrarActividad("ERROR_REPORTES", "RECIENTES: " . $e->getMessage());
    }

} catch (Exception $e) {
    $error = "Error general en reportes: " . $e->getMessage();
    registrarActividad("ERROR_REPORTES", "GENERAL: " . $e->getMessage());
}

$title = "Reportes - Sistema Documental Forense";

ob_start();
?>

<!-- Contenido: views/reportes/index.php -->
<div class="container-fluid">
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
                    <input type="date" name="fecha_inicio" class="form-control" value="<?= htmlspecialchars($fecha_inicio) ?>" max="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Fecha Fin</label>
                    <input type="date" name="fecha_fin" class="form-control" value="<?= htmlspecialchars($fecha_fin) ?>" max="<?= date('Y-m-d') ?>">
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
                    <h3><?= $total_docs ?></h3>
                    <small><?= formatearFecha($fecha_inicio) ?> a <?= formatearFecha($fecha_fin) ?></small>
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
                    <span class="badge bg-secondary"><?= is_array($docs_por_clasificacion) ? count($docs_por_clasificacion) : 0 ?> categorías</span>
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
                                    <td><i class="bi bi-folder-fill text-warning me-2"></i> <?= htmlspecialchars($item['Nombre_Clasificacion']) ?></td>
                                    <td class="text-end"><?= $item['total'] ?></td>
                                    <td class="text-end">
                                        <?php if ($total_docs > 0): ?>
                                            <?= number_format(($item['total'] / $total_docs) * 100, 1) ?>%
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
                                    <th class="text-end"><?= $total_docs ?></th>
                                    <th class="text-end">100%</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-folder-x display-4 d-block mb-2"></i>
                        <p>No hay documentos en este período o error en la consulta.</p>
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
                                    <td><i class="bi bi-person-circle text-primary me-2"></i> <?= htmlspecialchars($item['Analista']) ?></td>
                                    <td>
                                        <span class="badge <?= $item['rol'] === 'Administrador' ? 'bg-danger' : 'bg-info' ?> text-uppercase">
                                            <?= htmlspecialchars($item['rol']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end"><?= $item['total'] ?></td>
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
                                        $estado = htmlspecialchars($item['Estado']);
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
                                    <td class="text-end"><?= $item['total'] ?></td>
                                    <td class="text-end">
                                        <?php if ($total_docs > 0): ?>
                                            <?= number_format(($item['total'] / $total_docs) * 100, 1) ?>%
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
                        <p>No hay documentos en este período o error en la consulta.</p>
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
                                    <td><i class="bi bi-people-fill text-info me-2"></i> <?= htmlspecialchars($item['grupo']) ?></td>
                                    <td class="text-end"><?= $item['total'] ?></td>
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
                            <th>Fecha Recepción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($docs_recientes as $doc): ?>
                        <tr>
                            <td><?= $doc['ID_Documento'] ?></td>
                            <td><?= htmlspecialchars($doc['Nombre_Documento']) ?></td>
                            <td><span class="badge bg-warning text-dark"><?= htmlspecialchars($doc['Nombre_Clasificacion'] ?? 'Sin clasif.') ?></span></td>
                            <td><?= htmlspecialchars($doc['Analista'] ?? '—') ?></td>
                            <td><?= formatearFechaHora($doc['Fecha_Recepcion']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-4 text-muted">
                <i class="bi bi-file-earmark-x display-4 d-block mb-2"></i>
                <p>No hay documentos en este período o error en la consulta.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-4 text-center text-muted">
        <small>Reporte generado el <?= formatearFechaHora(date('Y-m-d H:i:s')) ?> por <?= htmlspecialchars($_SESSION['usuario']['Nombre'] ?? 'Usuario') ?></small>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'view/layout.php';
?>