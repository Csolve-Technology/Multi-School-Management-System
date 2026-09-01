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

if command -v composer >/dev/null 2>&1; then
  composer install --no-dev --optimize-autoloader --no-interaction
else
  echo "WARN: composer not in PATH; ensure vendor/ is present"
fi

php artisan migrate --force --no-interaction
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear

chmod -R 775 storage bootstrap/cache 2>/dev/null || true

echo "==> Deploy finished OK"
