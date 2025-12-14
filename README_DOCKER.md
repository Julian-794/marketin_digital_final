# 🚀 Marketing IA - Despliegue con Docker y Jenkins

Sistema automatizado de marketing con IA, containerizado con Docker y CI/CD con Jenkins.

## 📋 Requisitos Previos

- Docker Desktop (Windows/Mac) o Docker Engine (Linux)
- Docker Compose
- Jenkins (opcional, para CI/CD)
- Git

## 🏗️ Arquitectura

```
┌─────────────────────────────────────────────┐
│  Docker Compose                             │
├─────────────────────────────────────────────┤
│                                             │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐ │
│  │   Web    │  │  MySQL   │  │phpMyAdmin│ │
│  │ PHP/     │◄─┤          │◄─┤          │ │
│  │ Apache   │  │  Port    │  │  Port    │ │
│  │ Port 8080│  │  3306    │  │  8081    │ │
│  └──────────┘  └──────────┘  └──────────┘ │
│                      ▲                      │
│                      │                      │
│              ┌───────┴────────┐            │
│              │  init.sql      │            │
│              │  (Auto Import) │            │
│              └────────────────┘            │
└─────────────────────────────────────────────┘
```

## 🚀 Inicio Rápido

### Opción 1: Docker Compose (Manual)

```bash
# 1. Clonar el repositorio
git clone <tu-repositorio>
cd proyecto_marketing_ia_final

# 2. Construir y levantar los contenedores
docker-compose up -d

# 3. Verificar que los contenedores estén corriendo
docker-compose ps

# 4. Ver logs (opcional)
docker-compose logs -f
```

**¡Listo!** La aplicación estará disponible en:

- **Aplicación Web**: http://localhost:8080
- **phpMyAdmin**: http://localhost:8081
- **MySQL**: localhost:3306

### Opción 2: Jenkins CI/CD (Automatizado)

```bash
# 1. Configurar Jenkins
# - Instalar plugins: Docker, Docker Compose, Git
# - Crear un nuevo Pipeline Job
# - Configurar SCM: Git con tu repositorio
# - Pipeline script from SCM: Jenkinsfile

# 2. Ejecutar el pipeline
# Jenkins automáticamente:
# - Construirá la imagen Docker
# - Importará la base de datos
# - Desplegará la aplicación
# - Ejecutará health checks
```

## 📁 Estructura de Archivos

```
proyecto_marketing_ia_final/
├── Dockerfile                 # Imagen de la aplicación
├── docker-compose.yml         # Orquestación de servicios
├── Jenkinsfile               # Pipeline de CI/CD
├── .dockerignore             # Archivos excluidos de Docker
├── database/
│   └── init.sql              # ⭐ Script de inicialización de BD
├── controlador/              # Controladores PHP
├── css/                      # Estilos
├── img/                      # Imágenes
├── Recursos/
│   └── Entregables/          # Archivos generados
└── vendor/                   # Dependencias de Composer
```

## 🗄️ Base de Datos

### Importación Automática

La base de datos se importa **automáticamente** al iniciar el contenedor de MySQL gracias a:

```yaml
# En docker-compose.yml
volumes:
  - ./database/init.sql:/docker-entrypoint-initdb.d/init.sql
```

### Tablas Creadas

- `usuarios` - Usuarios del sistema
- `campanias` - Campañas de marketing
- `entregables` - PDFs, imágenes, ZIPs generados
- `agentes_ia` - Configuración de agentes IA

### Usuario de Prueba

```
Email: admin@marketing.com
Password: admin123
```

## 🔧 Comandos Útiles

### Docker Compose

```bash
# Iniciar servicios
docker-compose up -d

# Detener servicios
docker-compose down

# Ver logs
docker-compose logs -f web
docker-compose logs -f db

# Reiniciar un servicio
docker-compose restart web

# Reconstruir imagen
docker-compose build --no-cache

# Eliminar todo (incluyendo volúmenes)
docker-compose down -v
```

### Docker

```bash
# Ver contenedores corriendo
docker ps

# Entrar a un contenedor
docker exec -it marketing_web bash
docker exec -it marketing_db bash

# Ver logs de un contenedor
docker logs marketing_web

# Verificar BD
docker exec marketing_db mysql -u marketing_user -pmarketing_pass -e "SHOW DATABASES;"
```

