<?php

require_once 'IAProvider.php';

/**
 * Proveedor para Anthropic (Claude)
 * 
 * Implementa la conexión con la API de Anthropic para usar modelos Claude.
 */
class ClaudeProvider implements IAProvider {
    private $apiKey;
    private $model;

    public function __construct($apiKey, $model = 'claude-3-opus-20240229') {
        $this->apiKey = $apiKey;
        $this->model = $model;
    }

    public function generarTexto($prompt) {
        $url = "https://api.anthropic.com/v1/messages";

        $data = [
            "model" => $this->model,
            "max_tokens" => 1024,
            "messages" => [
                ["role" => "user", "content" => $prompt]
            ]
        ];

        $options = [
            'http' => [
                'header'  => [
                    "x-api-key: {$this->apiKey}",
                    "anthropic-version: 2023-06-01",
                    "content-type: application/json"
                ],
                'method'  => 'POST',
                'content' => json_encode($data)
            ]
        ];

        $context  = stream_context_create($options);
        $result = @file_get_contents($url, false, $context);

        if ($result === FALSE) {
            return "Error al conectar con Claude.";
        }

        $response = json_decode($result, true);
        
        if (isset($response['content'][0]['text'])) {
            return $response['content'][0]['text'];
        } else {
            return "Error al procesar la respuesta de Claude.";
        }
    }
}
