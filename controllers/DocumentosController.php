<?php
// controllers/DocumentosController.php
// Habilitar errores para diagnóstico
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario'])) {
    header("Location: ../login.php");
    exit();
}

$es_admin = (isset($_SESSION['usuario']['rol']) && $_SESSION['usuario']['rol'] === 'Administrador');
$es_analista = (isset($_SESSION['usuario']['rol']) && $_SESSION['usuario']['rol'] === 'Analista');

// Cargar conexión
if (!isset($conn)) {
    if (file_exists(dirname(__DIR__) . '/conexion.php')) {
        include dirname(__DIR__) . '/conexion.php';
    } else {
        die("Error: No se puede cargar el archivo de conexión");
    }
}

// Cargar modelo
if (file_exists(dirname(__DIR__) . '/models/DocumentoModel.php')) {
    include dirname(__DIR__) . '/models/DocumentoModel.php';
} else {
    die("Error: No se puede cargar el modelo DocumentoModel.php");
}

$model = new DocumentoModel($conn);

// Obtener filtros
$filtro_estado = filter_input(INPUT_GET, 'estado', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$filtro_analista = filter_input(INPUT_GET, 'analista', FILTER_SANITIZE_NUMBER_INT); // porque es ID
$filtro_clasificacion = filter_input(INPUT_GET, 'clasificacion', FILTER_SANITIZE_NUMBER_INT); // ID numérico

// Para analistas, solo sus documentos asignados
if ($es_analista && !$es_admin) {
    $id_analista_actual = $_SESSION['usuario']['ID_Analista'] ?? 0;
    $filtro_analista = $id_analista_actual;
}

$documentos = $model->getDocumentos($filtro_estado, $filtro_analista, $filtro_clasificacion);
$clasificaciones = $model->getClasificaciones();
$analistas = $model->getAnalistas();

// ✅ ✅ ✅ NUEVO: Procesar actualización de ESTADO ✅ ✅ ✅
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_estado'])) {
    $id_documento = validarId($_POST['id_documento'] ?? null);
    $nuevo_estado = sanitizarEntrada($_POST['estado'] ?? '');

    if (!$id_documento || !in_array($nuevo_estado, ['Pendiente', 'En Proceso', 'Completado', 'Rechazado'])) {
        $_SESSION['error'] = "Datos inválidos para actualizar el estado.";
    } else {
        try {
            // ✅ Verificar permisos: solo admin o analista asignado
            $stmt_perm = $conn->prepare("
                SELECT a.ID_Analista 
                FROM asignacion a 
                WHERE a.ID_Documento = ? AND a.ID_Analista = ?
            ");
            $stmt_perm->execute([$id_documento, $_SESSION['usuario']['ID_Analista'] ?? 0]);
            $asignado_a_mi = $stmt_perm->fetchColumn();

            if (!$es_admin && !$asignado_a_mi) {
                $_SESSION['error'] = "No tienes permiso para modificar este documento.";
            } else {
                // ✅ Actualizar ESTADO en la tabla documento (no en asignacion)
                $stmt_upd = $conn->prepare("
                    UPDATE documento 
                    SET Estado = ? 
                    WHERE ID_Documento = ?
                ");
                if ($stmt_upd->execute([$nuevo_estado, $id_documento])) {
                    $_SESSION['mensaje'] = "Estado actualizado a '$nuevo_estado'.";
                    registrarActividad("ACTUALIZAR_ESTADO", "Doc: $id_documento, Estado: $nuevo_estado");
                } else {
                    $_SESSION['error'] = "Error al actualizar el estado.";
                }
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Error: " . $e->getMessage();
            registrarActividad("ERROR_ACTUALIZAR_ESTADO", $e->getMessage());
        }
    }
    header("Location: index.php?pagina=documentos");
    exit();
}

// ✅ Procesar creación
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['guardar_documento'])) {
    try {
        if ($model->guardarDocumento($_POST)) {
            $_SESSION['mensaje'] = "Documento creado correctamente.";
            registrarActividad("CREAR_DOCUMENTO", "Nombre: " . ($_POST['nombre_documento'] ?? 'Sin nombre'));
        } else {
            $_SESSION['error'] = "Error al crear el documento.";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    header("Location: index.php?pagina=documentos");
    exit();
}

// ✅ Procesar eliminación
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['eliminar_documento'])) {
    $id_documento = validarId($_POST['id_documento'] ?? null);
    
    if (!$id_documento) {
        $_SESSION['error'] = "ID de documento inválido.";
    } else {
        try {
            $conn->beginTransaction();
            
            // Eliminar dependencias
            $stmt = $conn->prepare("DELETE FROM seguimiento_asignacion WHERE ID_Asignacion IN (SELECT ID_Asignacion FROM asignacion WHERE ID_Documento = ?)");
            $stmt->execute([$id_documento]);
            
            $stmt = $conn->prepare("DELETE FROM asignacion WHERE ID_Documento = ?");
            $stmt->execute([$id_documento]);
            
            $stmt = $conn->prepare("DELETE FROM evidencia WHERE ID_Documento = ?");
            $stmt->execute([$id_documento]);
            
            $stmt = $conn->prepare("DELETE FROM documento WHERE ID_Documento = ?");
            if ($stmt->execute([$id_documento])) {
                $_SESSION['mensaje'] = "Documento eliminado correctamente.";
                registrarActividad("ELIMINAR_DOCUMENTO", "ID: $id_documento");
            } else {
                throw new Exception("Falló la eliminación del documento.");
            }
            
            $conn->commit();
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error'] = "Error al eliminar: " . $e->getMessage();
        }
    }
    header("Location: index.php?pagina=documentos");
    exit();
}

// Preparar vista
// Al final del controlador, ANTES de incluir la vista:
$title = 'Documentos - Sistema Documental Forense';

// 📌 IMPRESCINDIBLE: pasar TODOS los datos a la vista
$data = [
    'documentos' => $documentos,
    'clasificaciones' => $clasificaciones,
    'analistas' => $analistas,
    'es_administrador' => $es_admin,
    'es_analista' => $es_analista,
    'model' => $model,
    'filtros' => [
        'estado' => $filtro_estado,
        'analista' => $filtro_analista,
        'clasificacion' => $filtro_clasificacion
    ]
];

// ✅ Incluir la vista CON los datos
include dirname(__DIR__) . '/view/documentos_view.php';
exit(); // Evita que se ejecute más código


$title = 'Documentos - Sistema Documental Forense';
include dirname(__DIR__) . '/view/documentos_view.php';
?>