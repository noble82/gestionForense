<?php
// view/documentos_view.php

// Verificar que los datos existan y asignar valores por defecto
$documentos = isset($data['documentos']) ? $data['documentos'] : [];
$clasificaciones = isset($data['clasificaciones']) ? $data['clasificaciones'] : [];
$analistas = isset($data['analistas']) ? $data['analistas'] : [];
$es_admin = isset($data['es_administrador']) ? $data['es_administrador'] : false;
$es_analista = isset($data['es_analista']) ? $data['es_analista'] : false;
$id_analista_actual = $_SESSION['usuario']['ID_Analista'] ?? 0; // ✅ Obtenido de sesión
$model = isset($data['model']) ? $data['model'] : null;
$filtros = isset($data['filtros']) ? $data['filtros'] : ['estado' => '', 'analista' => '', 'clasificacion' => ''];

// Funciones auxiliares (mantenidas)
function sanitizeValue($value) { return isset($value) ? htmlspecialchars($value) : ''; }
function formatDate($date) { return $date ? date("d/m/Y", strtotime($date)) : 'N/A'; }
function formatDateTime($date) { return $date ? date("d/m/Y H:i", strtotime($date)) : 'N/A'; }
function getArrayValue($array, $key, $default = '') { return isset($array[$key]) ? $array[$key] : $default; }

// ✅ NUEVO: Función para verificar si el analista está asignado al documento
function esAnalistaAsignado($doc, $id_analista_actual) {
    // Si ya tienes ID_Analista en el resultado, úsalo
    if (isset($doc['ID_Analista']) && $doc['ID_Analista'] == $id_analista_actual) {
        return true;
    }
    // Si no, asumimos que solo administradores ven todos los docs
    return false;
}

