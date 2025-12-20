#!/bin/bash
set -e

echo "==================================="
echo "Iniciando servicios del contenedor"
echo "==================================="

# Configurar MySQL
echo "Configurando MySQL..."
mkdir -p /var/run/mysqld
chown -R mysql:mysql /var/run/mysqld
chmod 755 /var/run/mysqld

# Variable para saber si es primera inicialización
FIRST_RUN=false

# Inicializar MySQL si es necesario
if [ ! -d "/var/lib/mysql/mysql" ]; then
    echo "Inicializando base de datos MySQL..."
    mysqld --initialize-insecure --user=mysql --datadir=/var/lib/mysql
    FIRST_RUN=true
fi

# Iniciar MySQL en segundo plano
echo "Iniciando MySQL..."
mysqld --user=mysql --datadir=/var/lib/mysql --skip-networking=0 &
MYSQL_PID=$!

# Esperar a que MySQL esté listo
echo "Esperando a que MySQL esté listo..."
for i in {30..0}; do
    if mysqladmin ping --silent; then
        break
    fi
    echo "MySQL no está listo aún. Esperando... ($i)"
    sleep 2
done

if [ "$i" = 0 ]; then
    echo "Error: MySQL no se inició correctamente"
    exit 1
fi

echo "MySQL está listo!"

# Configurar autenticación de MySQL (siempre, para evitar problemas de plugin)
echo "Configurando autenticación de MySQL..."

# Esperar a que MySQL esté realmente listo (bucle robusto)
echo "Esperando a que MySQL acepte conexiones..."
MAX_RETRIES=30
count=0
while [ $count -lt $MAX_RETRIES ]; do
    if mysql -u root -e "SELECT 1;" &>/dev/null; then
        echo "MySQL disponible (sin contraseña)."
        break
    fi
    
    if mysql -u root -p"${MYSQL_ROOT_PASSWORD:-rootpassword}" -e "SELECT 1;" &>/dev/null; then
        echo "MySQL disponible (con contraseña)."
        break
    fi
    
    echo "Esperando a MySQL... ($count/$MAX_RETRIES)"
    sleep 2
    count=$((count+1))
done

if [ $count -eq $MAX_RETRIES ]; then
    echo "Error: MySQL no respondió después de 60 segundos."
    # No salimos, intentamos continuar por si acaso
fi

# Intentar configurar autenticación
# Primero intentamos conectar sin contraseña (instalación fresca)
if mysql -u root -e "SELECT 1;" &>/dev/null; then
    echo "Configurando root password..."
    mysql -u root <<-EOSQL
        ALTER USER 'root'@'localhost' IDENTIFIED VIA mysql_native_password USING PASSWORD('${MYSQL_ROOT_PASSWORD:-rootpassword}');
        CREATE USER IF NOT EXISTS 'root'@'%' IDENTIFIED BY '${MYSQL_ROOT_PASSWORD:-rootpassword}';
        GRANT ALL PRIVILEGES ON *.* TO 'root'@'localhost' WITH GRANT OPTION;
        GRANT ALL PRIVILEGES ON *.* TO 'root'@'%' WITH GRANT OPTION;
        FLUSH PRIVILEGES;
EOSQL
else
    # Si falla, asumimos que ya tiene contraseña y solo actualizamos privilegios
    echo "Actualizando privilegios (con password)..."
    mysql -u root -p"${MYSQL_ROOT_PASSWORD:-rootpassword}" <<-EOSQL
        ALTER USER 'root'@'localhost' IDENTIFIED VIA mysql_native_password USING PASSWORD('${MYSQL_ROOT_PASSWORD:-rootpassword}');
        CREATE USER IF NOT EXISTS 'root'@'%' IDENTIFIED BY '${MYSQL_ROOT_PASSWORD:-rootpassword}';
        GRANT ALL PRIVILEGES ON *.* TO 'root'@'localhost' WITH GRANT OPTION;
        GRANT ALL PRIVILEGES ON *.* TO 'root'@'%' WITH GRANT OPTION;
        FLUSH PRIVILEGES;
EOSQL
fi

echo "Autenticación de MySQL configurada correctamente!"

# Verificar si la base de datos existe
DB_EXISTS=$(mysql -u root -p"${MYSQL_ROOT_PASSWORD:-rootpassword}" -e "SHOW DATABASES LIKE 'marketing_automatizado';" | grep "marketing_automatizado" > /dev/null; echo "$?")

if [ "$DB_EXISTS" -eq 0 ]; then
    echo "La base de datos 'marketing_automatizado' ya existe."
else
    echo "Creando base de datos 'marketing_automatizado'..."
    mysql -u root -p"${MYSQL_ROOT_PASSWORD:-rootpassword}" -e "CREATE DATABASE marketing_automatizado;"
    
    # Importar script SQL si existe
    if [ -f "/var/www/html/database/marketing_automatizado_15DIC25.sql" ]; then
        echo "Importando esquema inicial..."
        mysql -u root -p"${MYSQL_ROOT_PASSWORD:-rootpassword}" marketing_automatizado < /var/www/html/database/marketing_automatizado_15DIC25.sql
        echo "Base de datos importada correctamente."
    else
        echo "Advertencia: No se encontró el script SQL de inicialización."
    fi
fi

# Crear archivo .env si no existe o actualizarlo
if [ ! -f "/var/www/html/.env" ]; then
    echo "Creando archivo .env..."
    
    # Limpiar saltos de línea y retornos de carro de las variables de entorno
    # Limpieza AGRESIVA: Mantener solo caracteres alfanuméricos y guiones (formato típico de Google API Key)
    CLEAN_GEMINI_KEY=$(echo "${GEMINI_API_KEY:-}" | tr -cd '[:alnum:]-_')
    CLEAN_OPENAI_KEY=$(echo "${OPENAI_API_KEY:-}" | tr -cd '[:alnum:]-_')
    CLEAN_CLAUDE_KEY=$(echo "${CLAUDE_API_KEY:-}" | tr -cd '[:alnum:]-_')
    CLEAN_META_KEY=$(echo "${META_API_KEY:-}" | tr -cd '[:alnum:]-_')
    
    cat > /var/www/html/.env <<-EOF
# Configuración de Base de Datos
DB_HOST=localhost
DB_PORT=3306
DB_NAME=marketing_automatizado
DB_USER=root
DB_PASS=${MYSQL_ROOT_PASSWORD:-rootpassword}

# Configuración de la Aplicación
APP_ENV=production
APP_DEBUG=false

# API Keys
GEMINI_API_KEY=${CLEAN_GEMINI_KEY}
OPENAI_API_KEY=${CLEAN_OPENAI_KEY}
CLAUDE_API_KEY=${CLEAN_CLAUDE_KEY}
META_API_KEY=${CLEAN_META_KEY}
EOF
    chown www-data:www-data /var/www/html/.env
fi

echo "==================================="
echo "Iniciando Apache..."
echo "==================================="

# Iniciar Apache en primer plano
exec apache2-foreground
