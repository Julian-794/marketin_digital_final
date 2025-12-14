# Script de inicio rápido para Marketing IA (Windows PowerShell)
# Autor: Tu Nombre
# Fecha: 2025-12-14

$ErrorActionPreference = "Stop"

Write-Host "=========================================" -ForegroundColor Cyan
Write-Host "🚀 Marketing IA - Inicio Rápido" -ForegroundColor Cyan
Write-Host "=========================================" -ForegroundColor Cyan
Write-Host ""

# Verificar que Docker esté instalado
try {
    docker --version | Out-Null
    Write-Host "✓ Docker está instalado" -ForegroundColor Green
} catch {
    Write-Host "❌ Error: Docker no está instalado" -ForegroundColor Red
    Write-Host "Por favor instala Docker Desktop desde: https://www.docker.com/products/docker-desktop"
    exit 1
}

# Verificar que Docker Compose esté instalado
try {
    docker-compose --version | Out-Null
    Write-Host "✓ Docker Compose está instalado" -ForegroundColor Green
} catch {
    Write-Host "❌ Error: Docker Compose no está instalado" -ForegroundColor Red
    exit 1
}

Write-Host ""

# Detener contenedores existentes
Write-Host "🛑 Deteniendo contenedores existentes..." -ForegroundColor Yellow
docker-compose down 2>$null
Write-Host ""

# Construir imágenes
Write-Host "🔨 Construyendo imágenes Docker..." -ForegroundColor Yellow
docker-compose build --no-cache
Write-Host ""

# Iniciar servicios
Write-Host "🚀 Iniciando servicios..." -ForegroundColor Yellow
docker-compose up -d
Write-Host ""

# Esperar a que MySQL esté listo
Write-Host "⏳ Esperando a que MySQL esté listo..." -ForegroundColor Yellow
Start-Sleep -Seconds 30

# Verificar que MySQL esté funcionando
Write-Host "🔍 Verificando MySQL..." -ForegroundColor Yellow
try {
    docker exec marketing_db mysqladmin ping -h localhost --silent
    Write-Host "✓ MySQL está funcionando" -ForegroundColor Green
} catch {
    Write-Host "❌ Error: MySQL no está respondiendo" -ForegroundColor Red
    exit 1
}
Write-Host ""

# Verificar que las tablas se crearon
Write-Host "🔍 Verificando tablas de la base de datos..." -ForegroundColor Yellow
try {
    docker exec marketing_db mysql -u marketing_user -pmarketing_pass marketing_automatizado -e "SHOW TABLES;" | Out-Null
    Write-Host "✓ Base de datos importada correctamente" -ForegroundColor Green
} catch {
    Write-Host "❌ Error: No se pudo importar la base de datos" -ForegroundColor Red
    exit 1
}
Write-Host ""

# Verificar que Apache esté funcionando
Write-Host "🔍 Verificando Apache..." -ForegroundColor Yellow
Start-Sleep -Seconds 5
try {
    $response = Invoke-WebRequest -Uri "http://localhost:8080" -UseBasicParsing -TimeoutSec 5
    Write-Host "✓ Apache está funcionando" -ForegroundColor Green
} catch {
    Write-Host "❌ Error: Apache no está respondiendo" -ForegroundColor Red
    exit 1
}
Write-Host ""

# Mostrar estado de los contenedores
Write-Host "📊 Estado de los contenedores:" -ForegroundColor Yellow
docker-compose ps
Write-Host ""

# Resumen final
Write-Host "=========================================" -ForegroundColor Green
Write-Host "✅ ¡Despliegue exitoso!" -ForegroundColor Green
Write-Host "=========================================" -ForegroundColor Green
Write-Host ""
Write-Host "🌐 Aplicación Web:" -ForegroundColor Cyan
Write-Host "   http://localhost:8080"
Write-Host ""
Write-Host "🗄️ phpMyAdmin:" -ForegroundColor Cyan
Write-Host "   http://localhost:8081"
Write-Host ""
Write-Host "🔐 Credenciales de prueba:" -ForegroundColor Cyan
Write-Host "   Email: admin@marketing.com"
Write-Host "   Password: admin123"
Write-Host ""
Write-Host "📊 Ver logs:" -ForegroundColor Cyan
Write-Host "   docker-compose logs -f"
Write-Host ""
Write-Host "🛑 Detener servicios:" -ForegroundColor Cyan
Write-Host "   docker-compose down"
Write-Host ""
Write-Host "=========================================" -ForegroundColor Green

# Abrir navegador automáticamente
Write-Host ""
Write-Host "🌐 Abriendo navegador..." -ForegroundColor Yellow
Start-Process "http://localhost:8080"
