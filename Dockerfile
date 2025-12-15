# Usar imagen oficial de PHP con Apache
FROM php:8.2-apache

# Instalar dependencias del sistema necesarias para las extensiones
RUN apt-get update && apt-get install -y \
    libzip-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libicu-dev \
    && rm -rf /var/lib/apt/lists/*

# Configurar extensión GD con soporte para JPEG y FreeType
RUN docker-php-ext-configure gd --with-freetype --with-jpeg

# Instalar extensiones de PHP necesarias
RUN docker-php-ext-install \
    pdo \
    pdo_mysql \
    mysqli \
    gd \
    zip \
    intl \
    exif \
    opcache

# Habilitar extensiones adicionales
RUN docker-php-ext-enable opcache

# Habilitar mod_rewrite de Apache
RUN a2enmod rewrite

# Instalar Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Establecer directorio de trabajo
WORKDIR /var/www/html

# Copiar archivos de la aplicación
COPY . /var/www/html/

# Instalar dependencias de Composer
RUN composer install --no-dev --optimize-autoloader

# Crear directorio para entregables y dar permisos
RUN mkdir -p /var/www/html/Recursos/Entregables && \
    chown -R www-data:www-data /var/www/html/Recursos && \
    chmod -R 755 /var/www/html/Recursos

# Configurar permisos
RUN chown -R www-data:www-data /var/www/html && \
    chmod -R 755 /var/www/html

# Exponer puerto 80
EXPOSE 80

# Comando por defecto
CMD ["apache2-foreground"]
