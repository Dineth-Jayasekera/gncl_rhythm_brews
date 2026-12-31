#!/bin/bash
set -e

cd /var/www/html

export PHP_DISPLAY_ERRORS="${PHP_DISPLAY_ERRORS:-Off}"

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R ug+rwX storage bootstrap/cache 2>/dev/null || true

if [ -f composer.json ] && [ ! -d vendor ]; then
    echo "[entrypoint] vendor/ missing - running composer install"
    runuser -u www-data -- composer install --no-interaction --prefer-dist
fi

if [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env && chown www-data:www-data .env
fi

if [ -f .env ] && ! grep -Eq '^APP_KEY=.+' .env; then
    echo "[entrypoint] generating APP_KEY"
    runuser -u www-data -- php artisan key:generate --force
fi

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "[entrypoint] waiting for database"
    for i in $(seq 1 30); do
        if php -r 'new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT"), getenv("DB_USERNAME"), getenv("DB_PASSWORD"));' 2>/dev/null; then break; fi
        sleep 2
    done
    runuser -u www-data -- php artisan migrate --force
    if [ "${RUN_SEEDERS:-false}" = "true" ]; then
        runuser -u www-data -- php artisan db:seed --force
    fi
    runuser -u www-data -- php artisan storage:link 2>/dev/null || true
fi

if [ "$1" = "apache2-foreground" ]; then
    exec "$@"
else
    exec runuser -u www-data -- "$@"
fi
