FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends \
    libsqlite3-dev libpq-dev libzip-dev libpng-dev libonig-dev libxml2-dev libicu-dev unzip git \
 && docker-php-ext-install pdo_sqlite pdo_pgsql mbstring xml zip gd intl bcmath \
 && a2enmod rewrite && rm -rf /var/lib/apt/lists/*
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
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
