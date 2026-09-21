#!/bin/bash
set -e

cd /var/www

# Only bootstrap the app when starting php-fpm (not for `docker compose run app <cmd>`)
if [ "$1" = "php-fpm" ]; then
    if [ ! -f .env ]; then
        echo "[entrypoint] .env not found, copying .env.example"
        cp .env.example .env
    fi

    echo "[entrypoint] Installing composer dependencies"
    composer install --no-interaction --prefer-dist --no-progress

    if ! grep -qE '^APP_KEY=.+' .env; then
        echo "[entrypoint] Generating APP_KEY"
        php artisan key:generate --ansi
    fi

    echo "[entrypoint] Waiting for database"
    until php -r '
        $h = getenv("DB_HOST") ?: "db";
        $p = getenv("DB_PORT") ?: 3306;
        exit(@fsockopen($h, (int) $p) ? 0 : 1);
    '; do
        sleep 2
    done

    echo "[entrypoint] Running migrations"
    php artisan migrate --force

    php artisan storage:link 2>/dev/null || true
fi

exec "$@"
