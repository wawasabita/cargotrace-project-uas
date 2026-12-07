#!/usr/bin/env sh
set -eu

PORT="${PORT:-8080}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:([0-9]+)>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

if [ -z "${APP_URL:-}" ]; then
    if [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
        export APP_URL="${RENDER_EXTERNAL_URL}"
    elif [ -n "${RAILWAY_PUBLIC_DOMAIN:-}" ]; then
        export APP_URL="https://${RAILWAY_PUBLIC_DOMAIN}"
    fi
fi

if [ -z "${DB_URL:-}" ]; then
    if [ -n "${DATABASE_URL:-}" ]; then
        export DB_URL="${DATABASE_URL}"
    elif [ -n "${MYSQL_URL:-}" ]; then
        export DB_URL="${MYSQL_URL}"
    fi
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

attempt=1
until php artisan migrate --force; do
    if [ "$attempt" -ge 15 ]; then
        echo "Database migration failed after 15 attempts." >&2
        exit 1
    fi
    echo "Waiting for database before migrating (attempt ${attempt}/15)..."
    attempt=$((attempt + 1))
    sleep 2
done

if [ "${CARGOTRACE_AUTO_SEED:-true}" = "true" ]; then
    php artisan db:seed --force
fi

chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
