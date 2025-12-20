# 🚀 Sistema de Automatización de Marketing con IA

Este proyecto es una plataforma web integral que utiliza Inteligencia Artificial (Google Gemini) para generar, gestionar y analizar estrategias de marketing digital completas.

Permite a los usuarios crear campañas detalladas simplemente conversando con un chatbot especializado, el cual estructura la información y genera entregables profesionales (PDFs, imágenes, briefings) de forma automática.

---

## ✨ Características Principales

- **🤖 Chatbot Inteligente**: Interfaz conversacional para levantar requerimientos de marketing (briefing).
- **🧠 Generación con IA**: Creación automática de estrategias, copies, segmentación de audiencia y planes de medios usando Google Gemini.
- **📊 Análisis de Resultados**: Dashboard con métricas clave de las campañas y ejecuciones de los agentes.
- **📂 Entregables Automáticos**: Generación de archivos PDF y visualizaciones gráficas de las estrategias.
- **🔐 Seguridad Integrada**: Sistema de login/registro con encriptación de contraseñas y protección de sesiones.
- **🐳 Dockerizado**: Despliegue sencillo y reproducible con todos los servicios necesarios (Apache, PHP, MySQL) en un solo contenedor.

---

## 🛠️ Tecnologías

- **Frontend**: HTML5, CSS3, JavaScript (Vanilla).
- **Backend**: PHP 8.2.
- **Base de Datos**: MySQL (MariaDB 10).
- **Infraestructura**: Docker & Docker Compose.
- **IA**: API de Google Gemini (Integración nativa).

---

## 📋 Requisitos Previos

Para ejecutar este proyecto necesitas:

1.  **Docker** y **Docker Compose** instalados.
2.  Una API Key de **Google Gemini**.

---

## 🚀 Instalación y Despliegue

### 1. Clonar el repositorio

```bash
git clone <tu-repositorio>
cd marketin_digital_final
```

### 2. Configurar Variables de Entorno

Copia el archivo de ejemplo y configura tus credenciales:

```bash
cp .env.example .env
```

Edita `.env` y agrega tu API Key:

```env
GEMINI_API_KEY=tu_clave_de_api_aqui
MYSQL_ROOT_PASSWORD=tu_contraseña_segura
```

### 3. Iniciar con Docker

```bash
docker-compose up -d --build
```

La aplicación estará disponible en: **http://localhost:8080**

> 📘 **Nota**: La base de datos se inicializa automáticamente en el primer arranque.

---

## 📖 Guía de Uso

### 1. Registro e Inicio de Sesión

Al entrar, serás redirigido al **Login**. Si es tu primera vez, usa el botón "Registrarse" para crear un usuario.

### 2. Dashboard Principal

El panel de control te da acceso rápido a las funciones principales:

- **Abrir Chatbot**: Para iniciar una nueva estrategia.
- **Abrir Campaña**: Para ver campañas existentes.
- **Cerrar Sesión**.

### 3. Creando una Campaña (Chatbot)

1.  Haz clic en **"Abrir Chatbot"**.
2.  Responde las preguntas del Agente de Estrategia Digital (nombre de campaña, objetivos, presupuesto, etc.).
3.  Al finalizar, haz clic en **"Generar Estrategia"**.
4.  El sistema guardará un borrador, procesará la información con IA y te redirigirá a los resultados.

### 4. Visualización de Estrategia

En la página de estrategia verás el plan completo generado por la IA, incluyendo:

- Resumen Ejecutivo.
- Público Objetivo.
- Canales y Presupuesto.
- Colores y Estilo Visual sugerido.

### 5. Análisis de Resultados

Accede a `Analizar Resultados` (desde el menú o dashboard) para ver:

- Estado de tus campañas (Borrador, Completada, Error).
- Historial de ejecuciones de la IA.
- Lista de entregables generados para descargar.

---

## 📂 Estructura del Proyecto

- `controlador/`: Lógica del backend (Auth, IA, Campañas).
- `modelo/`: Clases de acceso a datos (AgenteModel.php).
- `database/`: Scripts SQL de inicialización.
- `Recursos/`:
  - `Templates/`: Prompts base para los agentes XML.
  - `Entregables/`: Archivos generados por el sistema.
- `docker-compose.yml`: Definición de infraestructura.

---

## 🆘 Soporte

Si tienes problemas con la instalación, consulta el archivo `DOCKER_README.md` para detalles técnicos específicos sobre Docker y solución de errores comunes.

---

## 📄 Licencia

© 2025 Todo Academy. Todos los derechos reservados.
