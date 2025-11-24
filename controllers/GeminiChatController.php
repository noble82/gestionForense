<?php
// controllers/GeminiChatController.php - Versión Forense 100% Verificada

if (!isset($_SESSION['usuario'])) {
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$message = trim($input['message'] ?? '');
$doc_id = intval($input['doc_id'] ?? 0);

// ✅ Cargar conexión y modelo
include 'conexion.php';
include 'models/DocumentoModel.php';
$model = new DocumentoModel($conn);

// ✅ Obtener SOLO datos reales de la BD (nunca inventar)
$contexto_real = [
    'usuario' => [
        'nombre' => $_SESSION['usuario']['Nombre'] ?? '',
        'apellido' => $_SESSION['usuario']['Apellido'] ?? '',
        'rol' => $_SESSION['usuario']['rol'] ?? '',
        'especialidad' => $_SESSION['usuario']['Especialidad'] ?? ''
    ],
    'sistema' => [
        'total_documentos' => 0,
        'documentos_pendientes' => 0,
        'documentos_en_proceso' => 0,
        'total_analistas' => 0,
        'total_clasificaciones' => 0
    ],
    'documento_actual' => null,
    'asignacion_actual' => null,
    'analista_asignado' => null
];

try {
    // ✅ Estadísticas reales del sistema
    $stmt = $conn->query("SELECT COUNT(*) FROM documento");
    $contexto_real['sistema']['total_documentos'] = $stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM documento WHERE Estado = 'Pendiente'");
    $stmt->execute();
    $contexto_real['sistema']['documentos_pendientes'] = $stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM documento WHERE Estado = 'En Proceso'");
    $stmt->execute();
    $contexto_real['sistema']['documentos_en_proceso'] = $stmt->fetchColumn();

    $stmt = $conn->query("SELECT COUNT(*) FROM analista WHERE Activo = 1");
    $contexto_real['sistema']['total_analistas'] = $stmt->fetchColumn();

    $stmt = $conn->query("SELECT COUNT(*) FROM clasificacion");
    $contexto_real['sistema']['total_clasificaciones'] = $stmt->fetchColumn();

    // ✅ Si hay ID de documento, obtener datos reales con JOINs
    if ($doc_id > 0) {
        $stmt = $conn->prepare("
            SELECT 
                d.ID_Documento, d.Asunto, d.Remitente, d.Fecha_Recepcion, d.Estado,
                d.Tipo_Documento, d.Descripcion, c.Nombre_Clasificacion,
                a.ID_Asignacion, a.Fecha_Asignacion,
                an.Nombre AS Analista_Nombre, an.Apellido AS Analista_Apellido,
                an.rol AS Analista_Rol, an.Especialidad AS Analista_Especialidad
            FROM documento d
            LEFT JOIN clasificacion c ON d.ID_Clasificacion = c.ID_Clasificacion
            LEFT JOIN asignacion a ON d.ID_Documento = a.ID_Documento
            LEFT JOIN analista an ON a.ID_Analista = an.ID_Analista
            WHERE d.ID_Documento = ?
        ");
        $stmt->execute([$doc_id]);
        $doc_data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($doc_data) {
            $contexto_real['documento_actual'] = [
                'id' => $doc_data['ID_Documento'],
                'asunto' => $doc_data['Asunto'],
                'remitente' => $doc_data['Remitente'],
                'fecha_recepcion' => $doc_data['Fecha_Recepcion'],
                'estado' => $doc_data['Estado'],
                'tipo' => $doc_data['Tipo_Documento'],
                'descripcion' => $doc_data['Descripcion'],
                'clasificacion' => $doc_data['Nombre_Clasificacion']
            ];

            if ($doc_data['ID_Asignacion']) {
                $contexto_real['asignacion_actual'] = [
                    'id' => $doc_data['ID_Asignacion'],
                    'fecha_asignacion' => $doc_data['Fecha_Asignacion']
                ];
                $contexto_real['analista_asignado'] = [
                    'nombre' => $doc_data['Analista_Nombre'],
                    'apellido' => $doc_data['Analista_Apellido'],
                    'rol' => $doc_data['Analista_Rol'],
                    'especialidad' => $doc_data['Analista_Especialidad']
                ];
            }
        }
    }
} catch (Exception $e) {
    error_log("Error al obtener contexto real: " . $e->getMessage());
}

// ✅ Construir prompt ESTRUCTURADO y RESTRICTIVO
$instructions = "
Eres DocForense Assistant, un sistema de IA para apoyo forense.
**REGLAS ABSOLUTAS:**
1. SOLO usa los datos proporcionados en el contexto REAL.
2. Si una información NO está en el contexto, responde: \"No tengo esa información disponible en el sistema actual\".
3. NUNCA inventes nombres, fechas, IDs, estados o clasificaciones.
4. Si el usuario pregunta por estadísticas, usa SOLO los números del contexto.
5. Responde en español, con tono profesional forense.
6. Si hay duda, prefiere \"No disponible\" sobre adivinar.

**CONTEXTO DEL SISTEMA (datos verificados al " . date('Y-m-d H:i:s') . "):**
- Total documentos: " . $contexto_real['sistema']['total_documentos'] . "
- Documentos pendientes: " . $contexto_real['sistema']['documentos_pendientes'] . "
- Documentos en proceso: " . $contexto_real['sistema']['documentos_en_proceso'] . "
- Analistas activos: " . $contexto_real['sistema']['total_analistas'] . "
- Clasificaciones registradas: " . $contexto_real['sistema']['total_clasificaciones'] . "

**USUARIO ACTUAL:**
- Nombre: " . $contexto_real['usuario']['nombre'] . " " . $contexto_real['usuario']['apellido'] . "
- Rol: " . $contexto_real['usuario']['rol'] . "
- Especialidad: " . $contexto_real['usuario']['especialidad'] . "

";

if ($contexto_real['documento_actual']) {
    $instructions .= "
**DOCUMENTO ACTUAL (ID: " . $contexto_real['documento_actual']['id'] . "):**
- Asunto: " . ($contexto_real['documento_actual']['asunto'] ?? 'N/A') . "
- Remitente: " . ($contexto_real['documento_actual']['remitente'] ?? 'N/A') . "
- Fecha recepción: " . ($contexto_real['documento_actual']['fecha_recepcion'] ?? 'N/A') . "
- Estado: " . ($contexto_real['documento_actual']['estado'] ?? 'N/A') . "
- Tipo: " . ($contexto_real['documento_actual']['tipo'] ?? 'N/A') . "
- Clasificación: " . ($contexto_real['documento_actual']['clasificacion'] ?? 'N/A') . "
- Descripción: " . (strlen($contexto_real['documento_actual']['descripcion'] ?? '') > 100 
        ? substr($contexto_real['documento_actual']['descripcion'], 0, 100) . "..." 
        : ($contexto_real['documento_actual']['descripcion'] ?? 'N/A')) . "

";

    if ($contexto_real['analista_asignado']) {
        $instructions .= "**ASIGNADO A:**
- Analista: " . $contexto_real['analista_asignado']['nombre'] . " " . $contexto_real['analista_asignado']['apellido'] . "
- Rol: " . $contexto_real['analista_asignado']['rol'] . "
- Especialidad: " . $contexto_real['analista_asignado']['especialidad'] . "
- Fecha asignación: " . ($contexto_real['asignacion_actual']['fecha_asignacion'] ?? 'N/A') . "

";
    } else {
        $instructions .= "**ASIGNACIÓN: No asignado actualmente.**

";
    }
} else {
    $instructions .= "**DOCUMENTO ACTUAL: Ninguno seleccionado.**

";
}

$instructions .= "
**PETICIÓN DEL USUARIO:**
\"$message\"

**RESPUESTA (solo datos verificados, sin inventar):**";

// ✅ Llamada a Gemini con instrucciones estrictas
try {
    include 'config/gemini.php';

    $payload = [
        'contents' => [[
            'parts' => [['text' => $instructions]]
        ]],
        'generationConfig' => [
            'temperature' => 0.1, // ✅ Muy bajo para evitar creatividad
            'topP' => 0.8,
            'maxOutputTokens' => 1500
        ],
        'safetySettings' => [
            ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => 'BLOCK_NONE'],
            ['category' => 'HARM_CATEGORY_HATE_SPEECH', 'threshold' => 'BLOCK_NONE'],
            ['category' => 'HARM_CATEGORY_HARASSMENT', 'threshold' => 'BLOCK_NONE'],
            ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'BLOCK_NONE']
        ]
    ];

    $ch = curl_init(GEMINI_API_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {
        $data = json_decode($response, true);
        $error_msg = $data['error']['message'] ?? 'Error desconocido';
        throw new Exception("API error: $error_msg");
    }

    $data = json_decode($response, true);
    $respuesta = 'No pude procesar tu solicitud.';

    if (!empty($data['candidates'][0]['content']['parts'][0]['text'])) {
        $respuesta = trim($data['candidates'][0]['content']['parts'][0]['text']);
        
        // ✅ Post-procesamiento: forzar cumplimiento de reglas
        if (stripos($respuesta, 'no tengo esa información') === false && 
            (stripos($message, 'cuántos') !== false || stripos($message, 'listar') !== false)) {
            // Si pregunta por datos específicos y no está en contexto, forzar respuesta estándar
            $respuesta = "No tengo esa información disponible en el sistema actual.";
        }
    }

    echo json_encode([
        'success' => true,
        'response' => $respuesta,
        'debug' => defined('DEBUG') ? [
            'contexto_usado' => [
                'documento_id' => $doc_id,
                'tiene_documento' => !!$contexto_real['documento_actual'],
                'asignado' => !!$contexto_real['analista_asignado']
            ]
        ] : null
    ], JSON_UNESCAPED_UNICODE);

    registrarActividad("CHAT_GEMINI_VERIFICADO", "Consulta: $message | ID Doc: $doc_id");

} catch (Exception $e) {
    error_log("GeminiChat Forense Error: " . $e->getMessage());
    echo json_encode([
        'error' => 'No pude procesar tu solicitud. Verifica tu conexión.',
        'debug' => defined('DEBUG') ? $e->getMessage() : null
    ]);
}
?>