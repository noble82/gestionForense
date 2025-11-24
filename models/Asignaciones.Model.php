<?php
// models/Asignaciones.Model.php

class AsignacionesModel {
    private $conn;

    public function __construct($db_connection) {
        $this->conn = $db_connection;
    }

    public function getAsignacionDocumento($id_documento) {
        try {
            $stmt = $this->conn->prepare("SELECT ID_Asignacion FROM asignacion WHERE ID_Documento = ? LIMIT 1");
            $stmt->execute([$id_documento]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en getAsignacionDocumento: " . $e->getMessage());
            return false;
        }
    }

    public function getDocumentos($estado = null, $analista = null, $clasificacion = null, $orden = 'Fecha_Recepcion DESC') {
        try {
            $sql = "SELECT d.*, c.Nombre_Clasificacion 
                    FROM documento d 
                    LEFT JOIN clasificacion c ON d.ID_Clasificacion = c.ID_Clasificacion 
                    WHERE 1=1";
            
            $params = [];

            if ($estado) {
                $sql .= " AND d.Estado = ?";
                $params[] = $estado;
            }

            if ($analista) {
                $sql .= " AND d.ID_Analista = ?";
                $params[] = $analista;
            }

            if ($clasificacion) {
                $sql .= " AND d.ID_Clasificacion = ?";
                $params[] = $clasificacion;
            }

            $sql .= " ORDER BY " . $orden;

            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en getDocumentos: " . $e->getMessage());
            return [];
        }
    }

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

    public function getConteoEstados() {
        try {
            $stmt = $this->conn->prepare("SELECT Estado, COUNT(*) as cantidad FROM documento GROUP BY Estado");
            $stmt->execute();
            $estados = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $conteo_estados = [
                'Pendiente' => 0,
                'En Proceso' => 0,
                'Finalizado' => 0,
                'Marginado' => 0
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
                'Finalizado' => 0,
                'Marginado' => 0
            ];
        }
    }
}
?>