FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends \
    libsqlite3-dev libpq-dev libzip-dev libpng-dev libonig-dev libxml2-dev libicu-dev unzip git \
 && docker-php-ext-install pdo_sqlite pdo_pgsql mbstring xml zip gd intl bcmath opcache \
 && a2enmod rewrite && rm -rf /var/lib/apt/lists/*
# Small free-tier container (512MB): Filament dashboard peaks near the
# default 128M PHP limit, and Apache's default worker count can OOM the
# box -> 500 on /admin. Opcache + a 256M limit + few workers keep it up.
RUN printf 'memory_limit=256M\nopcache.enable=1\nopcache.memory_consumption=96\nopcache.max_accelerated_files=20000\nopcache.validate_timestamps=0\n' > /usr/local/etc/php/conf.d/adommo.ini \
 && printf '<IfModule mpm_prefork_module>\n StartServers 1\n MinSpareServers 1\n MaxSpareServers 2\n MaxRequestWorkers 3\n MaxConnectionsPerChild 500\n</IfModule>\n' >> /etc/apache2/apache2.conf
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction \
 && sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf \
 && printf '<Directory /var/www/html/public>\n AllowOverride All\n Require all granted\n</Directory>\n' >> /etc/apache2/apache2.conf \
 && printf 'LimitRequestFieldSize 65536\nLimitRequestLine 65536\nLimitRequestFields 200\n' >> /etc/apache2/apache2.conf \
 && mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache database \
 && chown -R www-data:www-data storage bootstrap/cache database
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh
EXPOSE 8080
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
