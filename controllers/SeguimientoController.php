<?php
// controllers/SeguimientoController.php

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

// Obtener ID de la asignación
$id_asignacion = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Procesar formulario de seguimiento
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregar_seguimiento'])) {
    try {
        // USAR LAS COLUMNAS CORRECTAS DE LA TABLA seguimiento_asignacion
        $stmt = $conn->prepare("INSERT INTO seguimiento_asignacion (ID_Asignacion, ID_Usuario, Comentario, Porcentaje_Avance, Fecha_Seguimiento) VALUES (?, ?, ?, ?, NOW())");
        $result = $stmt->execute([
            $id_asignacion,
            $_SESSION['usuario']['ID_Analista'],
            isset($_POST['Comentario']) ? $_POST['Comentario'] : '',
            isset($_POST['Porcentaje_Avance']) ? (int)$_POST['Porcentaje_Avance'] : 0
        ]);
        
        if ($result) {
            $_SESSION['mensaje'] = "Seguimiento agregado correctamente";
        } else {
            $_SESSION['error'] = "Error al agregar el seguimiento";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error al agregar el seguimiento: " . $e->getMessage();
    }
    
    header("Location: index.php?pagina=seguimiento&id=" . $id_asignacion);
    exit();
}

// Procesar actualización de estado
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['actualizar_estado'])) {
    try {
        $stmt = $conn->prepare("UPDATE asignacion SET Estado_Asignacion = ? WHERE ID_Asignacion = ?");
        $result = $stmt->execute([
            isset($_POST['Estado_Asignacion']) ? $_POST['Estado_Asignacion'] : 'Pendiente',
            $id_asignacion
        ]);
        
        if ($result) {
            $_SESSION['mensaje'] = "Estado de asignación actualizado correctamente";
        } else {
            $_SESSION['error'] = "Error al actualizar el estado";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error al actualizar el estado: " . $e->getMessage();
    }
    
    header("Location: index.php?pagina=seguimiento&id=" . $id_asignacion);
    exit();
}

// Procesar eliminación de asignación
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['eliminar_asignacion'])) {
    try {
        // Eliminar seguimientos de asignación relacionados
        $stmt = $conn->prepare("DELETE FROM seguimiento_asignacion WHERE ID_Asignacion = ?");
        $stmt->execute([$id_asignacion]);
        
        // Eliminar asignación
        $stmt = $conn->prepare("DELETE FROM asignacion WHERE ID_Asignacion = ?");
        $result = $stmt->execute([$id_asignacion]);
        
        if ($result) {
            $_SESSION['mensaje'] = "Asignación eliminada correctamente";
            header("Location: index.php?pagina=documentos");
            exit();
        } else {
            $_SESSION['error'] = "Error al eliminar la asignación";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error al eliminar la asignación: " . $e->getMessage();
    }
    
    header("Location: index.php?pagina=seguimiento&id=" . $id_asignacion);
    exit();
}

if ($id_asignacion > 0) {
    try {
        // Obtener la asignación con información del analista y documento
        $stmt = $conn->prepare("
            SELECT a.*, 
                   an.Nombre as Nombre_Analista, 
                   an.Apellido as Apellido_Analista,
                   d.Asunto as Asunto_Documento,
                   d.ID_Documento
            FROM asignacion a 
            JOIN analista an ON a.ID_Analista = an.ID_Analista 
            JOIN documento d ON a.ID_Documento = d.ID_Documento
            WHERE a.ID_Asignacion = ?
        ");
        $stmt->execute([$id_asignacion]);
        $asignacion = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($asignacion) {
            // Obtener el documento
            $stmt = $conn->prepare("SELECT * FROM documento WHERE ID_Documento = ?");
            $stmt->execute([$asignacion['ID_Documento']]);
            $documento = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Obtener seguimientos con información del usuario (USANDO LAS COLUMNAS CORRECTAS)
            $stmt = $conn->prepare("
                SELECT s.*, u.Nombre as Nombre_Usuario, u.Apellido as Apellido_Usuario 
                FROM seguimiento_asignacion s 
                JOIN analista u ON s.ID_Usuario = u.ID_Analista 
                WHERE s.ID_Asignacion = ? 
                ORDER BY s.Fecha_Seguimiento DESC
            ");
            $stmt->execute([$id_asignacion]);
            $seguimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Preparar datos para la vista
            $data = [
                'asignacion' => $asignacion,
                'documento' => $documento,
                'seguimientos' => $seguimientos,
                'es_administrador' => $es_administrador,
                'es_analista' => $es_analista
            ];
        } else {
            $data = [
                'asignacion' => null,
                'documento' => null,
                'seguimientos' => [],
                'es_administrador' => $es_administrador,
                'es_analista' => $es_analista
            ];
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error al cargar los datos: " . $e->getMessage();
        $data = [
            'asignacion' => null,
            'documento' => null,
            'seguimientos' => [],
            'es_administrador' => $es_administrador,
            'es_analista' => $es_analista
        ];
    }
} else {
    $data = [
        'asignacion' => null,
        'documento' => null,
        'seguimientos' => [],
        'es_administrador' => $es_administrador,
        'es_analista' => $es_analista
    ];
}

// Título de la página
$title = 'Seguimiento de Asignación - Sistema Documental';

// Incluir la vista
if (file_exists(dirname(__DIR__) . '/view/seguimiento_view.php')) {
    include dirname(__DIR__) . '/view/seguimiento_view.php';
} else {
    die("Error: No se puede cargar la vista seguimiento_view.php");
}
?>