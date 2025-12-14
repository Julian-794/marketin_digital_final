<?php

require_once 'IAProvider.php';

/**
 * Proveedor para OpenAI (ChatGPT)
 * 
 * Implementación de ejemplo para conectar con la API de OpenAI.
 * Actualmente devuelve una respuesta simulada.
 */
class ChatGPTProvider implements IAProvider {
    private $apiKey;

    public function __construct($apiKey) {
        $this->apiKey = $apiKey;
    }

    public function generarTexto($prompt) {
        // TODO: Implementar llamada real a https://api.openai.com/v1/chat/completions
        return "Respuesta simulada de ChatGPT para: " . $prompt;
    }
}
