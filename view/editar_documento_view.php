<?php
// view/editar_documento_view.php

// Verificar que los datos existan
$documento = isset($data['documento']) ? $data['documento'] : null;
$clasificaciones = isset($data['clasificaciones']) ? $data['clasificaciones'] : [];
$es_administrador = isset($data['es_administrador']) ? $data['es_administrador'] : false;

// Función para sanitizar valores
function sanitizeValue($value) {
    return isset($value) ? htmlspecialchars($value) : '';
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
                        <li class="breadcrumb-item active" aria-current="page"><i class="bi bi-pencil me-1"></i>Editar</li>
                    </ol>
                </nav>
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="bi bi-pencil-square me-2 text-primary"></i>Editar Documento #' . getArrayValue($documento, 'ID_Documento') . '</h2>
                        <p class="text-muted mb-0">Modifique la información del documento</p>
                    </div>
                </div>
                
                <!-- Alertas -->
                '; if (isset($_SESSION["mensaje"])): $content .= '
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i>' . sanitizeValue($_SESSION["mensaje"]) . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                '; unset($_SESSION["mensaje"]); endif; $content .= '
                
                '; if (isset($_SESSION["error"])): $content .= '
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i>' . sanitizeValue($_SESSION["error"]) . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                '; unset($_SESSION["error"]); endif; $content .= '
                
                <div class="row">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-primary text-white">
                                <h5 class="card-title mb-0"><i class="bi bi-file-earmark-text me-2"></i>Información del Documento</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="formEditarDocumento">
                                    <input type="hidden" name="ID_Documento" value="' . getArrayValue($documento, 'ID_Documento') . '">
                                    <input type="hidden" name="actualizar_documento" value="1">
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">Fecha de Recepción <span class="text-danger">*</span></label>
                                            <input type="date" name="Fecha_Recepcion" class="form-control" value="' . getArrayValue($documento, 'Fecha_Recepcion') . '" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">Tipo de Documento <span class="text-danger">*</span></label>
                                            <select name="Tipo_Documento" class="form-control form-select" required>
                                                <option value="">Seleccionar...</option>
                                                <option value="Oficio"' . (getArrayValue($documento, 'Tipo_Documento') == 'Oficio' ? ' selected' : '') . '>Oficio</option>
                                                <option value="Informe"' . (getArrayValue($documento, 'Tipo_Documento') == 'Informe' ? ' selected' : '') . '>Informe</option>
                                                <option value="Memorando"' . (getArrayValue($documento, 'Tipo_Documento') == 'Memorando' ? ' selected' : '') . '>Memorando</option>
                                                <option value="Dirección funcional"' . (getArrayValue($documento, 'Tipo_Documento') == 'Dirección funcional' ? ' selected' : '') . '>Dirección funcional</option>
                                                <option value="Carta"' . (getArrayValue($documento, 'Tipo_Documento') == 'Carta' ? ' selected' : '') . '>Carta</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Remitente <span class="text-danger">*</span></label>
                                        <input type="text" name="Remitente" class="form-control" value="' . sanitizeValue(getArrayValue($documento, 'Remitente')) . '" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Asunto <span class="text-danger">*</span></label>
                                        <input type="text" name="Asunto" class="form-control" value="' . sanitizeValue(getArrayValue($documento, 'Asunto')) . '" required>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">Número de Oficio</label>
                                            <input type="text" name="oficio" class="form-control" value="' . sanitizeValue(getArrayValue($documento, 'oficio')) . '">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">Documento Fiscal</label>
                                            <input type="text" name="df" class="form-control" value="' . sanitizeValue(getArrayValue($documento, 'df')) . '">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Firma</label>
                                        <input type="text" name="firma" class="form-control" value="' . sanitizeValue(getArrayValue($documento, 'firma')) . '">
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
                                                        $selected = (getArrayValue($documento, 'ID_Clasificacion') == $clas_id) ? " selected" : "";
                                                        $content .= '<option value="' . $clas_id . '"' . $selected . '>' . sanitizeValue($clas_nombre) . '</option>';
                                                    }
                                                }
                                                
                                            $content .= '
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">Estado <span class="text-danger">*</span></label>
                                            <select name="Estado" class="form-control form-select" required>
                                                <option value="Pendiente"' . (getArrayValue($documento, 'Estado') == 'Pendiente' ? ' selected' : '') . '>Pendiente</option>
                                                <option value="En Proceso"' . (getArrayValue($documento, 'Estado') == 'En Proceso' ? ' selected' : '') . '>En Proceso</option>
                                                <option value="Finalizado"' . (getArrayValue($documento, 'Estado') == 'Finalizado' ? ' selected' : '') . '>Finalizado</option>
                                                <option value="Marginado"' . (getArrayValue($documento, 'Estado') == 'Marginado' ? ' selected' : '') . '>Marginado</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Descripción</label>
                                        <textarea name="Descripcion" class="form-control" rows="4">' . sanitizeValue(getArrayValue($documento, 'Descripcion')) . '</textarea>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between mt-4">
                                        <a href="index.php?pagina=ver_documento&id=' . getArrayValue($documento, 'ID_Documento') . '" class="btn btn-secondary">
                                            <i class="bi bi-x-circle me-1"></i>Cancelar
                                        </a>
                                        <button type="submit" class="btn btn-primary" name="actualizar_documento" value="1">
                                            <i class="bi bi-save me-1"></i>Guardar Cambios
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <script>
            // Validación adicional del formulario antes de enviar
            document.getElementById("formEditarDocumento").addEventListener("submit", function(e) {
                var fechaRecepcion = this.querySelector("input[name=\'Fecha_Recepcion\']").value;
                var tipoDocumento = this.querySelector("select[name=\'Tipo_Documento\']").value;
                var remitente = this.querySelector("input[name=\'Remitente\']").value;
                var asunto = this.querySelector("input[name=\'Asunto\']").value;
                var estado = this.querySelector("select[name=\'Estado\']").value;
                
                if (!fechaRecepcion || !tipoDocumento || !remitente || !asunto || !estado) {
                    e.preventDefault();
                    alert("Por favor, complete todos los campos requeridos.");
                    return false;
                }
            });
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