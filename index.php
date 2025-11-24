<?php
// index.php - Router principal

// Iniciar sesión si no está iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verificar si el usuario está autenticado
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

// Incluir la conexión a la base de datos
if (file_exists('conexion.php')) {
    include 'conexion.php';
} else {
    die("Error: No se puede cargar el archivo de conexión");
}

// Determinar qué página cargar
$pagina = isset($_GET['pagina']) ? $_GET['pagina'] : 'dashboard';

// Redirigir según la página solicitada
switch ($pagina) {
    case 'documentos':
        if (file_exists('controllers/DocumentosController.php')) {
            include 'controllers/DocumentosController.php';
        } else {
            mostrarError("Controlador de documentos no encontrado");
        }
        break;
        
    case 'ver_documento':
        if (file_exists('controllers/VerDocumentoController.php')) {
            include 'controllers/VerDocumentoController.php';
        } else {
            mostrarError("Controlador para ver documento no encontrado");
        }
        break;
        
    case 'editar_documento':
        if (file_exists('controllers/EditarDocumentoController.php')) {
            include 'controllers/EditarDocumentoController.php';
        } else {
            mostrarError("Controlador para editar documento no encontrado");
        }
        break;
        
    case 'asignar_documento':
        if (file_exists('controllers/AsignarDocumentoController.php')) {
            include 'controllers/AsignarDocumentoController.php';
        } else {
            mostrarError("Controlador para asignar documento no encontrado");
        }
        break;
        
    case 'seguimiento':
        if (file_exists('controllers/SeguimientoController.php')) {
            include 'controllers/SeguimientoController.php';
        } else {
            mostrarError("Controlador de seguimiento no encontrado");
        }
        break;
        
    case 'subir_documento':
        if (file_exists('controllers/SubirDocumentoController.php')) {
            include 'controllers/SubirDocumentoController.php';
        } else {
            mostrarError("Controlador para subir documento no encontrado");
        }
        break;
        
    case 'descargar_documento':
        if (file_exists('controllers/DescargarDocumentoController.php')) {
            include 'controllers/DescargarDocumentoController.php';
        } else {
            mostrarError("Controlador para descargar documento no encontrado");
        }
        break;
        
    // En index.php, dentro del switch:
    case 'clasificaciones':
        if (file_exists('controllers/ClasificacionController.php')) {
            include 'controllers/ClasificacionController.php';
        } else {
            mostrarError("Controlador de clasificaciones no encontrado");
        }
        break;

    case 'dashboard':
    default:
        if (file_exists('controllers/DashboardController.php')) {
            include 'controllers/DashboardController.php';
        } else {
            mostrarError("Controlador del dashboard no encontrado");
        }
        break;

    case 'analistas':
        if (file_exists('controllers/AnalistasController.php')) {
            include 'controllers/AnalistasController.php';
        } else {
            mostrarError("Controlador de analistas no encontrado");
        }
        break;

    case 'reportes':
        if (file_exists('controllers/ReportesController.php')) {
            include 'controllers/ReportesController.php';
        } else {
            mostrarError("Controlador de reportes no encontrado");
        }
        break;

    case 'asignaciones':
        if (file_exists('controllers/AsignacionesController.php')) {
            include 'controllers/AsignacionesController.php';
        } else {
            mostrarError("Controlador de asignaciones no encontrado");
        }
        break;

    case 'configuracion':
        if (file_exists('controllers/ConfiguracionController.php')) {
            include 'controllers/ConfiguracionController.php';
        } else {
            mostrarError("Controlador de configuración no encontrado");
        }
        break;

    case 'gemini-chat':
        if (file_exists('controllers/GeminiChatController.php')) {
            include 'controllers/GeminiChatController.php';
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Controlador de chat no encontrado']);
        }
        exit(); // ¡Importante! Para que no cargue layout
        break;

}

