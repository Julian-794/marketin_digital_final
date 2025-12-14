<?php
session_start();
require_once 'Conexion.php';

/**
 * Controlador de Autenticación
 * 
 * Maneja el registro de usuarios y el inicio de sesión.
 * Implementa validaciones de seguridad y manejo de errores robusto.
 * 
 * @version 2.0
 * @author Marketing IA Team
 */

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $accion = $_POST['accion'] ?? ''; 
    
    // Validar que la acción sea válida
    if (!in_array($accion, ['registrar', 'login'])) {
        $_SESSION['error'] = "Acción no válida.";
        header("Location: ../login.php");
        exit();
    }
    
    try {
        $pdo = Conexion::conectar();
    } catch (Exception $e) {
        error_log("Error de conexión a BD: " . $e->getMessage());
        $_SESSION['error'] = "Error de conexión. Intente más tarde.";
        header("Location: ../login.php");
        exit();
    }

    // --- LÓGICA DE REGISTRO ---
    if ($accion == 'registrar') {
        $nombre = trim($_POST['nombre'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $confirm_password = trim($_POST['confirm_password'] ?? '');

        // Validación de campos vacíos
        if (empty($nombre) || empty($email) || empty($password) || empty($confirm_password)) {
            $_SESSION['error'] = "Todos los campos son obligatorios.";
            header("Location: ../registro.php");
            exit();
        }

        // Validación de formato de email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = "El formato del correo electrónico no es válido.";
            header("Location: ../registro.php");
            exit();
        }

        // Validación de longitud de contraseña
        if (strlen($password) < 6) {
            $_SESSION['error'] = "La contraseña debe tener al menos 6 caracteres.";
            header("Location: ../registro.php");
            exit();
        }

        // Validación: ¿Las contraseñas coinciden?
        if ($password !== $confirm_password) {
            $_SESSION['error'] = "Las contraseñas no coinciden.";
            header("Location: ../registro.php");
            exit();
        }

        // Verificar si el correo ya existe
        try {
            $stmt = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE email = :email");
            $stmt->execute([':email' => $email]);
            
            if ($stmt->rowCount() > 0) {
                $_SESSION['error'] = "El correo ya está registrado.";
                header("Location: ../registro.php");
                exit();
            }

            // Encriptar contraseña e insertar
            $passHash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre_completo, email, password_hash) VALUES (:nombre, :email, :pass)");
            
            if ($stmt->execute([':nombre' => $nombre, ':email' => $email, ':pass' => $passHash])) {
                $_SESSION['success'] = "¡Registro exitoso! Ya puedes iniciar sesión.";
                header("Location: ../login.php");
            } else {
                throw new Exception("Error al insertar usuario en la base de datos.");
            }
        } catch (Exception $e) {
            error_log("Error en registro: " . $e->getMessage());
            $_SESSION['error'] = "Error al registrar. Intente nuevamente.";
            header("Location: ../registro.php");
        }
        exit();
    } 
    
    // --- LÓGICA DE LOGIN ---
    elseif ($accion == 'login') {
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        // Validación de campos vacíos
        if (empty($email) || empty($password)) {
            $_SESSION['error'] = "Todos los campos son obligatorios.";
            header("Location: ../login.php");
            exit();
        }

        // Validación de formato de email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = "El formato del correo electrónico no es válido.";
            header("Location: ../login.php");
            exit();
        }

        try {
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = :email");
            $stmt->execute([':email' => $email]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($usuario && password_verify($password, $usuario['password_hash'])) {
                // Regenerar ID de sesión para prevenir session fixation
                session_regenerate_id(true);
                
                $_SESSION['usuario_id'] = $usuario['id_usuario'];
                $_SESSION['usuario_nombre'] = $usuario['nombre_completo'];
                $_SESSION['usuario_email'] = $usuario['email'];
                $_SESSION['usuario_rol'] = $usuario['rol'] ?? 'usuario';

                header("Location: ../panel.php"); 
                exit();
            } else {
                $_SESSION['error'] = "Correo o contraseña incorrectos.";
                header("Location: ../login.php");
                exit();
            }
        } catch (Exception $e) {
            error_log("Error en login: " . $e->getMessage());
            $_SESSION['error'] = "Error al iniciar sesión. Intente nuevamente.";
            header("Location: ../login.php");
            exit();
        }
    }
}
?>