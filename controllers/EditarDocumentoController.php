<?php
// controllers/EditarDocumentoController.php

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

// Procesar formulario de actualización
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['actualizar_documento'])) {
    try {
        if ($model->actualizarDocumento($id_documento, $_POST)) {
            $_SESSION['mensaje'] = "Documento actualizado correctamente";
        } else {
            $_SESSION['error'] = "Error al actualizar el documento";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error al actualizar el documento: " . $e->getMessage();
    }
    
    header("Location: index.php?pagina=editar_documento&id=" . $id_documento);
    exit();
}

if ($id_documento > 0) {
    // Obtener el documento
    $stmt = $conn->prepare("SELECT * FROM documento WHERE ID_Documento = ?");
    $stmt->execute([$id_documento]);
    $documento = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($documento) {
        // Obtener clasificaciones
        $stmt = $conn->prepare("SELECT * FROM clasificacion ORDER BY Nombre_Clasificacion");
        $stmt->execute();
        $clasificaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Preparar datos para la vista
        $data = [
            'documento' => $documento,
            'clasificaciones' => $clasificaciones,
            'es_administrador' => $es_administrador,
            'model' => $model
        ];
    } else {
        $data = [
            'documento' => null,
            'clasificaciones' => [],
            'es_administrador' => $es_administrador,
            'model' => $model
        ];
    }
} else {
    $data = [
        'documento' => null,
        'clasificaciones' => [],
        'es_administrador' => $es_administrador,
        'model' => $model
    ];
}

// Título de la página
$title = 'Editar Documento - Sistema Documental';

// Incluir la vista
if (file_exists(dirname(__DIR__) . '/view/editar_documento_view.php')) {
    include dirname(__DIR__) . '/view/editar_documento_view.php';
} else {
    die("Error: No se puede cargar la vista editar_documento_view.php");
}
?>