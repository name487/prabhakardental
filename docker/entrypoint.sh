#!/bin/sh
set -e

if [ "${PREPARE_DATABASE:-false}" = "true" ]; then
    # Libraries are loaded only when the database is new.
    php artisan migrate --force
    php artisan db:seed --force
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"