### MySQL

```bash
# Conectarse a MySQL desde el contenedor
docker exec -it marketing_db mysql -u marketing_user -pmarketing_pass marketing_automatizado

# Exportar base de datos
docker exec marketing_db mysqldump -u marketing_user -pmarketing_pass marketing_automatizado > backup.sql

# Importar base de datos
docker exec -i marketing_db mysql -u marketing_user -pmarketing_pass marketing_automatizado < backup.sql

# Ver tablas
docker exec marketing_db mysql -u marketing_user -pmarketing_pass marketing_automatizado -e "SHOW TABLES;"
```

## 🔐 Variables de Entorno

Puedes personalizar las credenciales editando `docker-compose.yml`:

```yaml
environment:
  MYSQL_ROOT_PASSWORD: tu_password_root
  MYSQL_DATABASE: tu_base_de_datos
  MYSQL_USER: tu_usuario
  MYSQL_PASSWORD: tu_password
```

## 🧪 Testing

```bash
# Ejecutar tests (cuando estén configurados)
docker exec marketing_web php vendor/bin/phpunit

# Verificar sintaxis PHP
docker exec marketing_web php -l index.php
```

## 📊 Monitoreo

### Health Checks

```bash
# Verificar salud de MySQL
docker exec marketing_db mysqladmin ping -h localhost

# Verificar Apache
curl http://localhost:8080

# Ver estado de contenedores
docker-compose ps
```

### Logs

```bash
# Logs en tiempo real
docker-compose logs -f

# Logs de un servicio específico
docker-compose logs -f web
docker-compose logs -f db

# Últimas 100 líneas
docker-compose logs --tail=100
```

## 🔄 CI/CD con Jenkins

### Configuración de Jenkins

1. **Instalar Plugins**:

   - Docker Pipeline
   - Docker Compose Build Step
   - Git

2. **Crear Pipeline Job**:

   - Nuevo Item → Pipeline
   - Pipeline script from SCM
   - SCM: Git
   - Script Path: Jenkinsfile

3. **Configurar Webhooks** (opcional):
   - GitHub/GitLab webhook para builds automáticos

### Stages del Pipeline

1. ✅ Checkout - Clonar código
2. ✅ Validar Archivos - Verificar estructura
3. ✅ Detener Contenedores - Limpiar ambiente
4. ✅ Construir Imagen - Build de Docker
5. ✅ Tests - Ejecutar pruebas
6. ✅ Iniciar BD - Levantar MySQL
7. ✅ Verificar BD - Comprobar importación
8. ✅ Desplegar App - Levantar aplicación
9. ✅ Health Check - Verificar funcionamiento
10. ✅ Limpiar - Eliminar imágenes antiguas

## 🐛 Troubleshooting

### La BD no se importa

```bash
# Verificar que el archivo existe
ls -la database/init.sql

# Ver logs de MySQL
docker-compose logs db

# Forzar recreación
docker-compose down -v
docker-compose up -d
```

### Error de permisos en Recursos/

```bash
# Dar permisos al directorio
docker exec marketing_web chown -R www-data:www-data /var/www/html/Recursos
docker exec marketing_web chmod -R 755 /var/www/html/Recursos
```

### Composer no instala dependencias

```bash
# Instalar manualmente
docker exec marketing_web composer install
```

### Puerto ya en uso

```bash
# Cambiar puertos en docker-compose.yml
ports:
  - "8090:80"  # En lugar de 8080
```

## 📝 Notas Importantes

- ⚠️ **Producción**: Cambiar todas las contraseñas por defecto
- ⚠️ **Seguridad**: Usar variables de entorno para credenciales
- ⚠️ **Backups**: Configurar backups automáticos de la BD
- ⚠️ **SSL**: Configurar HTTPS para producción

## 🤝 Contribuir

1. Fork el proyecto
2. Crear rama feature (`git checkout -b feature/AmazingFeature`)
3. Commit cambios (`git commit -m 'Add AmazingFeature'`)
4. Push a la rama (`git push origin feature/AmazingFeature`)
5. Abrir Pull Request

## 📄 Licencia

Este proyecto está bajo la Licencia MIT.

## 👥 Autor

Tu Nombre - [@tu_usuario](https://github.com/tu_usuario)

---

**¿Necesitas ayuda?** Abre un issue en GitHub.
