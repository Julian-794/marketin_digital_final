<?php
/**
 * Interfaz IAProvider
 * 
 * Define el contrato que deben cumplir todos los proveedores de Inteligencia Artificial.
 * Esto asegura que el controlador pueda usar indistintamente Gemini, ChatGPT, Claude, etc.
 */
interface IAProvider {
    /**
     * Genera texto basado en un prompt.
     * 
     * @param string $prompt El texto de entrada para la IA.
     * @return string La respuesta generada por la IA o un mensaje de error.
     */
    public function generarTexto($prompt);
}
