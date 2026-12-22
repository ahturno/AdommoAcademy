#!/bin/sh
set -e
cd /var/www/html
PORT="${PORT:-80}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# .env না থাকলে example থেকে বানাও (আসল env var-ই অগ্রাধিকার পায়)
if [ ! -f .env ]; then cp .env.example .env; fi

# APP_KEY যাচাই: Laravel AES-256-CBC-র জন্য "base64:" + 32 byte লাগে।
# Render generateValue random string দেয় — invalid, প্রতিটা web request-এ
# "Unsupported cipher or incorrect key length" 500 হয় (/health সহ)।
# Invalid/খালি হলে সঠিক format-এ key বানিয়ে export করো, যাতে
# ADMIN_EMAIL/PASSWORD বা ঠিক APP_KEY ছাড়াও app ওঠে।
# স্থায়ী key চাইলে Render Environment-এ base64:... APP_KEY বসাও,
# নইলে প্রতিটা restart-এ নতুন key (login session ভাঙবে, data নয়)।
if ! php -r 'exit((isset($_SERVER["APP_KEY"]) && preg_match("/^base64:(.+)$/", $_SERVER["APP_KEY"], $m) && strlen(base64_decode($m[1], true) ?: "") === 32) ? 0 : 1);'; then
    APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
    export APP_KEY
    echo "APP_KEY missing/invalid format - generated a valid one for this boot."
fi

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache database
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then touch database/database.sqlite; fi
php artisan migrate --force
if [ "${SEED_DEMO:-false}" = "true" ]; then php artisan db:seed --force; fi
php artisan config:cache
php artisan route:cache
chown -R www-data:www-data storage bootstrap/cache database
exec "$@"
