# Use official PHP with Apache
FROM php:8.4-apache

# Install system dependencies for PostgreSQL
RUN apt-get update && apt-get install -y \
    libpq-dev \
    && rm -rf /var/lib/apt/lists/*

# Install PostgreSQL extensions (pgsql + pdo_pgsql)
RUN docker-php-ext-install pgsql pdo pdo_pgsql

# Copy app to Apache document root
COPY index.php /var/www/html/
COPY .htaccess /var/www/html/
# Copy Apache config
COPY apache.conf /etc/apache2/conf-available/override.conf

# Enable the config
RUN a2enconf override && a2enmod rewrite

# Expose Apache
EXPOSE 80