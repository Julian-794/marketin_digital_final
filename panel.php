<?php
/**
 * Panel Principal de Usuario
 * 
 * Página protegida que requiere autenticación.
 * Muestra el nombre del usuario y opciones de navegación.
 * 
 * @version 2.0
 */
session_start();

// Verificación de sesión: Redirigir a login si no está autenticado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Obtener datos del usuario de la sesión
$nombreUsuario = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario');
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Panel de Marketing IA</title>
<link rel="stylesheet" href="css/estilos2.css">

<style>
  /* Barra de navegación - Arriba a la derecha */
  .navbar {
    position: fixed;
    top: 20px;
    right: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 12px 20px;
    background: rgba(255, 255, 255, 0.08);
    backdrop-filter: blur(15px);
    border-radius: 50px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    z-index: 1000;
    transition: all 0.3s ease;
  }

  .navbar:hover {
    background: rgba(255, 255, 255, 0.12);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
  }

  .user-info {
    font-weight: 600;
    color: #27F29B;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .user-info i {
    font-size: 18px;
  }

  .btn-logout {
    padding: 8px 16px;
    font-size: 13px;
    background: rgba(255, 68, 68, 0.15);
    border: 1px solid rgba(255, 68, 68, 0.4);
    color: #ffcccc;
    border-radius: 20px;
    text-decoration: none;
    transition: all 0.3s ease;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 6px;
  }

  .btn-logout:hover {
    background: rgba(255, 68, 68, 0.3);
    color: #fff;
    border-color: rgba(255, 68, 68, 0.6);
    transform: translateY(-2px);
  }

  /* Responsive Design */
  @media (max-width: 768px) {
    .navbar {
      top: 10px;
      right: 10px;
      left: 10px;
      justify-content: space-between;
      padding: 10px 15px;
      border-radius: 15px;
    }

    .user-info {
      font-size: 12px;
    }

    .user-info span {
      display: none; /* Ocultar "Hola," en móvil */
    }

    .btn-logout {
      padding: 6px 12px;
      font-size: 12px;
    }

    .btn-logout span {
      display: none; /* Mostrar solo icono en móvil */
    }
  }

  @media (max-width: 480px) {
    .navbar {
      gap: 10px;
      padding: 8px 12px;
    }

    .user-info {
      font-size: 11px;
    }
  }
</style>

</head>
<body>

<!-- Barra de navegación -->
<nav class="navbar">
  <span class="user-info">
    <i class="fa-solid fa-user-circle"></i>
    <span>Hola,</span> <?php echo $nombreUsuario; ?>
  </span>
  
  <a href="controlador/logout.php" class="btn-logout">
    <i class="fa-solid fa-right-from-bracket"></i>
    <span>Cerrar Sesión</span>
  </a>
</nav>


<!-- Contenido principal -->
<div class="app-container">

  <h1>¡BIENVENIDO A TU PLATAFORMA <br> DE MARKETING AUTOMATIZADO!</h1>

  <div class="avatar">
    <img src="img/avatar.png" alt="Avatar de usuario">
  </div>

  <div class="buttons">
    <button class="btn btn-blue" onclick="location.href='estrategia.html'">
      <i class="fa-solid fa-rocket"></i>
      CAMPAÑA PRELIMINAR
    </button>

    <button class="btn btn-green" onclick="location.href='analizar_resultados.html'">
      <i class="fa-solid fa-chart-bar"></i>
      ANALIZAR RESULTADOS
    </button>

    <button class="btn btn-yellow" onclick="location.href='chatbot.html'">
      <i class="fa-solid fa-comments"></i>
      CHATBOT
    </button>
  </div>

</div>

<!-- Font Awesome para iconos -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/js/all.min.js"></script>
</body>
</html>