// Función para mostrar errores
function mostrarError($mensaje) {
    $title = "Error - Sistema Documental";
    $content = '
        <div class="container-fluid">
            <div class="row">
                <div class="col-12 text-center mt-5">
                    <h1><i class="bi bi-exclamation-triangle text-warning"></i> Error</h1>
                    <p class="lead">' . htmlspecialchars($mensaje) . '</p>
                    <a href="index.php" class="btn btn-primary">
                        <i class="bi bi-arrow-left me-1"></i>Volver al Inicio
                    </a>
                </div>
            </div>
        </div>
    ';
    include 'view/layout.php';
}

// Función para mostrar mensajes de éxito
function mostrarMensaje($mensaje) {
    $title = "Mensaje - Sistema Documental";
    $content = '
        <div class="container-fluid">
            <div class="row">
                <div class="col-12 text-center mt-5">
                    <h1><i class="bi bi-check-circle text-success"></i> Éxito</h1>
                    <p class="lead">' . htmlspecialchars($mensaje) . '</p>
                    <a href="index.php" class="btn btn-primary">
                        <i class="bi bi-arrow-left me-1"></i>Volver al Inicio
                    </a>
                </div>
            </div>
        </div>
    ';
    include 'view/layout.php';
}

// Función para verificar permisos de administrador
function esAdministrador() {
    return (isset($_SESSION['usuario']['rol']) && $_SESSION['usuario']['rol'] === 'Administrador');
}

// Función para verificar permisos de analista
function esAnalista() {
    return (isset($_SESSION['usuario']['rol']) && $_SESSION['usuario']['rol'] === 'Analista');
}

// Función para obtener ID de usuario actual
function getIdUsuarioActual() {
    return isset($_SESSION['usuario']['ID_Analista']) ? $_SESSION['usuario']['ID_Analista'] : null;
}

// Función para sanitizar entrada
function sanitizarEntrada($valor) {
    return isset($valor) ? htmlspecialchars(trim($valor)) : '';
}

// Función para validar ID numérico
function validarId($id) {
    return (isset($id) && is_numeric($id) && (int)$id > 0) ? (int)$id : 0;
}

// Función para formatear fecha
function formatearFecha($fecha) {
    return $fecha ? date("d/m/Y", strtotime($fecha)) : 'N/A';
}

// Función para formatear fecha y hora
function formatearFechaHora($fecha) {
    return $fecha ? date("d/m/Y H:i", strtotime($fecha)) : 'N/A';
}

// Función para generar token CSRF
function generarTokenCSRF() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Función para verificar token CSRF
function verificarTokenCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Función para limpiar token CSRF
function limpiarTokenCSRF() {
    unset($_SESSION['csrf_token']);
}

// Función para registrar actividad
function registrarActividad($accion, $detalle = '') {
    error_log("[" . date('Y-m-d H:i:s') . "] Usuario: " . ($_SESSION['usuario']['Nombre'] ?? 'Desconocido') . " - Acción: " . $accion . " - Detalle: " . $detalle);
}

// Función para verificar extensión de archivo permitida
function esExtensionPermitida($nombre_archivo, $extensiones_permitidas = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif', 'txt']) {
    $extension = strtolower(pathinfo($nombre_archivo, PATHINFO_EXTENSION));
    return in_array($extension, $extensiones_permitidas);
}

// Función para verificar tamaño de archivo
function esTamanoPermitido($tamano_archivo, $tamano_maximo = 10 * 1024 * 1024) { // 10MB por defecto
    return $tamano_archivo <= $tamano_maximo;
}

// Función para generar nombre de archivo seguro
function generarNombreArchivoSeguro($nombre_original, $prefijo = '') {
    $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
    $nombre_seguro = $prefijo . uniqid() . '_' . time() . '.' . $extension;
    return $nombre_seguro;
}

// Función para crear directorio seguro
function crearDirectorioSeguro($ruta) {
    if (!file_exists($ruta)) {
        return mkdir($ruta, 0777, true);
    }
    return true;
}

// Función para verificar si archivo existe y es accesible
function archivoExisteYAccesible($ruta_archivo) {
    return $ruta_archivo && file_exists($ruta_archivo) && is_readable($ruta_archivo);
}
?>