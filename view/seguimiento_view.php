<?php
// view/seguimiento_view.php

// Verificar que los datos existan
$asignacion = isset($data['asignacion']) ? $data['asignacion'] : null;
$documento = isset($data['documento']) ? $data['documento'] : null;
$seguimientos = isset($data['seguimientos']) ? $data['seguimientos'] : [];
$es_administrador = isset($data['es_administrador']) ? $data['es_administrador'] : false;
$es_analista = isset($data['es_analista']) ? $data['es_analista'] : false;

// Función para sanitizar valores
function sanitizeValue($value) {
    return isset($value) ? htmlspecialchars($value) : '';
}

// Función para formatear fecha
function formatDate($date) {
    return $date ? date("d/m/Y", strtotime($date)) : 'N/A';
}

// Función para formatear fecha y hora
function formatDateTime($date) {
    return $date ? date("d/m/Y H:i", strtotime($date)) : 'N/A';
}

// Función para obtener valor seguro de array
function getArrayValue($array, $key, $default = '') {
    return isset($array[$key]) ? $array[$key] : $default;
}

if ($asignacion && $documento) {
    $content = '
        <div class="workspace">
            <div class="container-fluid">
                <!-- Breadcrumb -->
                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php"><i class="bi bi-house-door me-1"></i>Inicio</a></li>
                        <li class="breadcrumb-item"><a href="index.php?pagina=documentos"><i class="bi bi-files me-1"></i>Documentos</a></li>
                        <li class="breadcrumb-item"><a href="index.php?pagina=ver_documento&id=' . getArrayValue($documento, 'ID_Documento') . '"><i class="bi bi-file-text me-1"></i>Documento #' . getArrayValue($documento, 'ID_Documento') . '</a></li>
                        <li class="breadcrumb-item active" aria-current="page"><i class="bi bi-activity me-1"></i>Seguimiento</li>
                    </ol>
                </nav>
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="bi bi-activity me-2 text-primary"></i>Seguimiento de Asignación</h2>
                        <p class="text-muted mb-0">Documento: ' . sanitizeValue(substr(getArrayValue($documento, 'Asunto'), 0, 60)) . (strlen(getArrayValue($documento, 'Asunto')) > 60 ? '...' : '') . '</p>
                    </div>
                    <div>
                        <a href="index.php?pagina=ver_documento&id=' . getArrayValue($documento, 'ID_Documento') . '" class="btn btn-secondary">
                            <i class="bi bi-arrow-left me-1"></i>Volver al Documento
                        </a>
                    </div>
                </div>
                
                <!-- Alertas -->
                '; if (isset($_SESSION["mensaje"])): $content .= '
                    <div class="alert alert-success alert-fixed alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i>' . sanitizeValue($_SESSION["mensaje"]) . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                '; unset($_SESSION["mensaje"]); endif; $content .= '
                
                '; if (isset($_SESSION["error"])): $content .= '
                    <div class="alert alert-danger alert-fixed alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i>' . sanitizeValue($_SESSION["error"]) . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                '; unset($_SESSION["error"]); endif; $content .= '
                
                <div class="row">
                    <div class="col-md-8">
                        <!-- Formulario para agregar seguimiento -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-primary text-white">
                                <h5 class="card-title mb-0"><i class="bi bi-chat-square-text me-2"></i>Agregar Seguimiento</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="ID_Asignacion" value="' . getArrayValue($asignacion, 'ID_Asignacion') . '">
                                    <input type="hidden" name="agregar_seguimiento" value="1">
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Comentario <span class="text-danger">*</span></label>
                                        <textarea name="Comentario" class="form-control" rows="3" placeholder="Agregue un comentario sobre el progreso..." required></textarea>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">Porcentaje de Avance</label>
                                            <input type="number" name="Porcentaje_Avance" class="form-control" min="0" max="100" value="0">
                                        </div>
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            <i class="bi bi-plus-circle me-1"></i>Agregar Seguimiento
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Historial de seguimiento -->
                        <div class="card shadow-sm">
                            <div class="card-header bg-light">
                                <h5 class="card-title mb-0"><i class="bi bi-list-check me-2 text-secondary"></i>Historial de Seguimiento (' . count($seguimientos) . ')</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-dark">
                                            <tr>
                                                <th><i class="bi bi-person me-1"></i> Usuario</th>
                                                <th><i class="bi bi-chat-text me-1"></i> Comentario</th>
                                                <th><i class="bi bi-clock me-1"></i> Fecha</th>
                                                <th><i class="bi bi-percent me-1"></i> Avance</th>
                                            </tr>
                                        </thead>
                                        <tbody>';
                                        
                                        if (empty($seguimientos)) {
                                            $content .= '<tr><td colspan="4" class="text-center">No hay seguimientos registrados</td></tr>';
                                        } else {
                                            foreach ($seguimientos as $seguimiento) {
                                                // Verificar que el array tenga los índices necesarios
                                                if (!is_array($seguimiento)) continue;
                                                
                                                $nombre_usuario = getArrayValue($seguimiento, 'Nombre_Usuario', '');
                                                $apellido_usuario = getArrayValue($seguimiento, 'Apellido_Usuario', '');
                                                $comentario = getArrayValue($seguimiento, 'Comentario');
                                                $fecha_seguimiento = getArrayValue($seguimiento, 'Fecha_Seguimiento');
                                                $porcentaje_avance = getArrayValue($seguimiento, 'Porcentaje_Avance');
                                                
                                                $content .= '
                                                <tr>
                                                    <td class="align-middle">
                                                        ' . sanitizeValue($nombre_usuario . ' ' . $apellido_usuario) . '
                                                    </td>
                                                    <td class="align-middle">
                                                        ' . sanitizeValue(substr($comentario, 0, 50)) . (strlen($comentario) > 50 ? '...' : '') . '
                                                    </td>
                                                    <td class="align-middle">
                                                        <span class="badge bg-info-subtle text-info">
                                                            ' . formatDateTime($fecha_seguimiento) . '
                                                        </span>
                                                    </td>
                                                    <td class="align-middle">
                                                        <span class="badge bg-primary-subtle text-primary">
                                                            ' . $porcentaje_avance . '%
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
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-info text-white">
                                <h5 class="card-title mb-0"><i class="bi bi-info-circle me-2"></i>Información de Asignación</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-12">
                                        <p><strong><i class="bi bi-file-text me-1"></i> Documento:</strong><br>
                                            <a href="index.php?pagina=ver_documento&id=' . getArrayValue($documento, 'ID_Documento') . '" class="text-decoration-none">
                                                #' . getArrayValue($documento, 'ID_Documento') . ' - ' . sanitizeValue(substr(getArrayValue($documento, 'Asunto'), 0, 30)) . (strlen(getArrayValue($documento, 'Asunto')) > 30 ? '...' : '') . '
                                            </a>
                                        </p>
                                        <p><strong><i class="bi bi-person me-1"></i> Analista:</strong><br>' . sanitizeValue(getArrayValue($asignacion, 'Nombre_Analista', '') . ' ' . getArrayValue($asignacion, 'Apellido_Analista', '')) . '</p>
                                        <p><strong><i class="bi bi-calendar me-1"></i> Fecha Asignación:</strong><br>' . formatDate(getArrayValue($asignacion, 'Fecha_Asignacion')) . '</p>
                                        <p><strong><i class="bi bi-calendar-check me-1"></i> Fecha Límite:</strong><br>' . (getArrayValue($asignacion, 'Fecha_Limite') ? formatDate(getArrayValue($asignacion, 'Fecha_Limite')) : 'Sin fecha') . '</p>
                                        <p><strong><i class="bi bi-flag me-1"></i> Estado:</strong><br>
                                            <span class="status-badge status-' . strtolower(str_replace(" ", "-", getArrayValue($asignacion, 'Estado_Asignacion', 'Pendiente'))) . '">
                                                ' . sanitizeValue(getArrayValue($asignacion, 'Estado_Asignacion', 'Pendiente')) . '
                                            </span>
                                        </p>';
                                        
                                        if (getArrayValue($asignacion, 'Instrucciones')) {
                                            $content .= '<p><strong><i class="bi bi-chat-square-text me-1"></i> Instrucciones:</strong><br>' . sanitizeValue(getArrayValue($asignacion, 'Instrucciones')) . '</p>';
                                        }
                                        
                                    $content .= '
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card shadow-sm">
                            <div class="card-header bg-light">
                                <h5 class="card-title mb-0"><i class="bi bi-gear me-2"></i>Acciones</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    '; if ($es_administrador): $content .= '
                                    <button class="btn btn-outline-primary" onclick="actualizarEstado(\'En Proceso\')">
                                        <i class="bi bi-play-circle me-1"></i>Iniciar Trabajo
                                    </button>
                                    <button class="btn btn-outline-success" onclick="actualizarEstado(\'Finalizado\')">
                                        <i class="bi bi-check-circle me-1"></i>Marcar como Finalizado
                                    </button>
                                    <button class="btn btn-outline-warning" onclick="actualizarEstado(\'Pendiente\')">
                                        <i class="bi bi-pause-circle me-1"></i>Pausar Trabajo
                                    </button>';
                                    endif; $content .= '
                                    
                                    '; if ($es_administrador): $content .= '
                                    <button class="btn btn-outline-danger mt-3" onclick="eliminarAsignacion(' . getArrayValue($asignacion, 'ID_Asignacion') . ')">
                                        <i class="bi bi-trash me-1"></i>Eliminar Asignación
                                    </button>';
                                    endif; $content .= '
                                </div>
                                
                                '; if ($es_administrador): $content .= '
                                <!-- Formulario oculto para actualizar estado -->
                                <form method="POST" id="formActualizarEstado" style="display: none;">
                                    <input type="hidden" name="ID_Asignacion" value="' . getArrayValue($asignacion, 'ID_Asignacion') . '">
                                    <input type="hidden" name="actualizar_estado" value="1">
                                    <input type="hidden" name="Estado_Asignacion" id="inputEstadoAsignacion">
                                </form>
                                
                                <!-- Formulario oculto para eliminar asignación -->
                                <form method="POST" id="formEliminarAsignacion" style="display: none;">
                                    <input type="hidden" name="id_asignacion" value="' . getArrayValue($asignacion, 'ID_Asignacion') . '">
                                    <input type="hidden" name="eliminar_asignacion" value="1">
                                </form>
                                '; endif; $content .= '
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        '; if ($es_administrador): $content .= '
        <script>
            function actualizarEstado(estado) {
                if (confirm("¿Está seguro de cambiar el estado de la asignación a " + estado + "?")) {
                    document.getElementById("inputEstadoAsignacion").value = estado;
                    document.getElementById("formActualizarEstado").submit();
                }
            }
            
            function eliminarAsignacion(id) {
                if (id > 0 && confirm("¿Está seguro de eliminar esta asignación? Esta acción eliminará también todos los seguimientos relacionados. Esta acción no se puede deshacer.")) {
                    document.getElementById("formEliminarAsignacion").submit();
                }
            }
        </script>
        '; endif; $content .= '
        
        <script>
            // Auto ocultar alertas después de 5 segundos
            setTimeout(function() {
                var alerts = document.querySelectorAll(".alert-fixed");
                if (alerts.length > 0) {
                    alerts.forEach(function(alert) {
                        var bsAlert = new bootstrap.Alert(alert);
                        bsAlert.close();
                    });
                }
            }, 5000);
        </script>
        
        <style>
            .status-badge {
                padding: 0.35em 0.65em;
                border-radius: 0.375rem;
                font-size: 0.75em;
                font-weight: 500;
                display: inline-block;
            }
            
            .status-pendiente {
                background-color: #fff3cd;
                color: #856404;
            }
            
            .status-en-proceso {
                background-color: #cce5ff;
                color: #004085;
            }
            
            .status-finalizado {
                background-color: #d4edda;
                color: #155724;
            }
            
            .status-marginado {
                background-color: #f8d7da;
                color: #721c24;
            }
            
            .alert-fixed {
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 9999;
                min-width: 300px;
                box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15);
            }
        </style>
    ';
} else {
    $content = '
        <div class="workspace">
            <div class="container-fluid">
                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php"><i class="bi bi-house-door me-1"></i>Inicio</a></li>
                        <li class="breadcrumb-item"><a href="index.php?pagina=documentos"><i class="bi bi-files me-1"></i>Documentos</a></li>
                        <li class="breadcrumb-item active" aria-current="page"><i class="bi bi-exclamation-triangle me-1"></i>Asignación no encontrada</li>
                    </ol>
                </nav>
                
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="bi bi-file-excel text-danger" style="font-size: 3rem;"></i>
                                <h4 class="mt-3">Asignación no encontrada</h4>
                                <p class="text-muted">La asignación que busca no existe o ha sido eliminada.</p>
                                <a href="index.php?pagina=documentos" class="btn btn-primary">
                                    <i class="bi bi-arrow-left me-1"></i>Volver a Documentos
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    ';
}

include 'view/layout.php';
?>