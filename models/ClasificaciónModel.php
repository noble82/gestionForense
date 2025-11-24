<?php
<?php
// models/ClasificacionModel.php

class ClasificacionModel {
    private $conn;

    public function __construct($pdo) {
        $this->conn = $pdo;
    }

    public function obtenerTodas() {
        $stmt = $this->conn->prepare("SELECT * FROM clasificacion ORDER BY Nombre_Clasificacion");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerConteoDocumentos() {
        $stmt = $this->conn->prepare("
            SELECT c.ID_Clasificacion, COUNT(d.ID_Documento) as total
            FROM clasificacion c
            LEFT JOIN documento d ON c.ID_Clasificacion = d.ID_Clasificacion
            GROUP BY c.ID_Clasificacion
        ");
        $stmt->execute();
        $result = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $result[$row['ID_Clasificacion']] = $row['total'];
        }
        return $result;
    }

    public function crear($nombre, $descripcion) {
        $stmt = $this->conn->prepare("INSERT INTO clasificacion (Nombre_Clasificacion, Descripcion) VALUES (?, ?)");
        return $stmt->execute([$nombre, $descripcion]);
    }

    public function actualizar($id, $nombre, $descripcion) {
        $stmt = $this->conn->prepare("UPDATE clasificacion SET Nombre_Clasificacion = ?, Descripcion = ? WHERE ID_Clasificacion = ?");
        return $stmt->execute([$nombre, $descripcion, $id]);
    }

    public function existeConNombre($nombre, $excluir_id = null) {
        $sql = "SELECT COUNT(*) FROM clasificacion WHERE Nombre_Clasificacion = ?";
        $params = [$nombre];
        if ($excluir_id) {
            $sql .= " AND ID_Clasificacion != ?";
            $params[] = $excluir_id;
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }

    public function obtenerPorId($id) {
        $stmt = $this->conn->prepare("SELECT * FROM clasificacion WHERE ID_Clasificacion = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function tieneDocumentos($id) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM documento WHERE ID_Clasificacion = ?");
        $stmt->execute([$id]);
        return $stmt->fetchColumn() > 0;
    }

    public function eliminar($id) {
        $stmt = $this->conn->prepare("DELETE FROM clasificacion WHERE ID_Clasificacion = ?");
        return $stmt->execute([$id]);
    }
}