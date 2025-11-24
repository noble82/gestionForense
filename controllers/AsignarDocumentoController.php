<?php
// controllers/AsignarDocumentoController.php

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

// Procesar formulario de asignación
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['asignar_documento'])) {
    try {
        $stmt = $conn->prepare("INSERT INTO asignacion (ID_Documento, ID_Analista, Instrucciones, Fecha_Limite, Fecha_Asignacion) VALUES (?, ?, ?, ?, NOW())");
        $result = $stmt->execute([
            $id_documento,
            $_POST['ID_Analista'],
            isset($_POST['Instrucciones']) ? $_POST['Instrucciones'] : '',
            isset($_POST['Fecha_Limite']) && $_POST['Fecha_Limite'] ? $_POST['Fecha_Limite'] : null
        ]);
        
        if ($result) {
            $_SESSION['mensaje'] = "Documento asignado correctamente";
        } else {
            $_SESSION['error'] = "Error al asignar el documento";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error al asignar el documento: " . $e->getMessage();
    }
    
    header("Location: index.php?pagina=asignar_documento&id=" . $id_documento);
    exit();
}

// Procesar eliminación de asignación
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['eliminar_asignacion'])) {
    try {
        $id_asignacion = (int)$_POST['id_asignacion'];
        
        if ($id_asignacion > 0) {
            // Eliminar seguimientos de asignación relacionados
            $stmt = $conn->prepare("DELETE FROM seguimiento_asignacion WHERE ID_Asignacion = ?");
            $stmt->execute([$id_asignacion]);
            
            // Eliminar asignación
            $stmt = $conn->prepare("DELETE FROM asignacion WHERE ID_Asignacion = ?");
            $result = $stmt->execute([$id_asignacion]);
            
            if ($result) {
                $_SESSION['mensaje'] = "Asignación eliminada correctamente";
            } else {
                $_SESSION['error'] = "Error al eliminar la asignación";
            }
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error al eliminar la asignación: " . $e->getMessage();
    }
    
    header("Location: index.php?pagina=asignar_documento&id=" . $id_documento);
    exit();
}

if ($id_documento > 0) {
    // Obtener el documento
    $stmt = $conn->prepare("SELECT * FROM documento WHERE ID_Documento = ?");
    $stmt->execute([$id_documento]);
    $documento = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($documento) {
        // Obtener analistas
        $stmt = $conn->prepare("SELECT * FROM analista ORDER BY Nombre, Apellido");
        $stmt->execute();
        $analistas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Obtener asignaciones existentes con información del analista
        $stmt = $conn->prepare("
            SELECT a.*, an.Nombre as Nombre_Analista, an.Apellido as Apellido_Analista 
            FROM asignacion a 
            JOIN analista an ON a.ID_Analista = an.ID_Analista 
            WHERE a.ID_Documento = ? 
            ORDER BY a.Fecha_Asignacion DESC
        ");
        $stmt->execute([$id_documento]);
        $asignaciones_existentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Preparar datos para la vista
        $data = [
            'documento' => $documento,
            'analistas' => $analistas,
            'asignaciones_existentes' => $asignaciones_existentes,
            'es_administrador' => $es_administrador,
            'model' => $model
        ];
    } else {
        $data = [
            'documento' => null,
            'analistas' => [],
            'asignaciones_existentes' => [],
            'es_administrador' => $es_administrador,
            'model' => $model
        ];
    }
} else {
    $data = [
        'documento' => null,
        'analistas' => [],
        'asignaciones_existentes' => [],
        'es_administrador' => $es_administrador,
        'model' => $model
    ];
}

// Título de la página
$title = 'Asignar Documento - Sistema Documental';

// Incluir la vista
if (file_exists(dirname(__DIR__) . '/view/asignar_documento_view.php')) {
    include dirname(__DIR__) . '/view/asignar_documento_view.php';
} else {
    die("Error: No se puede cargar la vista asignar_documento_view.php");
}
?>