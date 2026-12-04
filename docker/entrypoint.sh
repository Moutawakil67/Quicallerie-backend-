#!/usr/bin/env sh
set -e

# SQLite : uniquement en local (DB_CONNECTION=sqlite)
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ ! -f "${DB_DATABASE:-database/database.sqlite}" ]; then
    mkdir -p "$(dirname "${DB_DATABASE:-database/database.sqlite}")"
    touch "${DB_DATABASE:-database/database.sqlite}"
fi

php artisan migrate --force
php artisan db:seed --class=PermissionSeeder --force
php artisan db:seed --class=RoleSeeder --force
php artisan db:seed --class=RolePermissionSeeder --force
php artisan app:create-admin --no-interaction
php artisan config:cache

exec "$@"