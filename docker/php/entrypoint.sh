#!/bin/sh
# Edukiontzia abiaraztean: storage prestatu, konfigurazioa cachean gorde eta (aukeran) migrazioak exekutatu.
set -eu

cd /var/www/html

mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
chown -R www-data:www-data storage bootstrap/cache

artisan() { su-exec www-data php artisan "$@"; }

if [ -z "${APP_KEY:-}" ]; then
    echo "ERROREA: APP_KEY ez dago definituta. Sortu bat: docker compose run --rm app php artisan key:generate --show" >&2
    exit 1
fi

if [ "${1:-}" = "php-fpm" ]; then
    artisan config:cache
    artisan route:cache
    artisan view:cache

    if [ "${AUTO_MIGRATE:-true}" = "true" ]; then
        artisan migrate --force
        # Benetako sailak bakarrik (idempotentea).
        artisan db:seed --class='Database\Seeders\SailakSeeder' --force
    fi
fi

exec "$@"
