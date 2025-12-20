<?php
/**
 * Controlador de Verificación de Sesión
 * 
 * Verifica si el usuario tiene una sesión activa.
 * 
 * ENDPOINT: controlador/session_check.php
 * MÉTODO: GET
 * 
 * RESPUESTA:
 * {
 *   "authenticated": true/false,
 *   "user": { ... } // Solo si authenticated es true
 * }
 */

session_start();

header('Content-Type: application/json');

// Verificar si existe una sesión activa
if (isset($_SESSION['usuario_id']) && !empty($_SESSION['usuario_id'])) {
    // Usuario autenticado
    echo json_encode([
        'authenticated' => true,
        'user' => [
            'id' => $_SESSION['usuario_id'],
            'nombre' => $_SESSION['usuario_nombre'] ?? 'Usuario',
            'email' => $_SESSION['usuario_email'] ?? ''
        ]
    ]);
} else {
    // Usuario no autenticado
    echo json_encode([
        'authenticated' => false
    ]);
}
?>
