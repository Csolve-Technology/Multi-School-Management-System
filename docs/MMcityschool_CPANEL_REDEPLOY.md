# mmcityschool.com — cPanel redeploy (fix 404 /login and 403)

This app runs from the **project root** (`index.php` is next to `.env`, not inside `public/`).
Local XAMPP uses `RewriteBase /school/`; production at `https://mmcityschool.com/` must use **`RewriteBase /`**.

---

## Symptoms you reported

| URL | Error | Meaning |
|---|---|---|
| `https://mmcityschool.com/login` | Apache **404** “resource could not be found on this server” | Request never reaches Laravel — wrong `.htaccess`, wrong document root, or app in a subfolder |
| `https://mmcityschool.com/` (or after login) | Laravel **403** “Permission Denied” | Laravel is running; route/middleware blocked the page (often wrong tenant or missing city permissions) |

---

## Step 1 — Document root (critical)

cPanel → **Domains** → edit `mmcityschool.com` → **Document Root**.

It must be the folder that contains **all** of these:

```text
index.php
.htaccess
.env
app/
vendor/
public/
storage/
```

**Wrong (causes 404):**

- Document root = `public_html/public` (this project has no `public/index.php`)
- App uploaded to `public_html/school/` but domain points to `public_html/` only
- Missing `index.php` at docroot

**Right:**

- Document root = `/home/USERNAME/mmcityschool.com` or `/home/USERNAME/public_html` **only if** `index.php` lives directly there.

If you keep the app in a subfolder for now, use `https://mmcityschool.com/school/login` and set `RewriteBase /school/` — but for production, prefer domain root + `RewriteBase /`.

---

## Step 2 — Fix `.htaccess` on the server

In File Manager (enable **Show Hidden Files**), open `.htaccess` in the document root.

Replace `RewriteBase /school/` with:

```apache
RewriteBase /
```

Or upload `.htaccess.production` from the repo and rename/copy it to `.htaccess`.

Full production block is in `docs/CITY_CPANEL_DEPLOY.md` Phase 3.3.

---

## Step 3 — Production `.env`

Edit `.env` on the server (never commit passwords):

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://mmcityschool.com

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=your_cpanel_db_name
DB_USERNAME=your_cpanel_db_user
DB_PASSWORD=your_db_password

CACHE_DRIVER=file
SESSION_DRIVER=file
SESSION_LIFETIME=120

# Single domain (no school subdomains yet)
CITY_SUBDOMAIN_ROUTING=false
CITY_PLATFORM_SCHOOL_ID=4
CITY_DISABLE_SUBSCRIPTION=true
CITY_BREAK_GLASS_TTL=60
```

Rules:

- `APP_URL` = `https://mmcityschool.com` — no trailing slash, no `/school`.
- Use the same `APP_KEY` as local if you imported the DB, or run `php artisan key:generate` once on a fresh DB.

---

## Step 4 — Clean redeploy (files)

### 4.1 Backup first

- cPanel → **Backup** or export DB in phpMyAdmin.
- Download current `.env` if it has working DB credentials.

### 4.2 Remove old upload (optional full reset)

On server, delete **only** inside the app folder (not `public_html` itself if other sites live there):

- Old `app/`, `vendor/`, `bootstrap/`, `config/`, `routes/`, etc.
- Do **not** delete `.env` until the new one is ready.

### 4.3 Upload from local

From `C:\xampp\htdocs\school`, upload:

| Include | Exclude |
|---|---|
| `app`, `bootstrap`, `config`, `database`, `Modules`, `public`, `resources`, `routes`, `storage`, `vendor`, `index.php`, `.htaccess.production` | `.git`, `node_modules`, `storage/framework/sessions/*`, local dumps |

After upload:

1. Copy `.htaccess.production` → `.htaccess` (with `RewriteBase /`).
2. Create/edit `.env` (Step 3).
3. Permissions:

```bash
cd ~/public_html   # or your docroot path
chmod -R 775 storage bootstrap/cache
```

If `vendor/` was not uploaded, on SSH:

```bash
composer install --no-dev --optimize-autoloader
```

---

## Step 5 — Database

1. cPanel → **MySQL** → create DB + user → grant ALL.
2. phpMyAdmin → **Import** your local `school` dump.
3. Confirm rows in `sm_schools`, `organizations`, `users`.

If City Office id differs on server, note `sm_schools.id` for the City Education Office tenant and set `CITY_PLATFORM_SCHOOL_ID` to that value.

---

## Step 6 — Clear caches (SSH or cPanel Terminal)

```bash
cd /home/USERNAME/path/to/app

php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
php artisan migrate --force
php artisan city:sync-city-role-permissions
php artisan city:check-isolation
```

If city tables are missing:

```bash
php artisan city:setup-office --email=office@mmcityschool.com --password='StrongPass!' --assign-all
# Set CITY_PLATFORM_SCHOOL_ID from command output, then config:clear again
```

---

## Step 7 — Cron

cPanel → **Cron Jobs** → every minute:

```bash
/usr/local/bin/php /home/USERNAME/path/to/app/artisan schedule:run >> /dev/null 2>&1
```

Use the PHP path from **Select PHP Version** (8.1 or 8.2).

---

## Step 8 — Verify

1. `https://mmcityschool.com/login` → login form with CSS (not Apache 404).
2. City officer → `/city/dashboard`.
3. School admin → `/admin-dashboard`.
4. `storage/logs/laravel-*.log` — no repeated 500 errors.

**Test accounts (imported local DB):** [`TEST_USERS.md`](TEST_USERS.md).

**Automated deploy (CI/CD):** [`CITY_CPANEL_CICD.md`](CITY_CPANEL_CICD.md).

---

## Fix Excel import “Class ZipArchive not found”

`.xlsx` imports need the PHP **zip** extension. On cPanel:

1. **Software → Select PHP Version → Extensions** → enable **zip**
2. Or MultiPHP INI Editor / EasyApache: enable `php-zip`
3. Then:

```bash
cd ~/public_html
composer dump-autoload -o
php artisan config:clear
php artisan view:clear
```

Until zip is enabled, upload **`.csv`** or **`.xls`** instead of `.xlsx`. The app now shows a clear warning instead of HTTP 500.

---

## Fix 403 after login works

403 with “Permission Denied” means Laravel is up but the user lacks route permission:

```bash
php artisan city:sync-city-role-permissions
php artisan config:clear
```

Then **log out and log in again** as the city officer.

City officer on apex host: use account tied to the **platform** school (`CITY_PLATFORM_SCHOOL_ID`), not a normal school admin.

---

## Quick checklist

- [ ] Document root contains `index.php`
- [ ] `.htaccess` has `RewriteBase /` (not `/school/`)
- [ ] `APP_URL=https://mmcityschool.com` in `.env`
- [ ] `storage` and `bootstrap/cache` writable (775)
- [ ] `vendor/` present or `composer install` run
- [ ] DB imported and `.env` DB_* correct
- [ ] `php artisan config:clear` run after any `.env` change
- [ ] `city:sync-city-role-permissions` run on production DB

---

## Still broken?

| Check | Command / action |
|---|---|
| Laravel reachable? | Create `test.php` with `<?php phpinfo();` in docroot — if that 404s, docroot is wrong |
| Rewrite enabled? | cPanel → **MultiPHP INI** / Apache: `mod_rewrite` on |
| Route list | `php artisan route:list \| grep login` — should show `GET login` |
| Error log | `storage/logs/laravel-*.log` and cPanel **Errors** |

For subdomain schools later (`schoola.mmcityschool.com`), see `docs/CITY_CPANEL_DEPLOY.md` (wildcard DNS + `CITY_SUBDOMAIN_ROUTING=true`).