$content = '
    <!-- Alertas flotantes -->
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

    <div class="workspace">
        <div class="container-fluid">
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php?pagina=dashboard"><i class="bi bi-house-door me-1"></i>Inicio</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><i class="bi bi-files me-1"></i>Documentos</li>
                </ol>
            </nav>
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="bi bi-files me-2 text-primary"></i>Gestión de Documentos</h2>
                    '; if ($es_analista): $content .= '
                    <p class="text-muted mb-0">Documentos asignados a usted • Total: ' . count($documentos) . ' documentos</p>
                    '; else: $content .= '
                    <p class="text-muted mb-0">Lista y administración de documentos • Total: ' . count($documentos) . ' documentos</p>
                    '; endif; $content .= '
                </div>
                '; if ($es_admin): $content .= '
                <button class="btn btn-primary btn-lg" data-bs-toggle="modal" data-bs-target="#nuevoDocumentoModal">
                    <i class="bi bi-plus-circle me-2"></i>Nuevo Documento
                </button>
                '; endif; $content .= '
            </div>
            
            '; if (!$es_analista): $content .= '
            <!-- Panel de filtros -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h5 class="card-title mb-0"><i class="bi bi-funnel me-2 text-secondary"></i>Filtros de Búsqueda</h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3" id="formFiltros">
                        <input type="hidden" name="pagina" value="documentos">
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Estado</label>
                            <select name="estado" class="form-control form-select">
                                <option value="">Todos los estados</option>
                                <option value="Pendiente"' . (getArrayValue($filtros, "estado") == "Pendiente" ? " selected" : "") . '>Pendiente</option>
                                <option value="En Proceso"' . (getArrayValue($filtros, "estado") == "En Proceso" ? " selected" : "") . '>En Proceso</option>
                                <option value="Completado"' . (getArrayValue($filtros, "estado") == "Completado" ? " selected" : "") . '>Completado</option>
                                <option value="Rechazado"' . (getArrayValue($filtros, "estado") == "Rechazado" ? " selected" : "") . '>Rechazado</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Clasificación</label>
                            <select name="clasificacion" class="form-control form-select">
                                <option value="">Todas las clasificaciones</option>';
                                
                                foreach ($clasificaciones as $clas) {
                                    $clas_id = getArrayValue($clas, "ID_Clasificacion");
                                    $clas_nombre = getArrayValue($clas, "Nombre_Clasificacion");
                                    if ($clas_id && $clas_nombre) {
                                        $selected = (getArrayValue($filtros, "clasificacion") == $clas_id) ? " selected" : "";
                                        $content .= '<option value="' . $clas_id . '"' . $selected . '>' . sanitizeValue($clas_nombre) . '</option>';
                                    }
                                }
                                
                            $content .= '</select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Analista</label>
                            <select name="analista" class="form-control form-select">
                                <option value="">Todos los analistas</option>';
                                
                                foreach ($analistas as $analista) {
                                    $analista_id = getArrayValue($analista, "ID_Analista");
                                    $nombre = getArrayValue($analista, "Nombre");
                                    $apellido = getArrayValue($analista, "Apellido");
                                    if ($analista_id && $nombre && $apellido) {
                                        $selected = (getArrayValue($filtros, "analista") == $analista_id) ? " selected" : "";
                                        $content .= '<option value="' . $analista_id . '"' . $selected . '>' . sanitizeValue($nombre . " " . $apellido) . '</option>';
                                    }
                                }
                                
                            $content .= '</select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <div class="btn-group w-100" role="group">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-search me-1"></i>Buscar
                                </button>
                                <a href="index.php?pagina=documentos" class="btn btn-outline-secondary">
                                    <i class="bi bi-x-circle me-1"></i>Limpiar
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            '; endif; $content .= '
            
            <!-- Tabla de documentos -->
            <div class="card shadow-sm">
                <div class="card-header bg-white border-bottom">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0"><i class="bi bi-list me-2 text-secondary"></i>Listado de Documentos</h5>
                        <span class="badge bg-primary rounded-pill">' . count($documentos) . '</span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-documentos table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th class="text-center" style="width: 5%;">ID</th>
                                    <th style="width: 25%;"><i class="bi bi-chat-text me-1"></i> Asunto</th>
                                    <th style="width: 15%;"><i class="bi bi-person me-1"></i> Remitente</th>
                                    <th style="width: 12%;"><i class="bi bi-calendar me-1"></i> Fecha</th>
                                    <th style="width: 15%;"><i class="bi bi-folder me-1"></i> Clasificación</th>
                                    <th style="width: 12%;"><i class="bi bi-flag me-1"></i> Estado</th>
                                    <th style="width: 16%;"><i class="bi bi-gear me-1"></i> Acciones</th>
                                </tr>
                            </thead>
                            <tbody>';
                            
                            if (empty($documentos)) {
                                $content .= '
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <i class="bi bi-file-earmark-x text-muted" style="font-size: 3rem;"></i>
                                        <div class="mt-3">
                                            <h5 class="text-muted">No se encontraron documentos</h5>
                                            ' . ($es_analista 
                                                ? '<p class="text-muted mb-0">No tiene documentos asignados en este momento</p>'
                                                : '<p class="text-muted mb-0">Intente ajustar los filtros de búsqueda</p>'
                                            ) . '
                                        </div>
                                    </td>
                                </tr>';
                            } else {
                                foreach ($documentos as $doc) {
                                    if (!is_array($doc)) continue;
                                    
                                    $doc_id = getArrayValue($doc, "ID_Documento");
                                    $asunto = getArrayValue($doc, "Asunto");
                                    $remitente = getArrayValue($doc, "Remitente");
                                    $fecha_recepcion = getArrayValue($doc, "Fecha_Recepcion");
                                    $tipo_documento = getArrayValue($doc, "Tipo_Documento");
                                    $nombre_clasificacion = getArrayValue($doc, "Nombre_Clasificacion");
                                    $estado_actual = getArrayValue($doc, "Estado", "Pendiente");
                                    
                                    // ✅ Determinar si el usuario puede editar el estado
                                    $puede_editar_estado = $es_admin;
                                    if (!$puede_editar_estado && $es_analista) {
                                        // Si el documento tiene ID_Analista y coincide con el actual
                                        if (isset($doc['ID_Analista']) && $doc['ID_Analista'] == $id_analista_actual) {
                                            $puede_editar_estado = true;
                                        }
                                        // O si lo puedes determinar desde asignación (mejor)
                                        // Ej: si usas modelo para verificar asignación, descomenta:
                                        /*
                                        if ($model && $model->esAsignadoA($doc_id, $id_analista_actual)) {
                                            $puede_editar_estado = true;
                                        }
                                        */
                                    }

                                    $content .= '
                                    <tr>
                                        <td class="text-center align-middle">
                                            <span class="badge bg-secondary">' . sanitizeValue($doc_id) . '</span>
                                        </td>
                                        <td class="align-middle">
                                            <a href="index.php?pagina=ver_documento&id=' . $doc_id . '" class="text-decoration-none fw-medium">
                                                ' . sanitizeValue(substr($asunto, 0, 50)) . (strlen($asunto) > 50 ? '...' : '') . '
                                            </a>
                                            <div class="small text-muted mt-1">
                                                <i class="bi bi-hash me-1"></i>' . sanitizeValue($tipo_documento) . '
                                            </div>
                                        </td>
                                        <td class="align-middle">
                                            ' . sanitizeValue($remitente) . '
                                        </td>
                                        <td class="align-middle">
                                            <span class="badge bg-info-subtle text-info">
                                                ' . formatDate($fecha_recepcion) . '
                                            </span>
                                        </td>
                                        <td class="align-middle">
                                            <span class="badge bg-primary-subtle text-primary">
                                                ' . sanitizeValue($nombre_clasificacion ?? "Sin clasificación") . '
                                            </span>
                                        </td>
                                        <td class="align-middle">
                                            <!-- ✅ ✅ ✅ Dropdown para cambiar estado ✅ ✅ ✅ -->
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="id_documento" value="' . $doc_id . '">
                                                <select name="estado" class="form-select form-select-sm estado-select" 
                                                        style="width: auto; display: inline-block; font-size: 0.85rem;" 
                                                        onchange="this.form.submit()" 
                                                        ' . (!$puede_editar_estado ? 'disabled title="Solo el analista asignado o admin puede cambiar el estado"' : 'title="Cambiar estado"') . '>
                                                    <option value="Pendiente" ' . ($estado_actual == 'Pendiente' ? 'selected' : '') . '>Pendiente</option>
                                                    <option value="En Proceso" ' . ($estado_actual == 'En Proceso' ? 'selected' : '') . '>En Proceso</option>
                                                    <option value="Completado" ' . ($estado_actual == 'Completado' ? 'selected' : '') . '>Completado</option>
                                                    <option value="Rechazado" ' . ($estado_actual == 'Rechazado' ? 'selected' : '') . '>Rechazado</option>
                                                </select>
                                                <button type="submit" name="actualizar_estado" class="d-none"></button>
                                            </form>
                                        </td>
                                        <td class="align-middle">
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="index.php?pagina=ver_documento&id=' . $doc_id . '" class="btn btn-sm btn-outline-primary" title="Ver detalles">
                                                    <i class="bi bi-eye"></i>
                                                </a>';
                                                
                                                if ($es_admin) {
                                                    $content .= '<a href="index.php?pagina=editar_documento&id=' . $doc_id . '" class="btn btn-sm btn-outline-warning" title="Editar">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>';
                                                }
                                                
                                                if ($es_admin) {
                                                    $content .= '<a href="index.php?pagina=asignar_documento&id=' . $doc_id . '" class="btn btn-sm btn-outline-info" title="Asignar analista">
                                                        <i class="bi bi-person-plus"></i>
                                                    </a>';
                                                }
                                                
                                                // Solo mostrar seguimiento si está asignado
                                                if (isset($doc['ID_Analista']) && $doc['ID_Analista']) {
                                                    $content .= '<a href="index.php?pagina=seguimiento&id=' . $doc['ID_Asignacion'] . '" class="btn btn-sm btn-outline-success" title="Seguimiento">
                                                        <i class="bi bi-activity"></i>
                                                    </a>';
                                                }
                                                
                                                if ($es_admin) {
                                                    $content .= '<button class="btn btn-sm btn-outline-danger" 
                                                        onclick="eliminarDocumento(' . $doc_id . ')" title="Eliminar">
                                                        <i class="bi bi-trash"></i>
                                                    </button>';
                                                }
                                                
                                            $content .= '</div>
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
    </div>

    '; if ($es_admin): $content .= '
    <!-- Modal Nuevo Documento -->
    <div class="modal fade" id="nuevoDocumentoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-file-earmark-plus me-2"></i>Nuevo Documento</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Fecha de Recepción <span class="text-danger">*</span></label>
                                <input type="date" name="Fecha_Recepcion" class="form-control" required value="' . date('Y-m-d') . '">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Tipo de Documento <span class="text-danger">*</span></label>
                                <select name="Tipo_Documento" class="form-control form-select" required>
                                    <option value="">Seleccionar...</option>
                                    <option value="Oficio">Oficio</option>
                                    <option value="Informe">Informe</option>
                                    <option value="Memorando">Memorando</option>
                                    <option value="Dirección funcional">Dirección funcional</option>
                                    <option value="Carta">Carta</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Remitente <span class="text-danger">*</span></label>
                            <input type="text" name="Remitente" class="form-control" placeholder="Nombre del remitente" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Asunto <span class="text-danger">*</span></label>
                            <input type="text" name="Asunto" class="form-control" placeholder="Asunto del documento" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Número de Oficio</label>
                                <input type="text" name="oficio" class="form-control" placeholder="Número de oficio">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Documento Fiscal</label>
                                <input type="text" name="df" class="form-control" placeholder="Documento fiscal">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Firma</label>
                            <input type="text" name="firma" class="form-control" placeholder="Nombre de quien firma">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Clasificación</label>
                                <select name="ID_Clasificacion" class="form-control form-select">
                                    <option value="">Sin clasificación</option>';
                                    
                                    foreach ($clasificaciones as $clas) {
                                        $clas_id = getArrayValue($clas, "ID_Clasificacion");
                                        $clas_nombre = getArrayValue($clas, "Nombre_Clasificacion");
                                        if ($clas_id && $clas_nombre) {
                                            $content .= '<option value="' . $clas_id . '">' . sanitizeValue($clas_nombre) . '</option>';
                                        }
                                    }
                                    
                                $content .= '</select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Estado <span class="text-danger">*</span></label>
                                <select name="Estado" class="form-control form-select" required>
                                    <option value="Pendiente">Pendiente</option>
                                    <option value="En Proceso">En Proceso</option>
                                    <option value="Completado">Completado</option>
                                    <option value="Rechazado">Rechazado</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Descripción</label>
                            <textarea name="Descripcion" class="form-control" rows="3" placeholder="Descripción adicional del documento"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle me-1"></i>Cancelar
                        </button>
                        <button type="submit" name="guardar_documento" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>Guardar Documento
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    '; endif; $content .= '

    <script>
        '; if ($es_admin): $content .= '
        function eliminarDocumento(id) {
            if (id > 0 && confirm("¿Está seguro de eliminar este documento? Esta acción eliminará también todas las asignaciones, evidencias y seguimientos relacionados. Esta acción no se puede deshacer.")) {
                const form = document.createElement("form");
                form.method = "POST";
                form.innerHTML = `<input type="hidden" name="id_documento" value="${id}">
                                 <input type="hidden" name="eliminar_documento" value="1">`;
                document.body.appendChild(form);
                form.submit();
            }
        }
        '; endif; $content .= '
        
        // Confirmar cambio de estado (opcional)
        document.querySelectorAll(".estado-select").forEach(select => {
            select.addEventListener("change", function(e) {
                const estadoAnterior = this.dataset.anterior || this.value;
                const nuevoEstado = this.value;
                
                // Evitar confirmación si no hay cambio
                if (estadoAnterior === nuevoEstado) return;
                
                // Solo confirmar si es un cambio significativo
                const cambiosCriticos = ["Pendiente", "Rechazado"];
                if (cambiosCriticos.includes(nuevoEstado) && !confirm(`¿Está seguro de cambiar el estado a "${nuevoEstado}"?`)) {
                    this.value = estadoAnterior;
                    return;
                }
                
                this.dataset.anterior = nuevoEstado;
            });
        });
        
        // Auto ocultar alertas después de 5 segundos
        setTimeout(function() {
            document.querySelectorAll(".alert-fixed").forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
    
    <style>
        .estado-select {
            padding: 0.25rem 0.5rem !important;
            border-radius: 4px;
            min-width: 110px;
        }
        
        .estado-select option {
            padding: 2px 8px;
        }
        
        .estado-select:disabled {
            background-color: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
        }
        
        .status-badge {
            padding: 0.35em 0.65em;
            border-radius: 0.375rem;
            font-size: 0.75em;
            font-weight: 500;
            display: inline-block;
        }
        
        .status-pendiente, .bg-warning-subtle { background-color: #fff3cd; color: #856404; }
        .status-en-proceso, .bg-info-subtle { background-color: #cce5ff; color: #004085; }
        .status-completado, .bg-success-subtle { background-color: #d4edda; color: #155724; }
        .status-rechazado, .bg-danger-subtle { background-color: #f8d7da; color: #721c24; }
        
        .alert-fixed {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15);
        }
        
        .table-dark th {
            background-color: #2c3e50 !important;
            color: white;
        }
    </style>
';

include 'view/layout.php';
?>