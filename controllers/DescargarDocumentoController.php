<?php
// controllers/DescargarDocumentoController.php

session_start();

// Verificar sesión
if (!isset($_SESSION['usuario'])) {
    header("Location: ../login.php");
    exit();
}

// Incluir conexión y modelo
include dirname(__DIR__) . '/conexion.php';
include dirname(__DIR__) . '/models/DocumentoModel.php';

$model = new DocumentoModel($conn);

// Obtener ID del documento
$id_documento = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_documento > 0) {
    // Obtener información del archivo
    $stmt = $conn->prepare("SELECT Ruta_Archivo, Nombre_Archivo, Tamano_Archivo, Tipo_Archivo FROM documento WHERE ID_Documento = ? AND Ruta_Archivo IS NOT NULL");
    $stmt->execute([$id_documento]);
    $archivo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($archivo && file_exists($archivo['Ruta_Archivo'])) {
        // Configurar headers para descarga
        header('Content-Type: ' . ($archivo['Tipo_Archivo'] ?: 'application/octet-stream'));
        header('Content-Disposition: attachment; filename="' . $archivo['Nombre_Archivo'] . '"');
        header('Content-Length: ' . $archivo['Tamano_Archivo']);
        
        // Limpiar buffer y enviar archivo
        ob_clean();
        flush();
        readfile($archivo['Ruta_Archivo']);
        exit();
    } else {
        $_SESSION['error'] = 'Archivo no encontrado';
    }
} else {
    $_SESSION['error'] = 'Documento no válido';
}

// Redirigir a la vista del documento
header("Location: index.php?pagina=ver_documento&id=" . $id_documento);
exit();
?>