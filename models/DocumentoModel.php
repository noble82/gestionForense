<?php
// models/DocumentoModel.php

class DocumentoModel {
    private $conn;

    public function __construct($db_connection) {
        $this->conn = $db_connection;
    }

    public function getDocumentos($estado = null, $analista = null, $clasificacion = null, $orden = 'd.Fecha_Recepcion DESC') {
        try {
            // ✅ JOIN con clasificacion + filtro por asignacion (no por d.ID_Analista)
            $sql = "
                SELECT 
                    d.*,
                    c.Nombre_Clasificacion
                FROM documento d 
                LEFT JOIN clasificacion c ON d.ID_Clasificacion = c.ID_Clasificacion 
                WHERE 1=1
            ";
            
            $params = [];

            if ($estado && in_array($estado, ['Pendiente', 'En Proceso', 'Completado', 'Rechazado'])) {
                $sql .= " AND d.Estado = ?";
                $params[] = $estado;
            }

            // ✅ ✅ ✅ CORRECCIÓN CLAVE: filtrar por asignación, no por documento.ID_Analista
            if ($analista) {
                $sql .= " AND EXISTS (
                    SELECT 1 FROM asignacion a 
                    WHERE a.ID_Documento = d.ID_Documento 
                    AND a.ID_Analista = ?
                )";
                $params[] = $analista;
            }

            if ($clasificacion) {
                $sql .= " AND d.ID_Clasificacion = ?";
                $params[] = $clasificacion;
            }

            // Asegurar que la tabla alias 'd' esté en el ORDER BY
            $sql .= " ORDER BY " . preg_replace('/^(d\.)/', '', $orden) . " " . (preg_match('/(ASC|DESC)$/i', $orden) ? '' : 'DESC');

            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en getDocumentos: " . $e->getMessage());
            return [];
        }
    }

    // ... resto del modelo (sin cambios necesarios) ...
    // getClasificaciones(), getAnalistas(), guardarDocumento(), etc.

    // ✅ Añade este método útil para verificar asignación (opcional)
    public function esAsignadoA($id_documento, $id_analista) {
        try {
            $stmt = $this->conn->prepare("
                SELECT 1 FROM asignacion 
                WHERE ID_Documento = ? AND ID_Analista = ?
            ");
            $stmt->execute([$id_documento, $id_analista]);
            return $stmt->fetchColumn() !== false;
        } catch (Exception $e) {
            error_log("Error en esAsignadoA: " . $e->getMessage());
            return false;
        }
    }

    // El resto del modelo se mantiene igual (getClasificaciones, guardarDocumento, etc.)
    public function getClasificaciones() {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM clasificacion ORDER BY Nombre_Clasificacion");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en getClasificaciones: " . $e->getMessage());
            return [];
        }
    }

    public function getAnalistas() {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM analista ORDER BY Nombre, Apellido");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en getAnalistas: " . $e->getMessage());
            return [];
        }
    }

    public function guardarDocumento($data) {
        try {
            $stmt = $this->conn->prepare("INSERT INTO documento (Fecha_Recepcion, Tipo_Documento, Remitente, Asunto, Descripcion, Estado, ID_Clasificacion, oficio, df, firma) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            return $stmt->execute([
                $data['Fecha_Recepcion'] ?? null,
                $data['Tipo_Documento'] ?? '',
                $data['Remitente'] ?? '',
                $data['Asunto'] ?? '',
                $data['Descripcion'] ?? '',
                $data['Estado'] ?? 'Pendiente',
                $data['ID_Clasificacion'] ?? null,
                $data['oficio'] ?? '',
                $data['df'] ?? '',
                $data['firma'] ?? ''
            ]);
        } catch (Exception $e) {
            error_log("Error en guardarDocumento: " . $e->getMessage());
            return false;
        }
    }

    public function eliminarDocumento($id_documento) {
        try {
            $this->conn->beginTransaction();
            
            $stmt = $this->conn->prepare("SELECT ID_Asignacion FROM asignacion WHERE ID_Documento = ?");
            $stmt->execute([$id_documento]);
            $asignaciones = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (!empty($asignaciones)) {
                $placeholders = str_repeat('?,', count($asignaciones) - 1) . '?';
                $stmt = $this->conn->prepare("DELETE FROM seguimiento_asignacion WHERE ID_Asignacion IN ($placeholders)");
                $stmt->execute($asignaciones);
            }
            
            $stmt = $this->conn->prepare("DELETE FROM asignacion WHERE ID_Documento = ?");
            $stmt->execute([$id_documento]);
            
            $stmt = $this->conn->prepare("DELETE FROM evidencia WHERE ID_Documento = ?");
            $stmt->execute([$id_documento]);
            
            $stmt = $this->conn->prepare("DELETE FROM documento WHERE ID_Documento = ?");
            $stmt->execute([$id_documento]);
            
            $this->conn->commit();
            return true;
        } catch (PDOException $e) {
            $this->conn->rollback();
            error_log("Error en eliminarDocumento: " . $e->getMessage());
            return false;
        }
    }

    public function getAsignacionDocumento($id_documento) {
        try {
            $stmt = $this->conn->prepare("SELECT a.*, CONCAT(an.Nombre, ' ', an.Apellido) AS Analista FROM asignacion a JOIN analista an ON a.ID_Analista = an.ID_Analista WHERE a.ID_Documento = ?");
            $stmt->execute([$id_documento]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en getAsignacionDocumento: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Subir archivo a un documento
     */
    public function subirArchivoDocumento($id_documento, $archivo) {
        try {
            if (!isset($archivo) || !is_array($archivo) || $archivo['error'] !== UPLOAD_ERR_OK) {
                return ['exito' => false, 'mensaje' => 'Archivo no válido'];
            }
            
            $directorio_uploads = dirname(__DIR__) . '/uploads/documentos/';
            if (!file_exists($directorio_uploads)) {
                mkdir($directorio_uploads, 0777, true);
            }
            
            $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
            $nombre_unico = 'doc_' . $id_documento . '_' . time() . '_' . uniqid() . '.' . $extension;
            $ruta_completa = $directorio_uploads . $nombre_unico;
            
            if (move_uploaded_file($archivo['tmp_name'], $ruta_completa)) {
                $stmt = $this->conn->prepare("UPDATE documento SET Ruta_Archivo = ?, Nombre_Archivo = ?, Tamano_Archivo = ?, Tipo_Archivo = ? WHERE ID_Documento = ?");
                $resultado = $stmt->execute([
                    $ruta_completa,
                    $archivo['name'],
                    $archivo['size'],
                    $archivo['type'],
                    $id_documento
                ]);
                
                if ($resultado) {
                    return [
                        'exito' => true, 
                        'mensaje' => 'Archivo subido correctamente',
                        'ruta_archivo' => $ruta_completa,
                        'nombre_original' => $archivo['name']
                    ];
                } else {
                    if (file_exists($ruta_completa)) {
                        unlink($ruta_completa);
                    }
                    return ['exito' => false, 'mensaje' => 'Error al actualizar la base de datos'];
                }
            } else {
                return ['exito' => false, 'mensaje' => 'Error al mover el archivo'];
            }
            
        } catch (Exception $e) {
            error_log("Error en subirArchivoDocumento: " . $e->getMessage());
            return ['exito' => false, 'mensaje' => 'Error: ' . $e->getMessage()];
        }
    }

    public function obtenerArchivoDocumento($id_documento) {
        try {
            $stmt = $this->conn->prepare("SELECT Ruta_Archivo, Nombre_Archivo, Tamano_Archivo, Tipo_Archivo FROM documento WHERE ID_Documento = ? AND Ruta_Archivo IS NOT NULL");
            $stmt->execute([$id_documento]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en obtenerArchivoDocumento: " . $e->getMessage());
            return false;
        }
    }
    
    public function getDocumentoById($id) {
        try {
            $stmt = $this->conn->prepare("SELECT d.*, c.Nombre_Clasificacion FROM documento d LEFT JOIN clasificacion c ON d.ID_Clasificacion = c.ID_Clasificacion WHERE d.ID_Documento = ?");
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en getDocumentoById: " . $e->getMessage());
            return false;
        }
    }
    
    public function actualizarDocumento($id, $data) {
        try {
            $stmt = $this->conn->prepare("UPDATE documento SET Fecha_Recepcion = ?, Tipo_Documento = ?, Remitente = ?, Asunto = ?, Descripcion = ?, Estado = ?, ID_Clasificacion = ?, oficio = ?, df = ?, firma = ? WHERE ID_Documento = ?");
            return $stmt->execute([
                $data['Fecha_Recepcion'] ?? null,
                $data['Tipo_Documento'] ?? '',
                $data['Remitente'] ?? '',
                $data['Asunto'] ?? '',
                $data['Descripcion'] ?? '',
                $data['Estado'] ?? 'Pendiente',
                $data['ID_Clasificacion'] ?? null,
                $data['oficio'] ?? '',
                $data['df'] ?? '',
                $data['firma'] ?? '',
                $id
            ]);
        } catch (Exception $e) {
            error_log("Error en actualizarDocumento: " . $e->getMessage());
            return false;
        }
    }

    // En models/DocumentoModel.php
    public function getSeguimientoDocumento($id_documento) {
        try {
            $sql = "
                SELECT 
                    s.ID_Seguimiento,
                    s.Fecha_Seguimiento,
                    s.Estado AS Estado_Seguimiento,
                    s.Observaciones,
                    a.ID_Asignacion,
                    CONCAT(an.Nombre, ' ', an.Apellido) AS Analista
                FROM seguimiento_asignacion s
                INNER JOIN asignacion a ON s.ID_Asignacion = a.ID_Asignacion
                INNER JOIN analista an ON a.ID_Analista = an.ID_Analista
                WHERE a.ID_Documento = ?
                ORDER BY s.Fecha_Seguimiento DESC
                LIMIT 1
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$id_documento]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en getSeguimientoDocumento: " . $e->getMessage());
            return null;
        }
    }
    
    public function getConteoEstados() {
        try {
            $stmt = $this->conn->prepare("SELECT Estado, COUNT(*) as cantidad FROM documento GROUP BY Estado");
            $stmt->execute();
            $estados = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $conteo_estados = [
                'Pendiente' => 0,
                'En Proceso' => 0,
                'Completado' => 0, // ✅ Ajustado a tus estados reales
                'Rechazado' => 0
            ];
            
            foreach ($estados as $estado) {
                if (isset($conteo_estados[$estado['Estado']])) {
                    $conteo_estados[$estado['Estado']] = (int)$estado['cantidad'];
                }
            }
            
            return $conteo_estados;
        } catch (Exception $e) {
            error_log("Error en getConteoEstados: " . $e->getMessage());
            return [
                'Pendiente' => 0,
                'En Proceso' => 0,
                'Completado' => 0,
                'Rechazado' => 0
            ];
        }
    }
}

?>