# New installation and existing production deploys

This repository is used for **both**:

- new empty installs (example: `https://hirna.eozeb.com`)
- already-running production sites that share the same code

Use the matching track below. Mixing them is what causes wiped databases, leftover installer tables, and homepage 500s.

---

## Rule for existing production

On a live site that already has schools, users, and CMS content:

- Do **not** open `/install`
- Do **not** tick **Force Delete Previous Table**
- Do **not** run `migrate:fresh`, `db:wipe`, or import a local demo dump
- Do **not** replace production `.env` with a local `.env`
- Do **not** set `CITY_SYNC_PAGEBUILDER=1` unless you intend to overwrite live CMS pages

Safe production update:

```bash
cd /home/USER/your-domain
git pull
bash scripts/cpanel-deploy.sh "$(pwd)"
```

That script only runs additive `migrate --force`, storage checks, and cache clears. It does not install, wipe, or overwrite CMS JSON.

---

## New empty install (fresh database)

Use PHP **8.2 or 8.3**. PHP 8.4 needs `scripts/cpanel-php84-session-compat.php`. Composer is often missing on cPanel, so `vendor/` must already be present.

### 1. Code, `.env`, permissions

```bash
cd /home/USER/hirna.eozeb.com
# git clone or git pull first
cp .env.example .env   # only if .env does not already exist
```

Edit `.env`:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://hirna.eozeb.com
DB_HOST=localhost
DB_DATABASE=your_empty_db
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password
```

Then:

```bash
php artisan key:generate
chmod -R 775 storage bootstrap/cache
mkdir -p storage/app/chat storage/framework/{cache/data,sessions,views} bootstrap/cache
php artisan city:ensure-runtime-storage
```

`storage/app/chat/default_settings.json` is required on the first homepage request. Git does not ship per-school chat files. The app now creates the default file if it is missing and never overwrites an existing school settings file.

### 2. Prefer Artisan for schema, not a second installer migrate

Empty database:

```bash
php artisan migrate --force
php artisan city:prepare-install
```

If `migrate` stops, fix the error and run it again. Do **not** drop random tables.

### 3. Web installer, if you still use it

Open `https://your-domain/install`.

1. Environment checks must pass.
2. License step uses the real purchase credentials for this product.
3. Database step: enter the **empty** database. Tick **Force Delete Previous Table** only when this database is a disposable new install and already has leftover tables from a failed migrate.
4. Admin Setup: create the first admin email/password.
5. If Admin Setup times out, run:

```bash
php artisan city:prepare-install
```

then open `/install/user` again. Do not wipe unless the schema is actually incomplete and this is still a throwaway database.

Never run the web installer against an existing production database.

### 4. After the site opens

```bash
php artisan city:ensure-runtime-storage
php artisan city:ensure-public-storage --copy
php artisan city:sync-defaults
php artisan city:setup-office \
  --email=office@your-domain \
  --password='StrongPasswordHere' \
  --assign-all
php artisan city:sync-permissions
php artisan city:sync-city-role-permissions
php artisan config:clear
php artisan cache:clear
```

Put the printed City Office id in `.env`:

```env
CITY_PLATFORM_SCHOOL_ID=THE_PRINTED_ID
CITY_SUBDOMAIN_ROUTING=true
APP_DEBUG=false
```

Then `php artisan config:clear`.

### 5. Smoke test

1. `https://your-domain/` loads without a 500
2. `https://your-domain/login` opens
3. Admin login works
4. City officer login opens `/city/dashboard` with Dashboard, Schools, Onboard, Audit, and Export in the sidebar
5. If subdomain routing is on, each school host resolves to that school only

---

## Errors seen on fresh installs

| Symptom | Cause | Fix |
|---|---|---|
| `Table 'permissions' already exists` | A previous migrate created the table, then crashed | Pull the latest code and run `php artisan migrate --force` |
| Installer: database has existing tables | Artisan migrate already created schema | Empty **only** a new throwaway DB, or tick Force Delete on that new DB |
| Admin Setup **Opps / 500** | Package installer lives in gitignored `vendor/` | Pull latest code so `/install/user` uses `CityInstallController`; or run `city:prepare-install` then retry |
| Homepage 500: `storage/app/chat/default_settings.json` missing | Fresh clone has no chat JSON | `php artisan city:ensure-runtime-storage` then reload |
| Admin 500: `public/uploads/settings/logo.png` missing | Fresh clone omits gitignored uploads | Pull latest code; the app uses a tracked fallback logo and copies it only if the destination file is absent |
| `city:setup-office` fails with `Add [name] to fillable property` | Fresh install has no City Education Officer role, and `InfixRole` blocks mass assignment | Pull latest code and run `city:setup-office` again; the organization row from the first attempt is reused |
| City dashboard sidebar only shows **City Education Office** | City officer permissions/sidebar were never seeded | Pull latest code, then re-login; or run `php artisan city:sync-city-role-permissions` |
| `/install/user` 404 after a failed Admin Setup | Temp install flag missing or DB connection failed | Confirm `.env` DB settings, then reopen `/install` |
| PHP `create_sid()` fatal | Host is on PHP 8.4 with older Laravel session handlers | Switch to PHP 8.3 or run `php scripts/cpanel-php84-session-compat.php` |

---

## What production deploys must keep doing

`scripts/cpanel-deploy.sh` is safe for existing live sites because it:

- never runs the web installer
- never wipes tables
- never syncs pagebuilder JSON unless `CITY_SYNC_PAGEBUILDER=1`
- creates `storage/app/chat/default_settings.json` only when that file is absent
- copies a default logo/favicon into `public/uploads/settings` only when those files are absent
- leaves existing `*_settings.json` school files and uploaded logos unchanged
