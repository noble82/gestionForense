<?php
// view/asignar_documento_view.php

// Verificar que los datos existan
$documento = isset($data['documento']) ? $data['documento'] : null;
$analistas = isset($data['analistas']) ? $data['analistas'] : [];
$asignaciones_existentes = isset($data['asignaciones_existentes']) ? $data['asignaciones_existentes'] : [];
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

// Función para obtener valor seguro de array
function getArrayValue($array, $key, $default = '') {
    return isset($array[$key]) ? $array[$key] : $default;
}

if ($documento) {
    $content = '
        <div class="workspace">
            <div class="container-fluid">
                <!-- Breadcrumb -->
                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php"><i class="bi bi-house-door me-1"></i>Inicio</a></li>
                        <li class="breadcrumb-item"><a href="index.php?pagina=documentos"><i class="bi bi-files me-1"></i>Documentos</a></li>
                        <li class="breadcrumb-item"><a href="index.php?pagina=ver_documento&id=' . getArrayValue($documento, 'ID_Documento') . '"><i class="bi bi-file-text me-1"></i>Documento #' . getArrayValue($documento, 'ID_Documento') . '</a></li>
                        <li class="breadcrumb-item active" aria-current="page"><i class="bi bi-person-plus me-1"></i>Asignar Analista</li>
                    </ol>
                </nav>
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="bi bi-person-plus me-2 text-primary"></i>Asignar Analista</h2>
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
                        <div class="card shadow-sm">
                            <div class="card-header bg-primary text-white">
                                <h5 class="card-title mb-0"><i class="bi bi-person-plus me-2"></i>Nueva Asignación</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="ID_Documento" value="' . getArrayValue($documento, 'ID_Documento') . '">
                                    <input type="hidden" name="asignar_documento" value="1">
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Seleccionar Analista <span class="text-danger">*</span></label>
                                        <select name="ID_Analista" class="form-control form-select" required>
                                            <option value="">Seleccione un analista...</option>';
                                            
                                            foreach ($analistas as $analista) {
                                                $analista_id = getArrayValue($analista, 'ID_Analista');
                                                $nombre = getArrayValue($analista, 'Nombre');
                                                $apellido = getArrayValue($analista, 'Apellido');
                                                if ($analista_id && $nombre && $apellido) {
                                                    $content .= '<option value="' . $analista_id . '">' . sanitizeValue($nombre . ' ' . $apellido) . '</option>';
                                                }
                                            }
                                            
                                        $content .= '
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Instrucciones</label>
                                        <textarea name="Instrucciones" class="form-control" rows="3" placeholder="Instrucciones para el analista..."></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Fecha Límite</label>
                                        <input type="date" name="Fecha_Limite" class="form-control">
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            <i class="bi bi-check-circle me-1"></i>Asignar Documento
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card shadow-sm">
                            <div class="card-header bg-info text-white">
                                <h5 class="card-title mb-0"><i class="bi bi-info-circle me-2"></i>Información del Documento</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-12">
                                        <p><strong><i class="bi bi-hash me-1"></i> ID:</strong> #' . getArrayValue($documento, 'ID_Documento') . '</p>
                                        <p><strong><i class="bi bi-chat-text me-1"></i> Asunto:</strong><br>' . sanitizeValue(substr(getArrayValue($documento, 'Asunto'), 0, 50)) . (strlen(getArrayValue($documento, 'Asunto')) > 50 ? '...' : '') . '</p>
                                        <p><strong><i class="bi bi-person me-1"></i> Remitente:</strong><br>' . sanitizeValue(getArrayValue($documento, 'Remitente')) . '</p>
                                        <p><strong><i class="bi bi-calendar me-1"></i> Fecha Recepción:</strong><br>' . formatDate(getArrayValue($documento, 'Fecha_Recepcion')) . '</p>
                                        <p><strong><i class="bi bi-flag me-1"></i> Estado:</strong><br>
                                            <span class="status-badge status-' . strtolower(str_replace(" ", "-", getArrayValue($documento, 'Estado', 'Pendiente'))) . '">
                                                ' . sanitizeValue(getArrayValue($documento, 'Estado', 'Pendiente')) . '
                                            </span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                '; if (!empty($asignaciones_existentes)): $content .= '
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-light">
                                <h5 class="card-title mb-0"><i class="bi bi-list-check me-2 text-secondary"></i>Asignaciones Existentes (' . count($asignaciones_existentes) . ')</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-dark">
                                            <tr>
                                                <th><i class="bi bi-person me-1"></i> Analista</th>
                                                <th><i class="bi bi-calendar me-1"></i> Fecha Asignación</th>
                                                <th><i class="bi bi-clock me-1"></i> Fecha Límite</th>
                                                <th><i class="bi bi-flag me-1"></i> Estado</th>
                                                <th><i class="bi bi-gear me-1"></i> Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>';
                                        
                                        foreach ($asignaciones_existentes as $asignacion) {
                                            // Verificar que el array tenga los índices necesarios
                                            if (!is_array($asignacion)) continue;
                                            
                                            $asignacion_id = getArrayValue($asignacion, 'ID_Asignacion');
                                            $nombre_analista = getArrayValue($asignacion, 'Nombre_Analista');
                                            $apellido_analista = getArrayValue($asignacion, 'Apellido_Analista');
                                            $fecha_asignacion = getArrayValue($asignacion, 'Fecha_Asignacion');
                                            $fecha_limite = getArrayValue($asignacion, 'Fecha_Limite');
                                            $estado_asignacion = getArrayValue($asignacion, 'Estado_Asignacion', 'Pendiente');
                                            
                                            $content .= '
                                            <tr>
                                                <td class="align-middle">
                                                    ' . sanitizeValue($nombre_analista . ' ' . $apellido_analista) . '
                                                </td>
                                                <td class="align-middle">
                                                    <span class="badge bg-info-subtle text-info">
                                                        ' . formatDate($fecha_asignacion) . '
                                                    </span>
                                                </td>
                                                <td class="align-middle">
                                                    <span class="badge bg-warning-subtle text-warning">
                                                        ' . formatDate($fecha_limite) . '
                                                    </span>
                                                </td>
                                                <td class="align-middle">
                                                    <span class="status-badge status-' . strtolower(str_replace(" ", "-", $estado_asignacion)) . '">
                                                        ' . sanitizeValue($estado_asignacion) . '
                                                    </span>
                                                </td>
                                                <td class="align-middle">
                                                    <div class="btn-group btn-group-sm" role="group">
                                                        <a href="index.php?pagina=seguimiento&id=' . $asignacion_id . '" class="btn btn-outline-primary" title="Ver Seguimiento">
                                                            <i class="bi bi-eye"></i>
                                                        </a>';
                                                        
                                                        if ($es_administrador) {
                                                            $content .= '<button class="btn btn-outline-danger" onclick="eliminarAsignacion(' . $asignacion_id . ')" title="Eliminar Asignación">
                                                                <i class="bi bi-trash"></i>
                                                            </button>';
                                                        }
                                                        
                                                    $content .= '
                                                    </div>
                                                </td>
                                            </tr>';
                                        }
                                        
                                        $content .= '
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                '; endif; $content .= '
            </div>
        </div>

        <script>
            function eliminarAsignacion(id) {
                if (id > 0 && confirm("¿Está seguro de eliminar esta asignación? Esta acción eliminará también todos los seguimientos relacionados. Esta acción no se puede deshacer.")) {
                    var form = document.createElement("form");
                    form.method = "POST";
                    form.innerHTML = \'<input type="hidden" name="id_asignacion" value="\' + id + \'">\' +
                                    \'<input type="hidden" name="eliminar_asignacion" value="1">\';
                    document.body.appendChild(form);
                    form.submit();
                }
            }
            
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
                        <li class="breadcrumb-item active" aria-current="page"><i class="bi bi-exclamation-triangle me-1"></i>Documento no encontrado</li>
                    </ol>
                </nav>
                
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="bi bi-file-excel text-danger" style="font-size: 3rem;"></i>
                                <h4 class="mt-3">Documento no encontrado</h4>
                                <p class="text-muted">El documento que busca no existe o ha sido eliminado.</p>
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