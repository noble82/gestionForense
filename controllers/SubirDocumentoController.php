<?php
// controllers/SubirDocumentoController.php

session_start();

// Verificar sesión
if (!isset($_SESSION['usuario'])) {
    header("Location: ../login.php");
    exit();
}

// Verificar permisos (solo administradores pueden subir archivos)
$es_administrador = (isset($_SESSION['usuario']['rol']) && $_SESSION['usuario']['rol'] === 'Administrador');

if (!$es_administrador) {
    $_SESSION['error'] = 'No tiene permisos para subir archivos';
    header("Location: index.php?pagina=documentos");
    exit();
}

// Incluir modelo y conexión
include dirname(__DIR__) . '/conexion.php';
include dirname(__DIR__) . '/models/DocumentoModel.php';

$model = new DocumentoModel($conn);

// Obtener ID del documento
$id_documento = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_documento <= 0) {
    $_SESSION['error'] = 'Documento no válido';
    header("Location: index.php?pagina=documentos");
    exit();
}

// Procesar subida de archivo
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['archivo_documento'])) {
    $resultado = $model->subirArchivoDocumento($id_documento, $_FILES['archivo_documento']);
    
    if ($resultado['exito']) {
        $_SESSION['mensaje'] = $resultado['mensaje'];
    } else {
        $_SESSION['error'] = $resultado['mensaje'];
    }
    
    header("Location: index.php?pagina=ver_documento&id=" . $id_documento);
    exit();
}

// Redirigir si no es POST
$_SESSION['error'] = 'Método no permitido';
header("Location: index.php?pagina=ver_documento&id=" . $id_documento);
exit();
?>