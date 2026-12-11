#!/usr/bin/env bash
set -e

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_PATH="${DB_DATABASE:-/data/database.sqlite}"
    mkdir -p "$(dirname "$DB_PATH")"
    if [ ! -f "$DB_PATH" ]; then
        touch "$DB_PATH"
    fi
    chown -R www-data:www-data "$(dirname "$DB_PATH")"
fi

chown -R www-data:www-data storage bootstrap/cache

if [ "$1" = "apache2-foreground" ]; then
    php artisan migrate --force
    php artisan optimize
fi

exec "$@"
