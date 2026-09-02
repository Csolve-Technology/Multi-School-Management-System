# City Multi-School Platform — Onboarding Guide

This guide describes how to run the city-wide school platform on a single server without the commercial InfixEdu Saas module. It extends the existing `school_id` tenancy, global scopes and login flow rather than replacing them.

## What you get

- Independent school tenants (own users, students, staff, settings, menus, permissions).
- A City Education Office tenant with a read-only aggregated dashboard.
- Audited break-glass access into a school when intervention is required.
- Optional per-school subdomains (`schoola.city.gov.et`) when DNS/SSL are ready.

## One-time platform setup

```bash
# 1. Apply city migrations (already ran locally)
php artisan migrate

# 2. Provision the City Education Office tenant + officer + organization
php artisan city:setup-office \
  --email=cityoffice@city.edu.et \
  --password='ChooseAStrongPassword' \
  --assign-all

# 3. Put the printed CITY_PLATFORM_SCHOOL_ID into .env, then:
php artisan config:clear

# 4. Backfill themes / settings / permissions for any school created earlier
php artisan city:sync-defaults
php artisan city:sync-permissions
php artisan city:sync-city-role-permissions
php artisan city:aggregate-metrics
php artisan city:check-isolation
```

Relevant `.env` keys:

```
CITY_PLATFORM_SCHOOL_ID=4          # the City Education Office tenant id
CITY_SUBDOMAIN_ROUTING=false       # set true once DNS/SSL are ready
CITY_BREAK_GLASS_TTL=60
CITY_DASHBOARD_CACHE_TTL=300
CITY_DISABLE_SUBSCRIPTION=true
APP_URL=http://city.edu.et         # bare platform host, no subdomain
```

Schedule (already registered in `app/Console/Kernel.php`):

```
php artisan schedule:run   # every minute via cron / Task Scheduler
# runs city:aggregate-metrics daily at 01:15
```

## Onboarding a new school

From the City Office UI (organization **admin** only): **Schools → Add school**. That form calls the same provisioner as the command below.

Or from SSH / cPanel:

```bash
php artisan city:onboard-school "Addis Ketema Secondary School" addisketema \
  --email=admin@addisketema.edu.et \
  --password='SchoolAdminPassword' \
  --phone='+2519...' \
  --address='Addis Ketema, Addis Ababa' \
  --year=2026
```

What the command does, in order:

1. Creates `sm_schools` row with `domain=addisketema` and attaches it to the City Education Office organization.
2. Clones general settings from the template school and opens a fresh academic year.
3. Creates the school admin user (`role_id=1`, `is_administrator=no`).
4. Clones boot defaults (styles, languages, SMS/email templates, weekends, grades, departments, theme + colours, frontend menus, …). Academic data (classes, subjects, students) is deliberately NOT copied.
5. Copies System role permission assignments so menus work on first login.
6. Clones student/staff registration field lists and custom fields so admission forms and **General Settings → Student Field List** work like the template school.
7. Runs `city:aggregate-metrics --school=<id>` so the school appears on the city dashboard immediately.

After onboarding, give the school admin their URL and credentials. On a shared host that is simply `APP_URL/login`. With subdomain routing enabled it becomes `https://addisketema.city.edu.et/login`.

## Enabling per-school subdomains

1. Point a wildcard DNS record `*.city.edu.et` at the city server.
2. Issue a wildcard TLS certificate (`*.city.edu.et`).
3. Configure the web server / cPanel to accept that wildcard host and serve this application.
4. Set in `.env`:

```
APP_URL=https://city.edu.et
CITY_SUBDOMAIN_ROUTING=true
```

5. `php artisan config:clear`.

`SaasSchool()` already resolves the tenant from the host when either the Saas module is active or `CITY_SUBDOMAIN_ROUTING=true`. Routes under `routes/admin.php` and `routes/web.php` already register the `{subdomain}.short_url` group when Saas is on; with city subdomain routing alone, the same host-based resolver in `SaasSchool()` + `SubdomainMiddleware` is enough because every request still goes through that middleware.

