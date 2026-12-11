#!/usr/bin/env bash
set -e

cd /var/www/html

# Bind Apache to Render's dynamic PORT (defaults to 80 locally)
PORT="${PORT:-80}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure Laravel writable directories exist
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache database
chown -R www-data:www-data storage bootstrap/cache database
chmod -R 775 storage bootstrap/cache database

# Support Render's DATABASE_URL seamlessly if DB_URL is unset
if [ -z "${DB_URL:-}" ] && [ -n "${DATABASE_URL:-}" ]; then
    export DB_URL="${DATABASE_URL}"
fi

if [ -z "${DB_CONNECTION:-}" ]; then
    if [[ "${DB_URL:-}" == postgres* ]]; then
        export DB_CONNECTION="pgsql"
    elif [[ "${DB_URL:-}" == mysql* ]] || [[ "${DB_URL:-}" == mariadb* ]]; then
        export DB_CONNECTION="mysql"
    elif [ -n "${DB_HOST:-}" ]; then
        export DB_CONNECTION="mysql"
    else
        export DB_CONNECTION="sqlite"
        export DB_DATABASE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    fi
fi

if [ "${DB_CONNECTION:-}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    touch "${DB_FILE}"
    chown www-data:www-data "${DB_FILE}"
fi

# Ensure .env exists and APP_KEY is configured if missing
if [ ! -f .env ]; then
    touch .env
fi

if [ -z "${APP_KEY:-}" ]; then
    if ! grep -qE '^APP_KEY=base64:' .env 2>/dev/null; then
        php artisan key:generate --force --no-interaction
    fi
fi

# Cache configuration, routes, and views for production performance
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run database migrations and idempotent seeders
php artisan migrate --force
php artisan db:seed --class=RolePermissionSeeder --force
php artisan db:seed --class=DemoDataSeeder --force

# Start Apache in foreground
exec apache2-foreground
