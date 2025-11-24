<?php
// view/ver_documento_view.php

// Verificar que los datos existan
$documento = isset($data['documento']) ? $data['documento'] : null;
$es_administrador = isset($data['es_administrador']) ? $data['es_administrador'] : false;
$asignacion = isset($data['asignacion']) ? $data['asignacion'] : null;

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

if ($documento) {
    $content = '
        <div class="workspace">
            <div class="container-fluid">
                <!-- Breadcrumb -->
                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php"><i class="bi bi-house-door me-1"></i>Inicio</a></li>
                        <li class="breadcrumb-item"><a href="index.php?pagina=documentos"><i class="bi bi-files me-1"></i>Documentos</a></li>
                        <li class="breadcrumb-item active" aria-current="page"><i class="bi bi-file-text me-1"></i>Documento #' . getArrayValue($documento, 'ID_Documento') . '</li>
                    </ol>
                </nav>
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="bi bi-file-text me-2 text-primary"></i>Documento #' . getArrayValue($documento, 'ID_Documento') . '</h2>
                        <p class="text-muted mb-0">' . sanitizeValue(substr(getArrayValue($documento, 'Asunto'), 0, 60)) . (strlen(getArrayValue($documento, 'Asunto')) > 60 ? '...' : '') . '</p>
                    </div>
                    <div>
                        <a href="index.php?pagina=documentos" class="btn btn-secondary me-2">
                            <i class="bi bi-arrow-left me-1"></i>Volver
                        </a>
                        <a href="index.php?pagina=editar_documento&id=' . getArrayValue($documento, 'ID_Documento') . '" class="btn btn-warning">
                            <i class="bi bi-pencil me-1"></i>Editar
                        </a>';
                        
                        if ($es_administrador) {
                            $content .= '<button class="btn btn-danger ms-2" onclick="eliminarDocumento(' . getArrayValue($documento, 'ID_Documento') . ')">
                                <i class="bi bi-trash me-1"></i>Eliminar
                            </button>';
                        }
                        
                    $content .= '
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-8">
                        <div class="card shadow-sm">
                            <div class="card-header bg-light">
                                <h5 class="card-title mb-0"><i class="bi bi-info-circle me-2 text-secondary"></i>Información del Documento</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong><i class="bi bi-calendar me-1"></i> Fecha de Recepción:</strong><br>
                                            <span class="badge bg-info-subtle text-info">
                                                ' . formatDate(getArrayValue($documento, 'Fecha_Recepcion')) . '
                                            </span>
                                        </p>
                                        <p><strong><i class="bi bi-tag me-1"></i> Tipo de Documento:</strong><br>' . sanitizeValue(getArrayValue($documento, 'Tipo_Documento')) . '</p>
                                        <p><strong><i class="bi bi-person me-1"></i> Remitente:</strong><br>' . sanitizeValue(getArrayValue($documento, 'Remitente')) . '</p>
                                        <p><strong><i class="bi bi-hash me-1"></i> Número de Oficio:</strong><br>' . sanitizeValue(getArrayValue($documento, 'oficio', 'N/A')) . '</p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong><i class="bi bi-file-earmark-text me-1"></i> Documento Fiscal:</strong><br>' . sanitizeValue(getArrayValue($documento, 'df', 'N/A')) . '</p>
                                        <p><strong><i class="bi bi-pencil me-1"></i> Firma:</strong><br>' . sanitizeValue(getArrayValue($documento, 'firma', 'N/A')) . '</p>
                                        <p><strong><i class="bi bi-folder me-1"></i> Clasificación:</strong><br>
                                            <span class="badge bg-primary-subtle text-primary">
                                                ' . sanitizeValue(getArrayValue($documento, 'Nombre_Clasificacion', 'Sin clasificación')) . '
                                            </span>
                                        </p>
                                        <p><strong><i class="bi bi-flag me-1"></i> Estado:</strong><br>
                                            <span class="status-badge status-' . strtolower(str_replace(" ", "-", getArrayValue($documento, 'Estado', 'Pendiente'))) . '">
                                                ' . sanitizeValue(getArrayValue($documento, 'Estado', 'Pendiente')) . '
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="mt-4">
                                    <h6 class="fw-bold"><i class="bi bi-chat-text me-1"></i> Asunto:</h6>
                                    <p class="bg-light p-3 rounded">' . sanitizeValue(getArrayValue($documento, 'Asunto')) . '</p>
                                </div>
                                
                                '; if (getArrayValue($documento, 'Descripcion')): $content .= '
                                <div class="mt-3">
                                    <h6 class="fw-bold"><i class="bi bi-card-text me-1"></i> Descripción:</h6>
                                    <p class="bg-light p-3 rounded">' . sanitizeValue(getArrayValue($documento, 'Descripcion')) . '</p>
                                </div>
                                '; endif; $content .= '
                            </div>
                        </div>
                        
                        <!-- Sección para subir archivo (solo para administradores) -->
                        '; if ($es_administrador): $content .= '
                        <div class="card shadow-sm mt-4">
                            <div class="card-header bg-primary text-white">
                                <h5 class="card-title mb-0"><i class="bi bi-cloud-upload me-2"></i>Subir Archivo al Documento</h5>
                            </div>
                            <div class="card-body">
                                '; 
                                // Verificar si ya existe un archivo
                                $archivo_existente = getArrayValue($documento, 'Ruta_Archivo') && file_exists(getArrayValue($documento, 'Ruta_Archivo'));
                                
                                if ($archivo_existente): 
                                $content .= '
                                <div class="alert alert-info">
                                    <h6><i class="bi bi-info-circle me-2"></i>Archivo Existente</h6>
                                    <p class="mb-2"><strong>Nombre:</strong> ' . sanitizeValue(getArrayValue($documento, 'Nombre_Archivo', 'archivo')) . '</p>
                                    <p class="mb-2"><strong>Tamaño:</strong> 
                                        '; 
                                        $tamano = getArrayValue($documento, 'Tamano_Archivo', 0);
                                        if ($tamano < 1024) {
                                            $content .= $tamano . ' bytes';
                                        } elseif ($tamano < 1024 * 1024) {
                                            $content .= round($tamano / 1024, 2) . ' KB';
                                        } else {
                                            $content .= round($tamano / (1024 * 1024), 2) . ' MB';
                                        }
                                        $content .= '
                                    </p>
                                    <div class="d-grid gap-2 d-md-flex">
                                        <a href="index.php?pagina=descargar_documento&id=' . getArrayValue($documento, 'ID_Documento') . '" class="btn btn-success">
                                            <i class="bi bi-download me-1"></i>Descargar Archivo
                                        </a>
                                        <button class="btn btn-warning" onclick="mostrarFormReemplazo()">
                                            <i class="bi bi-arrow-repeat me-1"></i>Reemplazar
                                        </button>
                                    </div>
                                </div>
                                
                                <div id="formReemplazo" style="display: none;" class="mt-3">
                                    <form method="POST" action="index.php?pagina=subir_documento&id=' . getArrayValue($documento, 'ID_Documento') . '" enctype="multipart/form-data">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Seleccionar nuevo archivo</label>
                                            <input type="file" name="archivo_documento" class="form-control" required>
                                            <div class="form-text">Al reemplazar, el archivo anterior se perderá</div>
                                        </div>
                                        <div class="d-grid gap-2">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="bi bi-upload me-1"></i>Reemplazar Archivo
                                            </button>
                                            <button type="button" class="btn btn-secondary" onclick="ocultarFormReemplazo()">
                                                <i class="bi bi-x-circle me-1"></i>Cancelar
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                '; else: $content .= '
                                <form method="POST" action="index.php?pagina=subir_documento&id=' . getArrayValue($documento, 'ID_Documento') . '" enctype="multipart/form-data">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Seleccionar archivo <span class="text-danger">*</span></label>
                                        <input type="file" name="archivo_documento" class="form-control" required>
                                        <div class="form-text">Formatos permitidos: PDF, DOC, DOCX, JPG, PNG, TXT (máximo 10MB)</div>
                                    </div>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            <i class="bi bi-cloud-upload me-1"></i>Subir Archivo
                                        </button>
                                    </div>
                                </form>
                                '; endif; $content .= '
                            </div>
                        </div>
                        '; endif; $content .= '
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-primary text-white">
                                <h5 class="card-title mb-0"><i class="bi bi-gear me-2"></i>Acciones</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    '; 
                                    // Botón de descarga si existe archivo
                                    if (getArrayValue($documento, 'Ruta_Archivo') && file_exists(getArrayValue($documento, 'Ruta_Archivo'))) {
                                        $content .= '<a href="index.php?pagina=descargar_documento&id=' . getArrayValue($documento, 'ID_Documento') . '" class="btn btn-outline-success">
                                            <i class="bi bi-download me-2"></i>Descargar Documento
                                        </a>';
                                    } else {
                                        $content .= '<button class="btn btn-outline-secondary" disabled>
                                            <i class="bi bi-download me-2"></i>Sin Archivo Adjunto
                                        </button>';
                                    }
                                    $content .= '
                                    <button class="btn btn-outline-success" onclick="compartirDocumento(' . getArrayValue($documento, 'ID_Documento') . ')">
                                        <i class="bi bi-share me-2"></i>Compartir
                                    </button>';
                                    
                                    if ($es_administrador) {
                                        $content .= '<a href="index.php?pagina=asignar_documento&id=' . getArrayValue($documento, 'ID_Documento') . '" class="btn btn-outline-info">
                                            <i class="bi bi-person-plus me-2"></i>Asignar Analista
                                        </a>';
                                        
                                        // Verificar si el documento está asignado para mostrar el botón de seguimiento
                                        if ($asignacion && isset($asignacion['ID_Asignacion'])) {
                                            $content .= '<a href="index.php?pagina=seguimiento&id=' . getArrayValue($asignacion, 'ID_Asignacion') . '" class="btn btn-outline-success">
                                                <i class="bi bi-activity me-2"></i>Ver Seguimiento
                                            </a>';
                                        }
                                    }
                                    
                                $content .= '
                                </div>
                            </div>
                        </div>
                        
                        <div class="card shadow-sm">
                            <div class="card-header bg-light">
                                <h5 class="card-title mb-0"><i class="bi bi-clock-history me-2 text-secondary"></i>Historial</h5>
                            </div>
                            <div class="card-body">
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item">
                                        <small class="text-muted">
                                            <i class="bi bi-plus-circle me-1"></i> Creado: ' . formatDateTime(getArrayValue($documento, 'Fecha_Recepcion')) . '
                                        </small>
                                    </li>
                                    '; if (isset($documento['Fecha_Modificacion'])): $content .= '
                                    <li class="list-group-item">
                                        <small class="text-muted">
                                            <i class="bi bi-pencil-square me-1"></i> Última modificación: ' . formatDateTime(getArrayValue($documento, 'Fecha_Modificacion')) . '
                                        </small>
                                    </li>
                                    '; endif; $content .= '
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            function eliminarDocumento(id) {
                if (id > 0 && confirm("¿Está seguro de eliminar este documento? Esta acción eliminará también todas las asignaciones, evidencias y seguimientos relacionados. Esta acción no se puede deshacer.")) {
                    var form = document.createElement("form");
                    form.method = "POST";
                    form.action = "index.php?pagina=documentos";
                    form.innerHTML = \'<input type="hidden" name="id_documento" value="\' + id + \'">\' +
                                    \'<input type="hidden" name="eliminar_documento" value="1">\';
                    document.body.appendChild(form);
                    form.submit();
                }
            }
            
            function compartirDocumento(id) {
                if (id > 0) {
                    alert("Compartiendo documento #" + id + ". En una implementación real, aquí se mostrarían opciones para compartir.");
                }
            }
            
            function mostrarFormReemplazo() {
                document.getElementById(\'formReemplazo\').style.display = \'block\';
            }
            
            function ocultarFormReemplazo() {
                document.getElementById(\'formReemplazo\').style.display = \'none\';
            }
        </script>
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