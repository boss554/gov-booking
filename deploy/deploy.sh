#!/usr/bin/env bash
# Zero-surprise deploy on the server: run from /var/www/museum after pulling the new code.
set -euo pipefail
cd "$(dirname "$0")/.."

echo "== Backend"
cd backend
composer install --no-dev --optimize-autoloader --no-interaction
php artisan down --retry=15 || true
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan event:cache
php artisan up
php artisan queue:restart
cd ..

echo "== Frontend"
cd frontend
npm ci
npm run build
pm2 reload ../deploy/ecosystem.config.cjs --update-env
cd ..

echo "Deployed."
