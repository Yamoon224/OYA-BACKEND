#!/bin/sh
# Prepares a development environment, then serves the API.
set -e
composer install --no-interaction --prefer-dist
[ -f .env ] || cp .env.example .env
grep -q '^APP_KEY=base64' .env || php artisan key:generate --force
php artisan migrate --seed --force
php artisan storage:link --force
# --no-reload keeps the variables of the container visible to the server.
exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
