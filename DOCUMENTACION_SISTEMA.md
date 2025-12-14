# 📋 Sistema de Gestión de Campañas y Entregables

## 🎯 Resumen de Implementación

Se ha implementado un sistema completo para gestionar campañas de marketing y sus entregables, integrando:

- Base de datos (tablas `campanias` y `entregables`)
- Generación automática de archivos
- Generación de imágenes con IA
- Almacenamiento organizado por campaña

---

## 📁 Archivos Creados

### 1. **controlador/campania_controller.php**

Controlador para operaciones CRUD de campañas.

**Funcionalidades:**

- ✅ Crear campaña (obtiene `id_usuario` de la sesión automáticamente)
- ✅ Actualizar campaña
- ✅ Obtener campaña específica
- ✅ Listar campañas (con filtro por usuario)
- ✅ Eliminar campaña

**Endpoint:** `controlador/campania_controller.php`

**Ejemplo de uso:**

```javascript
const payload = {
  action: "crear",
  nombre: "Campaña de Verano 2024",
  descripcion: "Producto: Helados artesanales",
  objetivo_principal: "Aumentar ventas en temporada alta",
};

const response = await fetch("controlador/campania_controller.php", {
  method: "POST",
  headers: { "Content-Type": "application/json" },
  body: JSON.stringify(payload),
});
```

---

### 2. **controlador/entregable_controller.php**

Controlador para crear y gestionar entregables.

**Funcionalidades:**

- ✅ Crear entregables (informe + imágenes)
- ✅ Generar carpeta por campaña (usando ID)
- ✅ Nombrar archivos: `NombreCampaña-Tipo-Fecha.ext`
- ✅ Registrar en base de datos
- ✅ Generar imágenes con Pollinations.ai

**Endpoint:** `controlador/entregable_controller.php`

**Ejemplo de uso:**

```javascript
const payload = {
  action: "crear_entregables",
  id_campania: 1,
  nombre_campania: "Campaña Verano",
  contenido_informe: "Contenido del informe...",
  image_prompts: [
    "Professional summer marketing campaign",
    "Modern ice cream advertising visual",
    "Creative social media content for summer",
  ],
};
```

---

### 3. **chatbot.html (Actualizado)**

Flujo completo de generación de campaña.

**Proceso al hacer clic en "Generar estrategia":**

1. **Guardar campaña en BD**

   - Crea registro en tabla `campanias`
   - Obtiene `id_campania`

2. **Generar informe con IA**

   - Envía datos a `ia_controller.php`
   - Recibe informe estratégico

3. **Generar prompts visuales**

   - Solicita a IA prompts para imágenes
   - Obtiene 3 prompts creativos

4. **Crear entregables**

   - Guarda informe como archivo `.txt`
   - Descarga 3 imágenes de Pollinations.ai
   - Registra todo en tabla `entregables`

5. **Descargar y redirigir**
   - Descarga informe al usuario
   - Redirige a `estrategia.html`

---

## 📊 Estructura de Base de Datos

### Tabla: `campanias`

```sql
id_campania         INT AUTO_INCREMENT PRIMARY KEY
id_usuario          INT (desde sesión)
nombre              VARCHAR(150)
descripcion         TEXT
objetivo_principal  VARCHAR(255)
estado              VARCHAR(50) DEFAULT 'borrador'
fecha_inicio        DATE
fecha_fin           DATE
creado_en           DATETIME DEFAULT CURRENT_TIMESTAMP
actualizado_en      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
```

### Tabla: `entregables`

```sql
id_entregable   INT AUTO_INCREMENT PRIMARY KEY
id_campania     INT (FK a campanias)
titulo          VARCHAR(200)
tipo            VARCHAR(100) ('pdf' o 'imagen')
contenido       LONGTEXT
ruta_archivo    VARCHAR(300)
creado_en       DATETIME DEFAULT CURRENT_TIMESTAMP
```

---

## 📂 Estructura de Archivos

```
proyecto_marketing_ia_final 3/
├── controlador/
│   ├── campania_controller.php      ← NUEVO
│   ├── entregable_controller.php    ← NUEVO
│   ├── ia_controller.php
│   └── Conexion.php
├── entregables/                      ← NUEVO
│   ├── .htaccess                     ← Protección
│   ├── README.md                     ← Documentación
│   ├── 1/                            ← Carpeta por campaña
│   │   ├── Campaña-Informe-2025-12-14.txt
│   │   ├── Campaña-Imagen1-2025-12-14.jpg
│   │   ├── Campaña-Imagen2-2025-12-14.jpg
│   │   └── Campaña-Imagen3-2025-12-14.jpg
│   └── 2/
│       └── ...
└── chatbot.html                      ← ACTUALIZADO
```

