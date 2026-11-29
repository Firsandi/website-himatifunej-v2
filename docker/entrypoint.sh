#!/usr/bin/env bash
set -e

if [ ! -f .env ]; then
    cp .env.example .env
    if [ -z "${APP_KEY:-}" ]; then
        php artisan key:generate --force
    fi
fi

php artisan storage:link --force || true
php artisan migrate --force

cd /var/www/html/public
exec php -S 0.0.0.0:8000 -t /var/www/html/public /var/www/html/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
