<?php
// controlador/test_connection.php
// Utilidad simple para verificar la conexión con el proveedor de IA configurado.

require_once 'ia_controller.php';

// Configurar para que se vea bien en navegador o terminal
header('Content-Type: text/plain');

echo "--- Iniciando prueba de conexión ---\n\n";

try {
    // Obtener el nombre del proveedor desde la configuración
    $providerName = IA_PROVIDER;
    
    // Instanciar el proveedor manualmente para la prueba
    $provider = null;
    switch ($providerName) {
        case 'CHATGPT':
            $provider = new ChatGPTProvider(OPENAI_API_KEY);
            break;
        case 'CLAUDE':
            $provider = new ClaudeProvider(CLAUDE_API_KEY);
            break;
        case 'META':
            $provider = new MetaProvider(META_API_KEY);
            break;
        case 'GEMINI':
        default:
            $provider = new GeminiProvider(GEMINI_API_KEY);
            break;
    }

    // Intentar una generación mínima
    $respuesta = $provider->generarTexto("Responde con una sola palabra: OK");

    // Verificar si la respuesta indica error (basado en la implementación de los providers)
    if (strpos($respuesta, 'Error') === 0) {
        throw new Exception($respuesta);
    }

    // Si llegamos aquí, la conexión fue exitosa
    $msg = "LLM usado actualmente: " . $providerName . "\n" . "Respuesta de prueba: " . $respuesta . "\n";
    echo $msg;
    file_put_contents('debug_log.txt', $msg);

} catch (Exception $e) {
    $msg = "IA no disponible\n" . "Detalle del error: " . $e->getMessage() . "\n";
    echo $msg;
    file_put_contents('debug_log.txt', $msg);
}

echo "\n--- Fin de la prueba ---";
