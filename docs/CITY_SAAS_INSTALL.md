# City Platform — InfixEdu Saas Module Install

Phase 0 of the City Education Office plan. The Saas module files are **not** in this repository; they come from the vendor.

## Where to purchase

1. Contact **Aorasoft / CodeThemes** (InfixEdu authors) for the **InfixEdu SaaS edition** + **Extended License**.
2. Product page: https://infixedu.com/infixedu-school-management-system/
3. Support / tickets: https://ticket.aorasoft.com/ (category Infixedu SaaS)
4. CodeCanyon author: https://codecanyon.net/user/codethemes

Do **not** confuse this with small add-ons (Zoom, BBB, etc.). You need the multi-school **Saas** package that provides `Modules/Saas/`.

## Install steps (after you receive the ZIP)

1. Extract so that `Modules/Saas/` exists (and `Modules/SaasSubscription/` if bundled).
2. Ensure version matches this InfixEdu core.
3. In admin: **System Settings → Module Manager** (`/manage-adons`).
4. Enable **Saas** and enter your **purchase code** + Envato/email as required.
5. From SSH / cPanel Terminal:

```bash
php artisan module:migrate Saas
php artisan cache:clear
php artisan config:clear
php artisan view:clear
```

6. Confirm readiness:

```bash
php artisan city:check-saas
php artisan city:configure-saas
```

7. Set env for city subdomain strategy:

```env
ALLOW_CUSTOM_DOMAIN=false
APP_URL=https://cityedu.example.gov.et
```

8. DNS: wildcard `*.cityedu.example.gov.et` → this server. Apache/Nginx must accept that Host header.

## After Saas is active

- `school_id = 1` = platform / City Office tenant
- Real schools = `school_id >= 2`, each with its own `domain` (subdomain key)
- Run `php artisan city:configure-saas` to disable commercial subscription gating for government use
- Onboard schools: Saas **Institution List** UI, or `php artisan city:onboard-school`
