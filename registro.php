<?php 
/**
 * Página de Registro de Usuarios
 * 
 * Permite a nuevos usuarios crear una cuenta en el sistema.
 * Incluye validación de contraseñas y mensajes de error.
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
<title>Crear Cuenta - Marketing IA</title>

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<link rel="stylesheet" href="css/registro.css">
</head>

<body>
<div class="center">
  <div class="title-wrapper">
    <h1>ÚNETE A LA PLATAFORMA</h1>
    <h2>DESBLOQUEA CONTENIDO EXCLUSIVO <BR> Y AUTOMATIZA TUS ACTIVIDADES</h2>
  </div>
  <div class="glass-box">
    <h2>Crear Cuenta</h2>

    <?php if(isset($_SESSION['error'])): ?>
      <div class="alert alert-error">
        <i class="fa-solid fa-circle-exclamation"></i>
        <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
      </div>
    <?php endif; ?>

    <form action="controlador/auth_controller.php" method="POST">
      <input type="hidden" name="accion" value="registrar">

      <div class="input-group">
        <i class="fa-solid fa-user"></i>
        <input type="text" name="nombre" placeholder="Nombre completo" required autocomplete="name">
      </div>

      <div class="input-group">
        <i class="fa-solid fa-envelope"></i>
        <input type="email" name="email" placeholder="Correo electrónico" required autocomplete="email">
      </div>

      <div class="input-group">
        <i class="fa-solid fa-lock"></i>
        <input type="password" name="password" placeholder="Contraseña (mín. 6 caracteres)" required autocomplete="new-password">
      </div>

      <div class="input-group">
        <i class="fa-solid fa-lock"></i>
        <input type="password" name="confirm_password" placeholder="Confirmar contraseña" required autocomplete="new-password">
      </div>

      <button class="btn" type="submit">Registrar</button>

     <div class="login-link" onclick="location.href='login.php'">
       Ya tengo cuenta
    </div>

    </form>
  </div>
</div>
</body>
</html>
