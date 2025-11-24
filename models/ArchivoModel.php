<?php
// models/ArchivoModel.php

class ArchivoModel {
    private $conn;
    private $directorio_base;

    public function __construct($db_connection) {
        $this->conn = $db_connection;
        $this->directorio_base = dirname(__DIR__) . '/uploads/documentos/';
        
        // Crear directorio si no existe
        if (!file_exists($this->directorio_base)) {
            mkdir($this->directorio_base, 0777, true);
        }
    }

    /**
     * Subir y almacenar archivo de documento
     */
    public function subirArchivoDocumento($id_documento, $archivo, $id_usuario = null) {
        try {
            // Validar archivo
            $validacion = $this->validarArchivo($archivo);
            if (!$validacion['valido']) {
                throw new Exception($validacion['mensaje']);
            }

            // Generar nombre seguro para el sistema
            $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
            $nombre_sistema = $this->generarNombreSeguro($id_documento, $extension);
            $ruta_completa = $this->directorio_base . $nombre_sistema;

            // Mover archivo al directorio
            if (!move_uploaded_file($archivo['tmp_name'], $ruta_completa)) {
                throw new Exception("Error al mover el archivo al directorio de destino");
            }

            // Calcular hash para integridad
            $hash_archivo = hash_file('sha256', $ruta_completa);

            // Insertar registro en base de datos
            $stmt = $this->conn->prepare("
                INSERT INTO archivo_documento 
                (ID_Documento, Nombre_Original, Nombre_Sistema, Ruta_Archivo, Tipo_MIME, Tamano_Archivo, Hash_Archivo, Usuario_Subio) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $resultado = $stmt->execute([
                $id_documento,
                $archivo['name'],
                $nombre_sistema,
                $ruta_completa,
                $archivo['type'],
                $archivo['size'],
                $hash_archivo,
                $id_usuario
            ]);

            if ($resultado) {
                return [
                    'exito' => true,
                    'id_archivo' => $this->conn->lastInsertId(),
                    'nombre_original' => $archivo['name'],
                    'nombre_sistema' => $nombre_sistema,
                    'ruta' => $ruta_completa,
                    'hash' => $hash_archivo
                ];
            } else {
                // Eliminar archivo si falla la inserción
                unlink($ruta_completa);
                throw new Exception("Error al registrar el archivo en la base de datos");
            }

        } catch (Exception $e) {
            error_log("Error en subirArchivoDocumento: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => $e->getMessage()
            ];
        }
    }

    /**
     * Validar archivo antes de subir
     */
    private function validarArchivo($archivo) {
        // Verificar errores de subida
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            return ['valido' => false, 'mensaje' => $this->obtenerMensajeErrorSubida($archivo['error'])];
        }

        // Verificar tamaño máximo (10MB)
        $max_size = 10 * 1024 * 1024; // 10MB
        if ($archivo['size'] > $max_size) {
            return ['valido' => false, 'mensaje' => 'El archivo excede el tamaño máximo permitido (10MB)'];
        }

        // Verificar tipos MIME permitidos
        $tipos_permitidos = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'image/jpeg',
            'image/png',
            'image/gif',
            'text/plain'
        ];

        if (!in_array($archivo['type'], $tipos_permitidos)) {
            return ['valido' => false, 'mensaje' => 'Tipo de archivo no permitido'];
        }

        // Verificar extensión
        $extensiones_permitidas = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif', 'txt'];
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        
        if (!in_array($extension, $extensiones_permitidas)) {
            return ['valido' => false, 'mensaje' => 'Extensión de archivo no permitida'];
        }

