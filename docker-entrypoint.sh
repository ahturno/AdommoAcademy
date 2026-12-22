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
    # A random key per boot breaks every open page after a restart:
    # Livewire snapshot checksums and encrypted cookies were signed with
    # the old key, so the first click after redeploy returns 500 and
    # everyone is logged out. Derive a STABLE key from secrets that are
    # already in the environment instead, so restarts keep the same key.
    # (Best still: set a real APP_KEY in the Render dashboard.)
    APP_KEY="base64:$(php -r '$s = ($_SERVER["DB_PASSWORD"] ?? "") . "|" . ($_SERVER["ADMIN_PASSWORD"] ?? "") . "|" . ($_SERVER["APP_URL"] ?? "adommo-erp"); echo base64_encode(hash("sha256", $s, true));')"
    export APP_KEY
    echo "APP_KEY missing/invalid format - derived a stable key for this deployment."
fi

# Database guard: স্থায়ী database Supabase PostgreSQL। Blueprint sync বা
# পুরনো dashboard value DB_CONNECTION=sqlite করে দিলে অথচ DB_HOST /
# DB_DATABASE=postgres থেকে গেলে migrate fail করে (v6 deploy fail)।
# Postgres-এর চিহ্ন (DB_HOST বা DB_DATABASE=postgres) থাকলে pgsql জোর করো।
if [ "${DB_CONNECTION:-}" != "pgsql" ] && { [ -n "${DB_HOST:-}" ] || [ "${DB_DATABASE:-}" = "postgres" ]; }; then
    echo "DB_CONNECTION=${DB_CONNECTION:-<empty>} but Postgres settings present - forced to pgsql."
    DB_CONNECTION=pgsql
    export DB_CONNECTION
fi
if [ "${DB_CONNECTION:-}" = "pgsql" ]; then
    DB_PORT="${DB_PORT:-5432}"; export DB_PORT
    DB_DATABASE="${DB_DATABASE:-postgres}"; export DB_DATABASE
    DB_SSLMODE="${DB_SSLMODE:-require}"; export DB_SSLMODE
fi

# Session driver guard: "cookie" stores the whole Filament/Livewire session
# in the browser cookie; it grows past Apache's header limit and every page
# returns 400 Bad Request (phone included). Force database sessions even if
# an old SESSION_DRIVER=cookie still exists in the hosting dashboard.
# The sessions table already exists (default Laravel migration) and lives
# in the same Postgres database, so sessions survive restarts.
if [ "${SESSION_DRIVER:-}" != "database" ]; then
    SESSION_DRIVER=database
    export SESSION_DRIVER
    echo "SESSION_DRIVER forced to database (cookie sessions cause 400 header errors)."
fi

# Let browsers that already carry an oversized cookie reach Laravel once,
# so the new small session-id cookie can replace it (no manual clearing).
if ! grep -q '^LimitRequestFieldSize' /etc/apache2/apache2.conf; then
    printf 'LimitRequestFieldSize 65536\nLimitRequestLine 65536\nLimitRequestFields 200\n' >> /etc/apache2/apache2.conf
fi

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache database
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then touch database/database.sqlite; fi
php artisan migrate --force
if [ "${SEED_DEMO:-false}" = "true" ]; then php artisan db:seed --force; fi
php artisan config:cache
php artisan route:cache
chown -R www-data:www-data storage bootstrap/cache database
exec "$@"
