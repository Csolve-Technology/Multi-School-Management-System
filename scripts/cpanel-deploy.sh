#!/usr/bin/env bash
# Run on the cPanel server after code is updated (git pull or rsync).
# Usage: ./scripts/cpanel-deploy.sh /home/USER/path/to/app
#
# SAFETY: This script never overwrites Frontend CMS / pagebuilder DB content
# with local demo JSON. Page layouts live in the production database.
# To push layouts intentionally, set CITY_SYNC_PAGEBUILDER=1 and pass
# --force to the artisan command (see docs/CITY_PAGEBUILDER_DATA_SAFETY.md).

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

PHP_BIN="${PHP_BIN:-php}"
PHP_VERSION="$("$PHP_BIN" -r 'echo PHP_VERSION;')"
echo "==> PHP ${PHP_VERSION} ($("$PHP_BIN" -r 'echo PHP_BINARY;'))"

# Laravel 10 session handlers in this vendor omit create_sid(); PHP 8.4
# converts that deprecation into a fatal Artisan error.
if [[ -f scripts/cpanel-php84-session-compat.php ]]; then
  "$PHP_BIN" scripts/cpanel-php84-session-compat.php
fi

# Laravel requires these dirs at boot (Blade compiler / cache / sessions).
# Fresh git clones often omit empty storage subdirs → "Please provide a valid cache path."
mkdir -p storage/framework/views
mkdir -p storage/framework/cache/data
mkdir -p storage/framework/sessions
mkdir -p storage/framework/testing
mkdir -p storage/logs
mkdir -p bootstrap/cache
mkdir -p storage/app/public/optionbuilder/uploads
mkdir -p storage/app/backups/pagebuilder
mkdir -p storage/app/chat
mkdir -p public/uploads/settings
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

# City helpers must exist on disk (autoload may be stale without composer).
if [[ ! -f app/Helpers/CityHelper.php ]]; then
  echo "ERROR: app/Helpers/CityHelper.php is missing — pull/sync the latest app code."
  exit 1
fi
if [[ ! -f config/city.php ]]; then
  echo "ERROR: config/city.php is missing — pull/sync the latest app code."
  exit 1
fi

# Clear stale config early so a cached false view path cannot block artisan.
"$PHP_BIN" artisan config:clear 2>/dev/null || true

# Schema only — migrations should not wipe CMS content.
# Prefer additive migrations; never put local demo content into migrations.
"$PHP_BIN" artisan migrate --force --no-interaction

# Ensure public disk is web-accessible (header/footer/login/pagebuilder images).
# cPanel often blocks symlinks — city:ensure-public-storage falls back to a directory mirror.
mkdir -p storage/app/public/optionbuilder/uploads
"$PHP_BIN" artisan city:ensure-public-storage 2>/dev/null \
  || "$PHP_BIN" artisan city:ensure-public-storage --copy 2>/dev/null \
  || {
       echo "==> WARNING: could not prepare public/storage automatically"
       echo "    Run: php artisan city:ensure-public-storage --copy --force"
     }
chmod -R 775 storage bootstrap/cache 2>/dev/null || true
chmod -R a+rX public/storage storage/app/public 2>/dev/null || true

"$PHP_BIN" artisan city:ensure-runtime-storage 2>/dev/null || true

"$PHP_BIN" artisan cache:clear
"$PHP_BIN" artisan route:clear
"$PHP_BIN" artisan view:clear

# ---------------------------------------------------------------------------
# Frontend CMS / pagebuilder pages are PRODUCTION DATA (not code).
# Do NOT sync database/data/city_pagebuilder_pages.json on every deploy —
# that file is a local export and will overwrite live edits / media paths.
# ---------------------------------------------------------------------------
if [[ "${CITY_SYNC_PAGEBUILDER:-0}" == "1" ]]; then
  echo "==> CITY_SYNC_PAGEBUILDER=1 — syncing pagebuilder (will backup existing pages first)"
  "$PHP_BIN" artisan city:sync-pagebuilder-pages --force
  echo "==> Synced pagebuilder pages (backup saved under storage/app/backups/pagebuilder/)"
else
  echo "==> Skipping pagebuilder JSON sync (production-safe default)."
  echo "    To sync intentionally: CITY_SYNC_PAGEBUILDER=1 bash scripts/cpanel-deploy.sh"
  echo "    Or: php artisan city:sync-pagebuilder-pages --force"
  echo "    Restore: php artisan city:restore-pagebuilder-pages --latest"
fi

echo "==> Deploy finished OK"