        return ['valido' => true];
    }

    /**
     * Generar nombre seguro para el sistema de archivos
     */
    private function generarNombreSeguro($id_documento, $extension) {
        $timestamp = time();
        $random_string = bin2hex(random_bytes(8));
        return "doc_{$id_documento}_{$timestamp}_{$random_string}.{$extension}";
    }

    /**
     * Obtener mensaje de error de subida
     */
    private function obtenerMensajeErrorSubida($codigo_error) {
        switch ($codigo_error) {
            case UPLOAD_ERR_INI_SIZE:
                return 'El archivo excede el tamaño máximo permitido por la configuración del servidor';
            case UPLOAD_ERR_FORM_SIZE:
                return 'El archivo excede el tamaño máximo permitido por el formulario';
            case UPLOAD_ERR_PARTIAL:
                return 'El archivo fue subido parcialmente';
            case UPLOAD_ERR_NO_FILE:
                return 'No se seleccionó ningún archivo';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Falta el directorio temporal';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Error al escribir el archivo en el disco';
            case UPLOAD_ERR_EXTENSION:
                return 'Una extensión de PHP detuvo la subida del archivo';
            default:
                return 'Error desconocido al subir el archivo';
        }
    }

    /**
     * Obtener archivo de documento por ID
     */
    public function obtenerArchivoPorDocumento($id_documento) {
        try {
            $stmt = $this->conn->prepare("
                SELECT * FROM archivo_documento 
                WHERE ID_Documento = ? AND Estado = 'activo' 
                ORDER BY Fecha_Subida DESC 
                LIMIT 1
            ");
            $stmt->execute([$id_documento]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en obtenerArchivoPorDocumento: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Descargar archivo
     */
    public function descargarArchivo($id_archivo, $id_usuario = null) {
        try {
            // Obtener información del archivo
            $stmt = $this->conn->prepare("
                SELECT ad.*, d.Asunto as Asunto_Documento 
                FROM archivo_documento ad 
                JOIN documento d ON ad.ID_Documento = d.ID_Documento 
                WHERE ad.ID_Archivo = ? AND ad.Estado = 'activo'
            ");
            $stmt->execute([$id_archivo]);
            $archivo = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$archivo) {
                throw new Exception("Archivo no encontrado o no disponible");
            }

            // Verificar que el archivo físico exista
            if (!file_exists($archivo['Ruta_Archivo'])) {
                throw new Exception("El archivo físico no existe en el sistema");
            }

            // Verificar integridad del archivo
            $hash_actual = hash_file('sha256', $archivo['Ruta_Archivo']);
            if ($hash_actual !== $archivo['Hash_Archivo']) {
                throw new Exception("El archivo ha sido modificado o está corrupto");
            }

            // Registrar descarga (opcional)
            $this->registrarDescarga($id_archivo, $id_usuario);

            return [
                'exito' => true,
                'ruta_archivo' => $archivo['Ruta_Archivo'],
                'nombre_original' => $archivo['Nombre_Original'],
                'tipo_mime' => $archivo['Tipo_MIME'],
                'tamano' => $archivo['Tamano_Archivo']
            ];

        } catch (Exception $e) {
            error_log("Error en descargarArchivo: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => $e->getMessage()
            ];
        }
    }

    /**
     * Registrar descarga de archivo
     */
    private function registrarDescarga($id_archivo, $id_usuario = null) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO historial_descargas 
                (ID_Archivo, ID_Usuario, Fecha_Descarga) 
                VALUES (?, ?, NOW())
            ");
            $stmt->execute([$id_archivo, $id_usuario ?: ($_SESSION['usuario']['ID_Analista'] ?? null)]);
        } catch (Exception $e) {
            error_log("Error al registrar descarga: " . $e->getMessage());
        }
    }

    /**
     * Eliminar archivo (lógicamente)
     */
    public function eliminarArchivo($id_archivo) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE archivo_documento 
                SET Estado = 'eliminado' 
                WHERE ID_Archivo = ?
            ");
            return $stmt->execute([$id_archivo]);
        } catch (Exception $e) {
            error_log("Error en eliminarArchivo: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtener todos los archivos de un documento (historial)
     */
    public function obtenerHistorialArchivos($id_documento) {
        try {
            $stmt = $this->conn->prepare("
                SELECT ad.*, a.Nombre as Nombre_Usuario, a.Apellido as Apellido_Usuario
                FROM archivo_documento ad 
                LEFT JOIN analista a ON ad.Usuario_Subio = a.ID_Analista
                WHERE ad.ID_Documento = ? 
                ORDER BY ad.Fecha_Subida DESC
            ");
            $stmt->execute([$id_documento]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en obtenerHistorialArchivos: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Compartir documento
     */
    public function compartirDocumento($id_documento, $id_usuario_comparte, $tipo_compartir = 'enlace', $opciones = []) {
        try {
            $token = null;
            $fecha_expiracion = null;
            $contrasena = null;
            $permisos = json_encode([
                'lectura' => true,
                'descarga' => isset($opciones['descarga']) ? $opciones['descarga'] : true,
                'comentario' => isset($opciones['comentario']) ? $opciones['comentario'] : false
            ]);

            if ($tipo_compartir === 'enlace') {
                $token = bin2hex(random_bytes(16));
                $fecha_expiracion = isset($opciones['expiracion']) ? $opciones['expiracion'] : date('Y-m-d H:i:s', strtotime('+7 days'));
                
                if (isset($opciones['contrasena'])) {
                    $contrasena = password_hash($opciones['contrasena'], PASSWORD_DEFAULT);
                }
            }

            $stmt = $this->conn->prepare("
                INSERT INTO compartir_documento 
                (ID_Documento, ID_Usuario_Comparte, Tipo_Compartir, Token_Enlace, Fecha_Expiracion, Contraseña_Enlace, Permisos) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $resultado = $stmt->execute([
                $id_documento,
                $id_usuario_comparte,
                $tipo_compartir,
                $token,
                $fecha_expiracion,
                $contrasena,
                $permisos
            ]);

            if ($resultado) {
                return [
                    'exito' => true,
                    'token' => $token,
                    'url' => $token ? $this->generarUrlCompartir($token) : null,
                    'fecha_expiracion' => $fecha_expiracion
                ];
            } else {
                throw new Exception("Error al crear el enlace de compartición");
            }

        } catch (Exception $e) {
            error_log("Error en compartirDocumento: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => $e->getMessage()
            ];
        }
    }

    /**
     * Generar URL para compartir
     */
    private function generarUrlCompartir($token) {
        $base_url = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'];
        return $base_url . '?pagina=compartir_documento&token=' . $token;
    }

    /**
     * Verificar token de compartición
     */
    public function verificarTokenCompartir($token) {
        try {
            $stmt = $this->conn->prepare("
                SELECT cd.*, d.Asunto as Asunto_Documento, d.ID_Documento
                FROM compartir_documento cd
                JOIN documento d ON cd.ID_Documento = d.ID_Documento
                WHERE cd.Token_Enlace = ? 
                AND cd.Activo = 1 
                AND cd.Fecha_Expiracion > NOW()
            ");
            $stmt->execute([$token]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en verificarTokenCompartir: " . $e->getMessage());
            return false;
        }
    }
}
?>