## Day-to-day commands

| Command | Purpose |
|---|---|
| `city:onboard-school` | Create a new independent school tenant |
| `city:setup-office` | (Re)provision the City Education Office |
| `city:sync-permissions` | Copy role permissions onto school tenants (excludes City Education Officer) |
| `city:sync-city-role-permissions` | Register city menu permissions, assign them to City Education Officer on the platform tenant, and seed that role’s sidebar |
| `city:sync-defaults` | Backfill themes, registration fields, and settings for existing tenants |
| `city:aggregate-metrics` | Refresh the city dashboard KPIs |
| `city:check-saas` | Report whether the commercial Saas module is present |
| `city:check-isolation` | Repeatable Phase 5 guards: cityOffice on city routes, role-22 seed, `?school_id=` leak, audit tables |
| `city:configure-saas` | Disable Saas subscription gating for government use |

## Roles and access

| Actor | Tenant | Access |
|---|---|---|
| School admin / staff / teachers / students | Their own `school_id` | Full school operations, scoped by global scopes |
| City Education Officer | City Office tenant | Read-only city dashboard, schools list, CSV export, audit log |
| City officer with org `access_level = admin` | City Office tenant | Also onboard and configure schools from `/city/schools` |
| City officer + break-glass | Temporarily the target school | School Admin (role 5) menus for `CITY_BREAK_GLASS_TTL` minutes; default **read-only**, optional write; every session logged |

Break-glass flow: City Dashboard or school drill-down → Enter school → reason (≥10 chars) → optional **Allow changes** (unchecked = read-only) → work inside the school with that school’s Admin menu → Exit school (or wait for expiry). Every session is written to `break_glass_logs`. Write sessions also log each mutating request to `break_glass_actions` and `/city/audit`.

## Security properties already enforced

- `SchoolScope` no longer trusts a raw `?school_id=` query string; only users entitled to that tenant may filter by it.
- `app('permission')` returns the role's route list so `userPermission()` and the role middleware actually enforce menus.
- New schools receive a full copy of System role permissions via `city:sync-permissions`.
- `User::$school_id` resolves to the break-glass target while a session is active, so controllers that read `Auth::user()->school_id` stay correctly scoped.
- City officers are blocked from mutating school operational routes unless break-glass is open (`CityReadOnlyMiddleware`). Read-only break-glass still allows GET and datatable/search POSTs. Logout is always allowed.
- The **City Education** sidebar is shown only to city officers (`shouldShowCitySidebar`). School admins never see city menu items.
- Org admins can **Edit** and **Delete** onboarded schools from **City → Schools** (`city.schools.configure`, `city.schools.destroy`). Delete deactivates the tenant and frees the domain key.
- After upgrading, run `php artisan city:sync-city-role-permissions --replace` so city routes stay off school admin roles.
- Expired break-glass returns the officer to `/city/dashboard` instead of a 403 page.
- `?school_id=` on operational queries is only honoured when the user may act as that tenant (`cityCanActAsSchool`), so city officers cannot read another school’s students without break-glass.
- Role 22 is fail-closed: missing `assign_permissions` no longer means “allow all”. Run `city:sync-city-role-permissions`.
- Onboard/configure writes a row to `city_admin_logs` (also listed on `/city/audit`).

## Expanding to more cities later

Organizations already support `parent_id`. Create one organization per city, attach schools and officers to that city, and `cityAllowedSchoolIds()` / `cityManagedSchoolIds()` will keep each officer inside their own city. No schema change is required.

## Test users (local DB)

If you imported the local database to staging/production, use [`TEST_USERS.md`](TEST_USERS.md) for login emails and passwords.

### Fix schools onboarded before registration-field provisioning

If student admission forms or **Student Field List** are empty for a school created via City Admin:

```bash
php artisan city:sync-defaults --school=SCHOOL_ID
php artisan config:clear
```

Log out and back in so the browser title and branding refresh for that tenant.

