#!/bin/sh
set -e
cd /var/www/html
PORT="${PORT:-80}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
if [ -z "$APP_KEY" ]; then php artisan key:generate --force; fi
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then touch database/database.sqlite; fi
php artisan migrate --force
if [ "${SEED_DEMO:-false}" = "true" ]; then php artisan db:seed --force; fi
php artisan config:cache
php artisan route:cache
chown -R www-data:www-data storage bootstrap/cache database
exec "$@"
