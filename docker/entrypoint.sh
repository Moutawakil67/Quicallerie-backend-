#!/usr/bin/env sh
set -e

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ ! -f "${DB_DATABASE:-database/database.sqlite}" ]; then
    mkdir -p "$(dirname "${DB_DATABASE:-database/database.sqlite}")"
    touch "${DB_DATABASE:-database/database.sqlite}"
fi

php artisan migrate --force

if [ "${APP_SEED:-false}" = "true" ]; then
    php artisan db:seed --force
fi

exec "$@"
