<?php
// controllers/VerDocumentoController.php

// Verificar que la sesión esté iniciada (solo si no está activa)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verificar sesión
if (!isset($_SESSION['usuario'])) {
    header("Location: ../login.php");
    exit();
}

// Verificar si el usuario tiene permisos de administrador
$es_administrador = (isset($_SESSION['usuario']['rol']) && $_SESSION['usuario']['rol'] === 'Administrador');
$es_analista = (isset($_SESSION['usuario']['rol']) && $_SESSION['usuario']['rol'] === 'Analista');

// Asegurarse de que la conexión exista
if (!isset($conn)) {
    if (file_exists(dirname(__DIR__) . '/conexion.php')) {
        include dirname(__DIR__) . '/conexion.php';
    } else {
        die("Error: No se puede cargar el archivo de conexión");
    }
}

// Incluir modelo
if (file_exists(dirname(__DIR__) . '/models/DocumentoModel.php')) {
    include dirname(__DIR__) . '/models/DocumentoModel.php';
} else {
    die("Error: No se puede cargar el modelo DocumentoModel.php");
}

// Crear instancia del modelo
$model = new DocumentoModel($conn);

// Obtener ID del documento
$id_documento = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Procesar eliminación de documento
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['eliminar_documento'])) {
    $id_documento_eliminar = (int)$_POST['id_documento'];
    
    try {
        if ($model->eliminarDocumento($id_documento_eliminar)) {
            $_SESSION['mensaje'] = "Documento eliminado correctamente";
            header("Location: index.php?pagina=documentos");
            exit();
        } else {
            $_SESSION['error'] = "Error al eliminar el documento";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error al eliminar el documento: " . $e->getMessage();
    }
    
    header("Location: index.php?pagina=ver_documento&id=" . $id_documento_eliminar);
    exit();
}

if ($id_documento > 0) {
    // Obtener el documento con información de clasificación
    $stmt = $conn->prepare("SELECT d.*, c.Nombre_Clasificacion FROM documento d LEFT JOIN clasificacion c ON d.ID_Clasificacion = c.ID_Clasificacion WHERE d.ID_Documento = ?");
    $stmt->execute([$id_documento]);
    $documento = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($documento) {
        // Verificar asignación para seguimiento
        $asignacion_doc = $model->getAsignacionDocumento($id_documento);
        
        // Preparar datos para la vista
        $data = [
            'documento' => $documento,
            'asignacion' => $asignacion_doc,
            'es_administrador' => $es_administrador,
            'es_analista' => $es_analista,
            'model' => $model
        ];
    } else {
        $data = [
            'documento' => null,
            'asignacion' => null,
            'es_administrador' => $es_administrador,
            'es_analista' => $es_analista,
            'model' => $model
        ];
    }
} else {
    $data = [
        'documento' => null,
        'asignacion' => null,
        'es_administrador' => $es_administrador,
        'es_analista' => $es_analista,
        'model' => $model
    ];
}

// Título de la página
$title = 'Ver Documento - Sistema Documental';

// Incluir la vista
if (file_exists(dirname(__DIR__) . '/view/ver_documento_view.php')) {
    include dirname(__DIR__) . '/view/ver_documento_view.php';
} else {
    die("Error: No se puede cargar la vista ver_documento_view.php");
}
?>