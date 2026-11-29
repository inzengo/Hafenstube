#!/usr/bin/env bash
# Update de live site naar de laatste versie op GitHub (branch main).
# Gebruik op de server, in de projectmap:   bash deploy.sh
# Werkt ook als "deploy script" in Ploi / Laravel Forge / een webhook.
set -euo pipefail

cd "$(dirname "$0")"

echo "→ Onderhoudsmodus aan"
php artisan down --retry=15 || true
trap 'php artisan up' EXIT   # site komt altijd weer online, ook als er iets misgaat

echo "→ Code ophalen"
git pull --ff-only origin main

echo "→ PHP-pakketten"
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

echo "→ Frontend bouwen"
if command -v npm >/dev/null 2>&1; then
  npm ci --no-audit --no-fund
  npm run build
else
  echo "  (geen npm op de server: zorg dat public/build is meegeleverd)"
fi

echo "→ Back-up vóór database-wijzigingen"
php artisan site:backup

echo "→ Database bijwerken"
php artisan migrate --force

echo "→ Caches vernieuwen"
php artisan optimize:clear
php artisan optimize
php artisan filament:optimize

echo "✓ Klaar"
