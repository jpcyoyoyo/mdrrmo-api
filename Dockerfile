# Dockerfile – builds the MDRRMO PHP REST API for Render (PHP 8.3 + Apache + PostgreSQL driver)
FROM php:8.3-apache

# 1. PostgreSQL driver for PHP + Apache rewrite module
RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev \
 && docker-php-ext-install pdo_pgsql \
 && a2enmod rewrite \
 && rm -rf /var/lib/apt/lists/*

# 2. Upload limit for the optional 5 MB incident photo
RUN printf 'upload_max_filesize=6M\npost_max_size=8M\nexpose_php=Off\n' > /usr/local/etc/php/conf.d/mdrrmo.ini

# 3. Web root = public/ ; application code src/ stays OUTSIDE the public folder
ENV APACHE_DOCUMENT_ROOT=/var/www/html
COPY public/ /var/www/html/
COPY src/ /var/www/src/
RUN chown -R www-data:www-data /var/www/html /var/www/src

# 4. Render gives the port in $PORT (default 10000)
RUN printf '#!/bin/sh\nPORT="${PORT:-10000}"\nsed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf\nsed -i "s/<VirtualHost \\*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf\nexec apache2-foreground\n' > /usr/local/bin/start-apache \
 && chmod +x /usr/local/bin/start-apache

EXPOSE 10000
CMD ["start-apache"]
