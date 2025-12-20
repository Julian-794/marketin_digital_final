<?php

require_once 'IAProvider.php';

/**
 * Proveedor para Google Gemini API
 * 
 * Implementa la conexión con los modelos generativos de Google (Gemini).
 * Utiliza la API REST v1beta de Google Generative Language.
 */
class GeminiProvider implements IAProvider {
    private $apiKey;
    private $model;

    /**
     * @param string $apiKey Clave de API de Google Cloud con acceso a Generative Language API.
     * @param string $model Modelo a utilizar (ej: 'gemini-1.5-flash', 'gemini-1.5-pro').
     */
    public function __construct($apiKey, $model = 'gemini-2.5-flash') {
        // Validar que la API key no esté vacía
        if (empty(trim($apiKey))) {
            throw new Exception('API Key de Gemini está vacía. No se puede inicializar el proveedor.');
        }
        $this->apiKey = trim($apiKey);
        $this->model = $model;
    }

    public function generarTexto($prompt) {
        // Validación de prompt
        $prompt = trim($prompt);
        if (empty($prompt)) {
            return "Error: El prompt está vacío. No se puede generar contenido.";
        }

        // Validación de longitud
        if (strlen($prompt) < 5) {
            return "Error: El prompt es demasiado corto (mínimo 5 caracteres).";
        }

        if (strlen($prompt) > 30000) {
            return "Error: El prompt excede el límite máximo de 30,000 caracteres.";
        }

        // Endpoint oficial de la API REST de Gemini
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key={$this->apiKey}";

        // Estructura del payload requerida por Gemini
        $data = [
            "contents" => [
                [
                    "parts" => [
                        ["text" => $prompt]
                    ]
                ]
            ]
        ];

        $options = [
            'http' => [
                'header'  => "Content-type: application/json\r\n",
                'method'  => 'POST',
                'content' => json_encode($data),
                'ignore_errors' => true, // Importante para leer el cuerpo del error en caso de fallo HTTP
                'timeout' => 60 // Timeout de 60 segundos
            ]
        ];

        $context  = stream_context_create($options);
        $result = @file_get_contents($url, false, $context);

        if ($result === FALSE) {
            // Verificar si fue un error de red o timeout
            $error = error_get_last();
            if ($error && strpos($error['message'], 'timed out') !== false) {
                return "Error de conexión: La solicitud a Gemini excedió el tiempo de espera (60s).";
            }
            return "Error de conexión: No se pudo contactar con la API de Gemini. Verifica tu conexión a internet.";
        }

        $response = json_decode($result, true);
        
        // Verificar si hay error explícito en la respuesta JSON
        if (isset($response['error'])) {
            $errorMsg = $response['error']['message'] ?? 'Error desconocido';
            $errorCode = $response['error']['code'] ?? 'N/A';
            
            // Mensajes de error más descriptivos según el código
            if ($errorCode == 400) {
                return "Error de Gemini (400): Solicitud inválida - " . $errorMsg;
            } elseif ($errorCode == 401 || $errorCode == 403) {
                return "Error de Gemini (401/403): API Key inválida o sin permisos. Verifica tu configuración.";
            } elseif ($errorCode == 429) {
                return "Error de Gemini (429): Límite de solicitudes excedido. Intenta de nuevo más tarde.";
            } elseif ($errorCode == 500 || $errorCode == 503) {
                return "Error de Gemini (500/503): Servicio temporalmente no disponible. Intenta de nuevo.";
            }
            
            return "Error de Gemini ({$errorCode}): " . $errorMsg;
        }
        
        // Extraer el texto de la respuesta candidata
        if (isset($response['candidates'][0]['content']['parts'][0]['text'])) {
            $textoGenerado = $response['candidates'][0]['content']['parts'][0]['text'];
            
            // Validar que la respuesta no esté vacía
            if (empty(trim($textoGenerado))) {
                return "Error: Gemini devolvió una respuesta vacía.";
            }
            
            return $textoGenerado;
        } else {
            return "Error inesperado: Respuesta vacía o formato desconocido de Gemini.";
        }
    }
}
