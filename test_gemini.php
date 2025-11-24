<?php
// test_gemini.php — PRUEBA RÁPIDA DE LA API

require 'config/gemini.php';

$payload = [
    'contents' => [[
        'parts' => [['text' => 'Hola, ¿cómo estás? Responde en una línea.']]
    ]],
    'generationConfig' => ['maxOutputTokens' => 50]
];

$ch = curl_init(GEMINI_API_URL);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<h2>Respuesta de Gemini:</h2>";
echo "<pre>" . htmlspecialchars($response) . "</pre>";
echo "<p>Código HTTP: " . $http_code . "</p>";

if ($http_code === 200) {
    $data = json_decode($response, true);
    $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? 'Sin texto';
    echo "<h3>✅ ÉXITO:</h3><p><strong>" . htmlspecialchars($text) . "</strong></p>";
} else {
    echo "<h3>❌ ERROR:</h3><p>Revisa tu API_KEY y conexión.</p>";
}
?>