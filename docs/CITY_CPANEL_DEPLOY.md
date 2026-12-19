# City Platform — cPanel Deployment with Subdomains

**New empty installs and existing live sites share this repo.**  
Use [`CITY_NEW_INSTALL.md`](CITY_NEW_INSTALL.md) for a fresh database. On an already-running production site, only `git pull` + `scripts/cpanel-deploy.sh`. Do not open `/install` and do not wipe tables.

Target layout (example domain `cityedu.et` — replace with yours):

| Host | Tenant | Purpose |
|---|---|---|
| `https://cityedu.et` | City Education Office (platform) | City dashboard, officer login |
| `https://cityoffice.cityedu.et` | City Education Office | Optional alias for the office |
| `https://meahidalnur.cityedu.et` | Meahidal-Nur | That school only |
| `https://addisketema.cityedu.et` | Addis Ketema | That school only |
| `https://{domain}.cityedu.et` | Any onboarded school | Resolved from `sm_schools.domain` |

One cPanel account, one codebase, one MySQL database. Tenancy is by hostname + `school_id`.

---

## Phase 0 — What you need before upload

1. A domain you control (example: `cityedu.et`).
2. cPanel hosting with:
   - PHP **8.1 or 8.2** (match local)
   - MySQL / MariaDB
   - SSH or Terminal (strongly recommended)
   - Cron jobs
   - Ability to create **wildcard subdomain** `*.cityedu.et`
3. Local project already working (city tables, office tenant, commands).

Decide subdomain keys now (letters/numbers only, no spaces):

| School | `sm_schools.domain` | URL |
|---|---|---|
| City Education Office | `cityoffice` | `cityoffice.cityedu.et` **or** apex `cityedu.et` |
| Meahidal-Nur | `meahidalnur` (recommended; local was `school`) | `meahidalnur.cityedu.et` |
| Addis Ketema | `addisketema` | `addisketema.cityedu.et` |

---

## Phase 1 — DNS

In your domain DNS (cPanel Zone Editor or registrar):

1. **A record** for apex:
   - `cityedu.et` → server IP
2. **Wildcard A record** (required for school subdomains):
   - `*.cityedu.et` → same server IP
3. Optional: `www.cityedu.et` → same IP or CNAME to apex

Wait until `ping meahidalnur.cityedu.et` resolves to the server before continuing SSL.

---

## Phase 2 — cPanel: domain + document root

### 2.1 Create / assign the domain

1. cPanel → **Domains** (or Addon Domains).
2. Domain: `cityedu.et`
3. Document root options (pick ONE):

**Recommended for this InfixEdu tree** (index.php is at project root, assets under `/public`):

```text
/home/USERNAME/cityedu.et
```

Upload the full project into that folder so these exist:

```text
/home/USERNAME/cityedu.et/index.php
/home/USERNAME/cityedu.et/.env
/home/USERNAME/cityedu.et/app/
/home/USERNAME/cityedu.et/public/
/home/USERNAME/cityedu.et/vendor/
```

Do **not** leave the live site under a `/school` subfolder. Subdomains expect the app at the domain root.

### 2.2 Wildcard subdomain in cPanel

1. cPanel → **Domains** → **Create A New Domain** / **Subdomains**.
2. Create subdomain: `*` (wildcard) for `cityedu.et`
3. Document root: **same folder** as the main domain  
   (`/home/USERNAME/cityedu.et`)

Every `anything.cityedu.et` must hit the **same** Laravel app.

### 2.3 SSL (HTTPS)

