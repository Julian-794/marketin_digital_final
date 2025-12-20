/**
 * Utilidad de Protección de Sesión
 *
 * Verifica automáticamente si el usuario está autenticado.
 * Si no lo está, redirige a la página de login.
 *
 * USO: Incluir este script en cualquier página que requiera autenticación:
 * <script src="js/session-guard.js"></script>
 */

(function () {
  "use strict";

  // Verificar sesión al cargar la página
  async function verificarSesion() {
    try {
      const response = await fetch("controlador/session_check.php", {
        method: "GET",
        credentials: "same-origin", // Incluir cookies de sesión
      });

      const data = await response.json();

      if (!data.authenticated) {
        // Usuario no autenticado, redirigir a login
        console.warn("Sesión no válida. Redirigiendo a login...");

        // Guardar la URL actual para redirigir después del login
        const currentUrl = window.location.pathname + window.location.search;
        sessionStorage.setItem("redirect_after_login", currentUrl);

        // Redirigir a login
        window.location.href = "login.php";
      } else {
        // Usuario autenticado, opcional: guardar datos en sessionStorage
        sessionStorage.setItem("user_id", data.user.id);
        sessionStorage.setItem("user_name", data.user.nombre);
        sessionStorage.setItem("user_email", data.user.email);

        console.log("Sesión válida:", data.user.nombre);
      }
    } catch (error) {
      console.error("Error al verificar sesión:", error);
      // En caso de error, redirigir a login por seguridad
      window.location.href = "login.php";
    }
  }

  // Ejecutar verificación inmediatamente
  verificarSesion();

  // Opcional: Verificar sesión periódicamente (cada 5 minutos)
  setInterval(verificarSesion, 5 * 60 * 1000);

  // Exponer función para cerrar sesión
  window.cerrarSesion = function () {
    fetch("controlador/logout.php", {
      method: "POST",
      credentials: "same-origin",
    })
      .then(() => {
        sessionStorage.clear();
        window.location.href = "login.php";
      })
      .catch((error) => {
        console.error("Error al cerrar sesión:", error);
        // Redirigir de todos modos
        window.location.href = "login.php";
      });
  };
})();
