<?php
// conexion.php - Conexión a la base de datos

try {
    $host = 'localhost';
    $dbname = 'gestion_documental_forense1';
    $username = 'pma_admin';
    $password = 'negativo';
    
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}
?>