1. cPanel → **SSL/TLS Status** (or AutoSSL / Let's Encrypt).
2. Issue certificate for:
   - `cityedu.et`
   - `www.cityedu.et`
   - `*.cityedu.et` if your host supports wildcard AutoSSL  
     (some hosts need DNS validation for wildcards — ask support if AutoSSL only covers the apex).

If wildcard SSL is unavailable, create each school subdomain manually in cPanel (same document root) and AutoSSL each one. Wildcard DNS + one shared docroot is still required.

Force HTTPS in cPanel (**Force HTTPS Redirect**) after certificates work.

---

## Phase 3 — Upload the application

### 3.1 What to upload

From local `C:\xampp\htdocs\school`, upload everything **except**:

- `node_modules/` (if present)
- `.git/` (optional)
- `storage/framework/sessions/*` (clear after upload)
- Local-only test files

Must include:

- `vendor/` **or** run `composer install --no-dev` on the server via SSH
- `storage/` with writable folders
- `.env` (create fresh on server — do not reuse local DB passwords blindly)

### 3.2 Permissions (SSH)

```bash
cd ~/cityedu.et
chmod -R 775 storage bootstrap/cache
# If using a specific user/group your host requires:
# chown -R USERNAME:USERNAME storage bootstrap/cache
```

### 3.3 `.htaccess` at domain root

For domain-root hosting, use `RewriteBase /` (not `/school/`):

```apache
<IfModule mod_rewrite.c>
<IfModule mod_negotiation.c>
Options -MultiViews
</IfModule>

RewriteEngine On
RewriteBase /

RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)/$ $1 [L,R=301]

RewriteCond %{HTTP:Authorization} ^(.*)
RewriteRule .* - [e=HTTP_AUTHORIZATION:%1]

RewriteCond %{REQUEST_FILENAME} !-d
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^ index.php [L]
</IfModule>

<Files .env>
    Order allow,deny
    Deny from all
</Files>
```

---

## Phase 4 — Database on cPanel

1. cPanel → **MySQL Databases**
2. Create database, e.g. `user_cityedu`
3. Create user with a strong password; grant **ALL** on that database
4. Import your local dump:

```bash
# On local machine (example)
C:\xampp\mysql\bin\mysqldump.exe -u root school > cityedu.sql

# On cPanel: phpMyAdmin → Import cityedu.sql
# Or SSH:
mysql -u user_cityedu -p user_cityedu < cityedu.sql
```

5. Confirm city tables exist: `organizations`, `school_daily_metrics`, `break_glass_logs`, and `sm_schools.organization_id`.

---

## Phase 5 — Production `.env`

Create/edit `~/cityedu.et/.env`:

```env
APP_NAME="City Education Platform"
APP_ENV=production
APP_KEY=base64:PASTE_YOUR_EXISTING_KEY_OR_GENERATE_NEW
APP_DEBUG=false
APP_URL=https://cityedu.et

LOG_CHANNEL=daily
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=user_cityedu
DB_USERNAME=user_cityedu
DB_PASSWORD=YOUR_DB_PASSWORD

CACHE_DRIVER=file
SESSION_DRIVER=file
SESSION_LIFETIME=120
# Share cookies across school subdomains (needed if sessions must span hosts)
SESSION_DOMAIN=.cityedu.et

QUEUE_CONNECTION=database

# City platform
CITY_PLATFORM_SCHOOL_ID=4
CITY_SUBDOMAIN_ROUTING=true
CITY_BREAK_GLASS_TTL=60
CITY_DASHBOARD_CACHE_TTL=300
CITY_DISABLE_SUBSCRIPTION=true
ALLOW_CUSTOM_DOMAIN=false
```

Rules:

- `APP_URL` = **bare apex** only: `https://cityedu.et`  
  No `https://cityoffice...`, no trailing slash, no `/school`.
- `CITY_SUBDOMAIN_ROUTING=true` turns on host-based tenant resolution.
- `CITY_PLATFORM_SCHOOL_ID` must match the City Education Office row in `sm_schools` (locally this was `4`).

Generate a key only if you do not bring one from local:

```bash
php artisan key:generate
```

Then:

```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear
```

---

## Phase 6 — Align school subdomain keys

On production DB (phpMyAdmin or SSH), set `domain` to the subdomain label you will publish:

```sql
-- Example renames (adjust to your real names)
UPDATE sm_schools SET domain = 'cityoffice' WHERE id = 4;
UPDATE sm_schools SET domain = 'meahidalnur' WHERE id = 1;
UPDATE sm_schools SET domain = 'democity' WHERE id = 2;
UPDATE sm_schools SET domain = 'addisketema' WHERE id = 5;

SELECT id, school_name, domain, organization_id FROM sm_schools;
```

City office should have `organization_id = NULL`. Real schools should have `organization_id` pointing at the City Education Office organization.

---

## Phase 7 — Cron (scheduler)

cPanel → **Cron Jobs** → every minute:

```bash
/usr/local/bin/php /home/USERNAME/cityedu.et/artisan schedule:run >> /dev/null 2>&1
```

(Use the PHP path shown in cPanel → Select PHP Version / Terminal `which php`.)

This runs `city:aggregate-metrics` daily and other scheduled tasks.

Optional queue worker (if you use queues):

```bash
* * * * * /usr/local/bin/php /home/USERNAME/cityedu.et/artisan queue:work --stop-when-empty
```

---

## Phase 8 — First boot commands (SSH)

```bash
cd ~/cityedu.et

php artisan migrate --force
php artisan city:sync-defaults
php artisan city:sync-permissions
php artisan city:aggregate-metrics

# If City Office is missing on this DB:
php artisan city:setup-office \
  --email=office@cityedu.et \
  --password='StrongPasswordHere' \
  --assign-all
# then set CITY_PLATFORM_SCHOOL_ID to the printed id and config:clear
```

---

## Phase 9 — How login URLs work after go-live

| Who | Open | Logs into |
|---|---|---|
| City officer | `https://cityedu.et/login` or `https://cityoffice.cityedu.et/login` | City Education Office → `/city/dashboard` |
| Meahidal-Nur admin | `https://meahidalnur.cityedu.et/login` | Meahidal-Nur only |
| Addis Ketema admin | `https://addisketema.cityedu.et/login` | Addis Ketema only |

Tenant resolution:

1. Request hits wildcard vhost → same codebase.
2. `SubdomainMiddleware` → `SaasSchool()` reads host (`meahidalnur` from `meahidalnur.cityedu.et`).
3. Loads `sm_schools` where `domain = meahidalnur`.
4. Binds `app('school')`; global scopes filter by that `school_id`.

Apex `cityedu.et` (no subdomain) binds the platform school (`CITY_PLATFORM_SCHOOL_ID`).

---

## Phase 10 — Onboard more schools on production

```bash
php artisan city:onboard-school "New School Name" newschool \
  --email=admin@newschool.edu.et \
  --password='TempPass123!' \
  --phone='+2519...' \
  --address='...'
```

Then:

1. DNS is already covered by `*.cityedu.et` (no new DNS per school if wildcard exists).
2. If you do **not** have wildcard SSL, create subdomain `newschool` in cPanel (same docroot) and issue SSL.
3. Give admin: `https://newschool.cityedu.et/login`

---

## Phase 11 — Verification checklist

1. `https://cityedu.et/login` loads with CSS (not raw HTML).
2. City officer → lands on `/city/dashboard` with school KPIs.
3. `https://meahidalnur.cityedu.et/login` → Meahidal-Nur data only.
4. `https://addisketema.cityedu.et/login` → Addis Ketema only (0 students if empty).
5. From Addis admin, `?school_id=1` does **not** show Meahidal-Nur students.
6. City officer break-glass into Meahidal-Nur → audit row on `/city/audit`.
7. `storage/logs/laravel-*.log` has no repeated 500s after login.
8. Cron has run at least once (`city:aggregate-metrics` after 01:15 or run manually).

---

## Phase 12 — Security before public use

- `APP_DEBUG=false`
- Change all demo passwords (`CityOffice#2026`, `School#2026`, etc.)
- Restrict phpMyAdmin / remove installer routes if any
- Backup: cPanel backup or nightly `mysqldump` + `storage/app`
- Confirm `.env` is not web-accessible
- Prefer PHP OPcache enabled in **Select PHP Version** → Options

---

## Common cPanel failures

| Symptom | Likely cause | Fix |
|---|---|---|
| CSS missing / raw HTML | Wrong docroot or `APP_URL` still `http://localhost/school` | Point domain to app root; set `APP_URL=https://cityedu.et`; clear config |
| All subdomains show same school | `CITY_SUBDOMAIN_ROUTING=false` | Set `true`, `config:clear` |
| Subdomain 404 from hosting | Wildcard subdomain not created | Create `*` subdomain → same docroot |
| SSL error on school hosts | No wildcard cert | AutoSSL each subdomain or buy wildcard |
| Page hangs / white screen | DB credentials wrong / MySQL down | Fix `.env` DB_*; check MySQL in cPanel |
| 500 after upload | `storage` not writable / missing `APP_KEY` | `chmod 775 storage bootstrap/cache`; set key |
| Login always on wrong tenant | User `school_id` ≠ host school | Users must belong to that school; open the correct subdomain |

---

## Minimal “day 1” order of operations

1. DNS A + `*.domain`  
2. cPanel domain + wildcard subdomain → same folder  
3. Upload code + import DB  
4. Production `.env` (`APP_URL`, `CITY_SUBDOMAIN_ROUTING=true`, DB)  
5. Fix `.htaccess` `RewriteBase /`  
6. Permissions + `config:clear`  
7. Align `sm_schools.domain` values  
8. SSL  
9. Cron  
10. Test each URL in Phase 11  

Replace `cityedu.et` / `USERNAME` with your real domain and cPanel user everywhere above.

**Test logins after DB import:** see [`TEST_USERS.md`](TEST_USERS.md).
