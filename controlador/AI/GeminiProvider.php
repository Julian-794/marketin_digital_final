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
        $this->apiKey = $apiKey;
        $this->model = $model;
    }

    public function generarTexto($prompt) {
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
                'ignore_errors' => true // Importante para leer el cuerpo del error en caso de fallo HTTP
            ]
        ];

        $context  = stream_context_create($options);
        $result = file_get_contents($url, false, $context);

        if ($result === FALSE) {
            return "Error de conexión: No se pudo contactar con la API de Gemini.";
        }

        $response = json_decode($result, true);
        
        // Verificar si hay error explícito en la respuesta JSON
        if (isset($response['error'])) {
            return "Error de Gemini: " . ($response['error']['message'] ?? 'Error desconocido');
        }
        
        // Extraer el texto de la respuesta candidata
        if (isset($response['candidates'][0]['content']['parts'][0]['text'])) {
            return $response['candidates'][0]['content']['parts'][0]['text'];
        } else {
            return "Error inesperado: Respuesta vacía o formato desconocido.";
        }
    }
}
