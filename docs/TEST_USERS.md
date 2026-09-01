# Test users (local DB import)

These accounts match the **local `school` database** you imported to production (e.g. `mmcityschool.com`). Passwords were verified against bcrypt hashes in that dump.

> **Security:** Change every password before public use. These are for staging / UAT only.

Login URL (single domain, no subdomains): **`https://YOUR-DOMAIN/login`**

Set in `.env`:

```env
CITY_PLATFORM_SCHOOL_ID=4
CITY_SUBDOMAIN_ROUTING=false
APP_URL=https://YOUR-DOMAIN
```

After import, run once on the server:

```bash
php artisan city:sync-city-role-permissions
php artisan config:clear
```

---

## Schools in this database

| `school_id` | School | `domain` | Org |
|---:|---|---|---|
| 1 | Meahidal-Nur | `school` | City Education Office |
| 2 | Demo City School | `democity` | City Education Office |
| 4 | **City Education Office** (platform) | `cityoffice` | — |
| 5 | Addis Ketema Secondary School | `addisketema` | City Education Office |
| 6 | Mechara Secondary School | `mechara` | City Education Office |

Platform tenant for city officers: **`school_id = 4`** → `CITY_PLATFORM_SCHOOL_ID=4`.

---

## City Education Office

| Email | Password | Role | After login |
|---|---|---|---|
| `cityoffice@cityedu.local` | `CityOffice#2026` | City Education Officer (22), org **admin** | `/city/dashboard` — dashboard, schools, onboard/configure, break-glass, audit |

Use this account to test city features. Org `access_level = admin` allows onboard/configure.

**Note:** `jadida@meahadalnur.com` is also linked to the city organization as **admin**, but that user is the Meahidal-Nur super admin (`school_id=1`, role 1). Prefer `cityoffice@cityedu.local` for city-only testing.

---

## School admins (one tenant each)

| Email | Password | `school_id` | School | After login |
|---|---|---:|---|---|
| `democity@cityedu.local` | `123456` | 2 | Demo City School | `/admin-dashboard` |
| `admin@addisketema.local` | `School#2026` | 5 | Addis Ketema | `/admin-dashboard` |
| `mechara@gmail.com` | `12345678` | 6 | Mechara | `/admin-dashboard` |
| `jadida@meahadalnur.com` | *(see below)* | 1 | Meahidal-Nur | `/admin-dashboard` |

### Meahidal-Nur original admin

`jadida@meahadalnur.com` is the first InfixEdu super admin (created 2025). Its password is **not** one of the city demo passwords above (likely set manually). Options:

- Use the password you already use locally for that account, or  
- Reset on server:

```bash
php artisan tinker
>>> $u = App\User::where('email','jadida@meahadalnur.com')->first();
>>> $u->password = Illuminate\Support\Facades\Hash::make('YourNewPassword');
>>> $u->save();
```

---

## Quick test matrix

| Goal | User | URL after login |
|---|---|---|
| City dashboard & KPIs | `cityoffice@cityedu.local` | `/city/dashboard` |
| Onboard / configure school | same (org admin) | `/city/schools/onboard` |
| Break-glass into a school | same → Enter school on drill-down | school `/admin-dashboard` + banner |
| School isolation | `admin@addisketema.local` | must **not** open `/city/dashboard` |
| School ops only | `democity@cityedu.local` | no city menu without city org membership |

---

## Default / demo passwords elsewhere in InfixEdu

Many seeded staff/student accounts use **`123456`**. City onboarded schools use patterns like **`School#2026`**. City officer setup uses **`CityOffice#2026`** when created via `city:setup-office` with that password.

---

## If city login shows 403

```bash
php artisan city:sync-city-role-permissions
php artisan config:clear
```

Log out and log in again as `cityoffice@cityedu.local`.

---

## Related docs

- [`CITY_ONBOARDING.md`](CITY_ONBOARDING.md) — setup commands  
- [`MMcityschool_CPANEL_REDEPLOY.md`](MMcityschool_CPANEL_REDEPLOY.md) — production deploy  
- [`CITY_CPANEL_DEPLOY.md`](CITY_CPANEL_DEPLOY.md) — subdomain layout
