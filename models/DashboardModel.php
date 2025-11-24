<?php
// models/DashboardModel.php

class DashboardModel {
    private $conn;

    public function __construct($db_connection) {
        $this->conn = $db_connection;
    }

    public function getEstadisticasGenerales() {
        return [
            'total_documentos' => $this->getTotalDocumentos(),
            'total_clasificaciones' => $this->getTotalClasificaciones(),
            'total_analistas' => $this->getTotalAnalistas(),
            'conteo_estados' => $this->getConteoEstados()
        ];
    }

    public function getDocumentosRecientes($limit = 5) {
        try {
            $sql = "SELECT d.*, c.Nombre_Clasificacion 
                    FROM documento d 
                    LEFT JOIN clasificacion c ON d.ID_Clasificacion = c.ID_Clasificacion 
                    ORDER BY d.Fecha_Recepcion DESC 
                    LIMIT :limit";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en getDocumentosRecientes: " . $e->getMessage());
            return [];
        }
    }

    private function getTotalDocumentos() {
        try {
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM documento");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)$result['total'];
        } catch (Exception $e) {
            error_log("Error en getTotalDocumentos: " . $e->getMessage());
            return 0;
        }
    }

    private function getTotalClasificaciones() {
        try {
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM clasificacion");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)$result['total'];
        } catch (Exception $e) {
            error_log("Error en getTotalClasificaciones: " . $e->getMessage());
            return 0;
        }
    }

    private function getTotalAnalistas() {
        try {
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM analista");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)$result['total'];
        } catch (Exception $e) {
            error_log("Error en getTotalAnalistas: " . $e->getMessage());
            return 0;
        }
    }

    private function getConteoEstados() {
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

    public function getEficiencia() {
        $conteo_estados = $this->getConteoEstados();
        $total = array_sum($conteo_estados);
        if ($total == 0) return 0;
        return round(($conteo_estados['Finalizado'] / $total) * 100, 1);
    }
}
?>