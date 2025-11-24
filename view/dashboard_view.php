<?php
// view/dashboard_view.php

// Verificar que los datos existan
$estadisticas = isset($data['estadisticas']) ? $data['estadisticas'] : [
    'total_documentos' => 0,
    'total_clasificaciones' => 0,
    'total_analistas' => 0,
    'conteo_estados' => ['Pendiente' => 0, 'En Proceso' => 0, 'Finalizado' => 0, 'Marginado' => 0]
];

$documentos_recientes = isset($data['documentos_recientes']) ? $data['documentos_recientes'] : [];
$eficiencia = isset($data['eficiencia']) ? $data['eficiencia'] : 0;

$content = '
    <div class="workspace">
        <div class="container-fluid">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
                </ol>
            </nav>
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="bi bi-speedometer2 me-2"></i>Dashboard</h2>
                    <p class="text-muted">Resumen del sistema de gestión documental</p>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="icon">
                            <i class="bi bi-files"></i>
                        </div>
                        <h3>' . $estadisticas['total_documentos'] . '</h3>
                        <p>Documentos Totales</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="icon">
                            <i class="bi bi-folder"></i>
                        </div>
                        <h3>' . $estadisticas['total_clasificaciones'] . '</h3>
                        <p>Clasificaciones</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="icon">
                            <i class="bi bi-people"></i>
                        </div>
                        <h3>' . $estadisticas['total_analistas'] . '</h3>
                        <p>Analistas</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="icon">
                            <i class="bi bi-graph-up"></i>
                        </div>
                        <h3>' . $eficiencia . '%</h3>
                        <p>Eficiencia</p>
                    </div>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0"><i class="bi bi-clock-history me-2"></i>Documentos Recientes</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Asunto</th>
                                            <th>Remitente</th>
                                            <th>Fecha</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>';
                                    
                                    if (empty($documentos_recientes)) {
                                        $content .= '<tr><td colspan="5" class="text-center">No hay documentos recientes</td></tr>';
                                    } else {
                                        foreach ($documentos_recientes as $doc) {
                                            $content .= '
                                            <tr>
                                                <td>' . (isset($doc["ID_Documento"]) ? htmlspecialchars($doc["ID_Documento"]) : '') . '</td>
                                                <td>' . (isset($doc["Asunto"]) ? htmlspecialchars(substr($doc["Asunto"], 0, 30)) . (strlen($doc["Asunto"]) > 30 ? '...' : '') : '') . '</td>
                                                <td>' . (isset($doc["Remitente"]) ? htmlspecialchars($doc["Remitente"]) : '') . '</td>
                                                <td>' . (isset($doc["Fecha_Recepcion"]) ? date("d/m/Y", strtotime($doc["Fecha_Recepcion"])) : '') . '</td>
                                                <td>
                                                    <span class="status-badge status-' . (isset($doc["Estado"]) ? strtolower(str_replace(" ", "-", $doc["Estado"])) : '') . '">
                                                        ' . (isset($doc["Estado"]) ? htmlspecialchars($doc["Estado"]) : '') . '
                                                    </span>
                                                </td>
                                            </tr>';
                                        }
                                    }
                                    
                                    $content .= '
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0"><i class="bi bi-bar-chart me-2"></i>Estadísticas</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-3">
                                <span>Pendientes</span>
                                <span class="badge bg-warning">' . $estadisticas["conteo_estados"]["Pendiente"] . '</span>
                            </div>
                            <div class="d-flex justify-content-between mb-3">
                                <span>En Proceso</span>
                                <span class="badge bg-info">' . $estadisticas["conteo_estados"]["En Proceso"] . '</span>
                            </div>
                            <div class="d-flex justify-content-between mb-3">
                                <span>Finalizados</span>
                                <span class="badge bg-success">' . $estadisticas["conteo_estados"]["Finalizado"] . '</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Marginados</span>
                                <span class="badge bg-danger">' . $estadisticas["conteo_estados"]["Marginado"] . '</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
';

include 'view/layout.php';
?>