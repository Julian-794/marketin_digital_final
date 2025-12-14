<?php 
/**
 * Página de Inicio de Sesión
 * 
 * Permite a los usuarios autenticarse en el sistema.
 * Muestra mensajes de error y éxito mediante sesiones PHP.
 * 
 * @version 2.0
 */
session_start(); 
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Iniciar Sesión - Marketing IA</title>

<!-- Font Awesome (iconos) -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<link rel="stylesheet" href="css/login.css">
</head>

<body>
<div class="center">
  <div class="title-wrapper">
    <h1>¡BIENVENIDO!</h1>
    <h2>INICIA SESIÓN PARA COMENZAR</h2>
  </div>
  <div class="glass-box">
    <h2>Iniciar Sesión</h2>

    <?php if(isset($_SESSION['error'])): ?>
      <div class="alert alert-error">
        <i class="fa-solid fa-circle-exclamation"></i>
        <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
      </div>
    <?php endif; ?>

    <?php if(isset($_SESSION['success'])): ?>
      <div class="alert alert-success">
        <i class="fa-solid fa-circle-check"></i>
        <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
      </div>
    <?php endif; ?>

    <form action="controlador/auth_controller.php" method="POST">
      <input type="hidden" name="accion" value="login">

      <div class="input-group">
        <i class="fa-solid fa-envelope"></i>
        <input type="email" name="email" placeholder="Correo electrónico" required autocomplete="email">
      </div>

      <div class="input-group">
        <i class="fa-solid fa-lock"></i>
        <input type="password" name="password" placeholder="Contraseña" required autocomplete="current-password">
      </div>

      <button class="btn" type="submit">Entrar</button>
      <button class="btn secondary" type="button" onclick="location.href='registro.php'">
        Registrarse
      </button>
    </form>
  </div>
</div>
</body>
</html>
