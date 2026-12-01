#!/usr/bin/env bash
# Restore public theme/UI assets from git WITHOUT touching uploads or DB content.
#
# Use when the live site looks unstyled after replacing public/ with an older copy.
# Safe for production: does not modify .env, public/uploads, public/storage, or MySQL.
#
# Usage:
#   bash scripts/cpanel-restore-public-assets.sh /home/USER/public_html

set -euo pipefail

APP_DIR="${1:-$(cd "$(dirname "$0")/.." && pwd)}"
cd "$APP_DIR"

if [[ ! -d .git ]]; then
  echo "ERROR: $APP_DIR is not a git checkout. Upload public/theme from local instead."
  exit 1
fi

echo "==> Restoring public UI assets in $APP_DIR"
echo "    Preserving: public/uploads, public/storage, .env, database"

# Theme + frontend vendor assets required by pb-site / city branding
git checkout HEAD -- \
  public/theme \
  public/whatsapp-support \
  public/vendor/optionbuilder \
  public/css \
  public/js \
  public/frontend \
  2>/dev/null || true

# Critical city branding stylesheet (navbar/hero/footer colors & layout)
CRITICAL=(
  public/theme/edulia/css/city_education_site.css
  public/theme/edulia/css/style.css
  public/theme/edulia/css/pagebuilder_custom.css
  public/theme/edulia/js/script.js
  public/theme/edulia/packages/zeynep/zeynep.min.css
  public/theme/edulia/packages/zeynep/zeynep.min.js
  resources/views/partials/city-brand-theme.blade.php
  config/city_brand.php
)

missing=0
for f in "${CRITICAL[@]}"; do
  if [[ ! -f "$f" ]]; then
    echo "MISSING: $f"
    missing=1
  else
    echo "OK: $f ($(wc -c < "$f") bytes)"
  fi
done

if [[ "$missing" -ne 0 ]]; then
  echo "ERROR: Some critical UI files are still missing. Run: git pull && bash scripts/cpanel-restore-public-assets.sh"
  exit 1
fi

# Ensure uploads/storage dirs still exist (never delete them)
mkdir -p public/uploads public/storage
chmod -R a+rX public/theme public/whatsapp-support public/vendor/optionbuilder 2>/dev/null || true

php artisan view:clear 2>/dev/null || true
php artisan cache:clear 2>/dev/null || true

echo "==> Public UI assets restored. Hard-refresh the browser (Ctrl+F5)."
echo "    DB / Frontend CMS content was not modified."
