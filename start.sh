#!/bin/bash

# Script de inicio rápido para Marketing IA
# Autor: Tu Nombre
# Fecha: 2025-12-14

set -e  # Salir si hay algún error

echo "========================================="
echo "🚀 Marketing IA - Inicio Rápido"
echo "========================================="
echo ""

# Colores para output
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m' # No Color

# Verificar que Docker esté instalado
if ! command -v docker &> /dev/null; then
    echo -e "${RED}❌ Error: Docker no está instalado${NC}"
    echo "Por favor instala Docker Desktop desde: https://www.docker.com/products/docker-desktop"
    exit 1
fi

# Verificar que Docker Compose esté instalado
if ! command -v docker-compose &> /dev/null; then
    echo -e "${RED}❌ Error: Docker Compose no está instalado${NC}"
    exit 1
fi

echo -e "${GREEN}✓ Docker y Docker Compose están instalados${NC}"
echo ""

# Detener contenedores existentes
echo -e "${YELLOW}🛑 Deteniendo contenedores existentes...${NC}"
docker-compose down 2>/dev/null || true
echo ""

# Construir imágenes
echo -e "${YELLOW}🔨 Construyendo imágenes Docker...${NC}"
docker-compose build --no-cache
echo ""

# Iniciar servicios
echo -e "${YELLOW}🚀 Iniciando servicios...${NC}"
docker-compose up -d
echo ""

# Esperar a que MySQL esté listo
echo -e "${YELLOW}⏳ Esperando a que MySQL esté listo...${NC}"
sleep 30

# Verificar que MySQL esté funcionando
echo -e "${YELLOW}🔍 Verificando MySQL...${NC}"
if docker exec marketing_db mysqladmin ping -h localhost --silent; then
    echo -e "${GREEN}✓ MySQL está funcionando${NC}"
else
    echo -e "${RED}❌ Error: MySQL no está respondiendo${NC}"
    exit 1
fi
echo ""

# Verificar que las tablas se crearon
echo -e "${YELLOW}🔍 Verificando tablas de la base de datos...${NC}"
docker exec marketing_db mysql -u marketing_user -pmarketing_pass marketing_automatizado -e "SHOW TABLES;" > /dev/null 2>&1
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ Base de datos importada correctamente${NC}"
else
    echo -e "${RED}❌ Error: No se pudo importar la base de datos${NC}"
    exit 1
fi
echo ""

# Verificar que Apache esté funcionando
echo -e "${YELLOW}🔍 Verificando Apache...${NC}"
sleep 5
if curl -f http://localhost:8080 > /dev/null 2>&1; then
    echo -e "${GREEN}✓ Apache está funcionando${NC}"
else
    echo -e "${RED}❌ Error: Apache no está respondiendo${NC}"
    exit 1
fi
echo ""

# Mostrar estado de los contenedores
echo -e "${YELLOW}📊 Estado de los contenedores:${NC}"
docker-compose ps
echo ""

# Resumen final
echo "========================================="
echo -e "${GREEN}✅ ¡Despliegue exitoso!${NC}"
echo "========================================="
echo ""
echo "🌐 Aplicación Web:"
echo "   http://localhost:8080"
echo ""
echo "🗄️ phpMyAdmin:"
echo "   http://localhost:8081"
echo ""
echo "🔐 Credenciales de prueba:"
echo "   Email: admin@marketing.com"
echo "   Password: admin123"
echo ""
echo "📊 Ver logs:"
echo "   docker-compose logs -f"
echo ""
echo "🛑 Detener servicios:"
echo "   docker-compose down"
echo ""
echo "========================================="
