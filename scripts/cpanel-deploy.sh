#!/usr/bin/env bash
# Run on the cPanel server after code is updated (git pull or rsync).
# Usage: ./scripts/cpanel-deploy.sh /home/USER/path/to/app

set -euo pipefail

APP_DIR="${1:-$(cd "$(dirname "$0")/.." && pwd)}"
cd "$APP_DIR"

echo "==> Deploy in $APP_DIR"

if [[ ! -f .env ]]; then
  echo "ERROR: .env missing in $APP_DIR — create it on the server only; never commit it."
  exit 1
fi

# Production .htaccess (domain root, not /school/)
if [[ -f .htaccess.production ]] && grep -q 'RewriteBase /school/' .htaccess 2>/dev/null; then
  cp .htaccess.production .htaccess
  echo "==> Applied .htaccess.production"
fi

# Composer is not available on this cPanel host — keep vendor/ in sync from
# local/CI deploys (do not run composer install here).
if [[ ! -f vendor/autoload.php ]]; then
  echo "ERROR: vendor/autoload.php missing. Upload/sync the vendor directory from a machine that can run composer."
  exit 1
fi
echo "==> Skipping composer (not available on server); using existing vendor/"

php artisan migrate --force --no-interaction

# Ensure public disk is web-accessible (About / pagebuilder images)
mkdir -p storage/app/public/optionbuilder/uploads
if [[ ! -e public/storage ]]; then
  php artisan storage:link --force 2>/dev/null || ln -sfn ../storage/app/public public/storage
  echo "==> Created public/storage link"
fi
chmod -R 775 storage bootstrap/cache public/storage 2>/dev/null || true

php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear

# Page layouts/content live in DB (not git). Sync committed Frontend CMS pages
# so home/about/SMS/speech/etc. match local after every deploy.
if [[ -f database/data/city_pagebuilder_pages.json ]]; then
  php artisan city:sync-pagebuilder-pages
  echo "==> Synced pagebuilder pages from database/data/city_pagebuilder_pages.json"
else
  echo "WARN: database/data/city_pagebuilder_pages.json missing — Frontend CMS layouts were not synced"
fi

echo "==> Deploy finished OK"