---

## 🔄 Flujo Completo

```
Usuario completa chatbot
         ↓
Clic en "Generar estrategia"
         ↓
┌────────────────────────────────────┐
│ 1. Guardar en tabla `campanias`   │
│    - nombre, descripción, objetivo │
│    - estado: 'borrador'            │
│    - Retorna: id_campania          │
└────────────────────────────────────┘
         ↓
┌────────────────────────────────────┐
│ 2. Generar informe con IA          │
│    - Envía datos del chatbot       │
│    - Recibe informe estratégico    │
└────────────────────────────────────┘
         ↓
┌────────────────────────────────────┐
│ 3. Generar prompts visuales        │
│    - Solicita prompts a IA         │
│    - Obtiene 3 descripciones       │
└────────────────────────────────────┘
         ↓
┌────────────────────────────────────┐
│ 4. Crear entregables               │
│    - Crea carpeta: entregables/ID/ │
│    - Guarda informe.txt            │
│    - Descarga 3 imágenes (IA)      │
│    - Registra en tabla entregables │
└────────────────────────────────────┘
         ↓
┌────────────────────────────────────┐
│ 5. Finalizar                       │
│    - Descarga informe al usuario   │
│    - Muestra mensajes de éxito     │
│    - Redirige a estrategia.html    │
└────────────────────────────────────┘
```

---

## 🎨 Generación de Imágenes

**Servicio:** Pollinations.ai (gratuito, sin API key)

**URL:** `https://image.pollinations.ai/prompt/{PROMPT}?width=1200&height=800&nologo=true&seed={RANDOM}`

**Características:**

- ✅ Sin límites de uso
- ✅ Alta calidad
- ✅ Sin marca de agua
- ✅ Respuesta rápida

---

## 🔐 Seguridad

1. **Autenticación:** `id_usuario` se obtiene de `$_SESSION['usuario_id']`
2. **Validación:** Todos los inputs se validan antes de guardar
3. **Sanitización:** Nombres de archivo se limpian de caracteres especiales
4. **Protección:** Carpeta `entregables/` protegida con `.htaccess`

---

## 📝 Nomenclatura de Archivos

**Formato:** `{NombreCampaña}-{Tipo}-{Fecha}.{ext}`

**Ejemplos:**

- `Campaña-Verano-2024-Informe-2025-12-14.txt`
- `Campaña-Verano-2024-Imagen1-2025-12-14.jpg`
- `Lanzamiento-Producto-Informe-2025-12-14.txt`

**Reglas:**

- Máximo 50 caracteres para el nombre
- Solo letras, números y guiones
- Espacios reemplazados por guiones
- Fecha en formato: YYYY-MM-DD

---

## ✅ Checklist de Funcionalidades

- [x] Guardar campaña en base de datos
- [x] Obtener id_usuario desde sesión
- [x] Generar informe con IA
- [x] Generar prompts para imágenes
- [x] Crear carpeta por campaña
- [x] Guardar archivo de informe
- [x] Descargar 3 imágenes con IA
- [x] Registrar entregables en BD
- [x] Nomenclatura correcta de archivos
- [x] Mensajes de progreso al usuario
- [x] Descarga automática del informe
- [x] Redirección a estrategia.html

---

## 🚀 Próximos Pasos (Sugeridos)

1. **Convertir TXT a PDF real** usando una librería PHP como TCPDF o DomPDF
2. **Panel de gestión** para ver todas las campañas y sus entregables
3. **Descarga masiva** de todos los entregables de una campaña
4. **Previsualización** de imágenes antes de guardar
5. **Edición** de campañas existentes
6. **Compartir** campañas con otros usuarios

---

## 📞 Soporte

Para cualquier duda o problema:

1. Revisar logs de PHP: `error_log()`
2. Verificar permisos de carpeta `entregables/`
3. Comprobar conexión a base de datos
4. Validar que las tablas existan

---

**Fecha de implementación:** 2025-12-14  
**Versión:** 1.0  
**Estado:** ✅ Completado
