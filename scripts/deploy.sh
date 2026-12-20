#!/usr/bin/env bash
set -Eeuo pipefail

cd "$(dirname "$0")/.."

composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci
npm run build

php artisan optimize:clear
php artisan migrate --force
php artisan optimize
php artisan queue:restart

printf 'Deployment preparation complete.\n'
