# East Oromia Zone Education Office

This is a **separate Zone application**, not a city module. The supplied React design is in `dashboard ui`; the PHP API uses Illuminate Database and its own SQLite database in `server/storage`. The server does not start the city Laravel app, read its `.env`, run its migrations or contact a city. City users do not inherit Zone access.

## Run a local preview (Windows / XAMPP)

Requirements: PHP 8.2+ with `pdo_sqlite` and `mbstring`, Node 24, and npm. Use a new PowerShell terminal at the repository root:

```powershell
cd 'zone-platfrom\dashboard ui'
npm.cmd install --no-package-lock
npm.cmd run typecheck
npm.cmd run build
cd ..\server
$php = 'C:\xampp\php\php.exe'
& $php zone.php demo
$env:ZONE_DEMO = '1'
& $php -S 127.0.0.1:8787 -t public public/index.php
```

Open [the local dashboard](http://127.0.0.1:8787/) and select **Open sample dashboard**. The explicit demo command creates `demo.sqlite` with 37 fictional city datasets. Repeating the command preserves existing demo work. Changes survive refresh and restart. Import is disabled here. Do not use real data in this workspace or expose the development server to the network.

`npm.cmd run dev` in `dashboard ui` is optional for local development. It proxies `/api` to port 8787; keep the PHP server running. The build writes `index.html` and hashed assets into `server/public` without deleting the PHP entry point. Do not run a static-only preview.

For local CLI development only, if there is no `server/vendor`, the bootstrap can load the repository's installed Composer autoloader. For a standalone checkout or deployment, run `composer install` **in `zone-platfrom/server`**. Do not modify the city's Composer dependencies.

## Initialize the non-demo office

Use a separate installation outside the city web root. Build the UI as above. In `zone-platfrom/server`, install the standalone dependencies, then run the following in PowerShell. `init` is repeatable and never seeds sample data.

```powershell
$php = 'C:\xampp\php\php.exe'
Remove-Item Env:ZONE_DEMO -ErrorAction SilentlyContinue
composer install --no-dev --prefer-dist --optimize-autoloader
& $php zone.php init
$credential = Get-Credential -Message 'New Zone administrator: enter email and a 12–72 byte password'
try {
    $env:ZONE_NEW_PASSWORD = $credential.GetNetworkCredential().Password
    & $php zone.php user 'Zone Administrator' $credential.UserName admin
} finally {
    Remove-Item Env:ZONE_NEW_PASSWORD -ErrorAction SilentlyContinue
}
& $php -S 127.0.0.1:8788 -t public public/index.php
```

The last line is for local verification only. Sign in at `http://127.0.0.1:8788/`. The new `zone.sqlite` is empty. Provision individual accounts with the `user` command; there are no default passwords. All accounts are **Zone staff**, not city or school logins.

- `viewer`: read aggregate reports and office records, export, acknowledge metric alerts and set personal targets. No question bank or workflow writes.
- `officer`: also create and update office workflows, including reviews, coordination and exam questions. Grant only to trusted Zone operators.
- `admin`: also import approved city snapshots and manage city connections. User creation remains an operator CLI task.

## Connect a city

Follow the [city onboarding and synchronization runbook](../docs/ZONE_CITY_CONNECTOR.md). Run `php zone.php init` on the **Zone** host after updating the service. In the non-demo HTTPS office go to **Administration & Settings → City connections → Register city**. Every installation needs a unique credential and private inbox. The sample workspace cannot enroll cities. Registration switches this code to connector-managed reports, including while revoked; avoid overlapping previously imported dates.

## Bring in an approved city report

1. Agree on stable, unique city codes, local school identifiers, date cutoffs and comparable definitions. Verify the registered school roster and reporting approval with the city. Do not upload personal or student-level data.
2. Follow the [reporting specification](server/examples/REPORTING.md). The [example file](server/examples/reporting-v1.json) is fictional and intended **only for disposable test installations**. Include non-reporters with `metrics: null`. Omission does not delete an existing snapshot.
3. As an administrator, open **Administration & Settings → City reporting**, select the approved JSON, confirm and import. Alternatively, an operator can run `php zone.php import "path/to/approved-report.json"` locally. UI requests are limited to 4 MiB. A correction replaces a complete school/date snapshot. Keep the approved original and correction history in controlled storage.
4. Check **Reporting Coverage**, city totals, a school profile and the full filtered export against the signed report before proceeding. Start with a test city, then onboard the seven cities individually. Do not interpret the demo roster as enrolled cities.
5. Missing values differ from zero. Stocks use the latest school snapshot; rates use pooled event counts. Partial totals include only reported values. Coverage counts schools with any matching report, not every metric. The map is schematic. Gender filtering applies to enrollment only; grade, section and subject breakdowns require a later reporting contract.

The header exports all rows matching dashboard filters, not just the visible page. The Excel button inside a table also honors its text search and sort. PDF uses browser print. A school ID includes the city code to distinguish matching local identifiers.

## Office workflows and scope

- Annual plans: assign a school target, record progress/evidence, return for correction or approve.
- Textbooks: allocate by title/grade, then record partial dispatches, receipts and distributions with references. The office ledger is separate from snapshot totals to avoid double counting.
- Exams: schedule target schools, record questions, packet references, readiness, participation, submissions, marking and results. Start times use East Africa Time. This is aggregate coordination, not secure paper delivery or a student exam client.
- Announcements: select a target audience. Enabled installations poll for instructions and acknowledge durable delivery independently of office noticeboard reads. No SMS or email is sent.
- Interventions: assign ownership and deadlines, track progress and resolution. Personal alert acknowledgments do not resolve an intervention.

Workflow edits use transactions, version checks and an audit trail. Workflows are scoped by year, city and school. For connected sites, use **City connections → Recent deliveries** to check acknowledgments and responses. Replies track implementation; they do not approve plans, post inventory or publish marks. Do not enter confidential exam material or personal details into pilot records.

## Verification and release gate

From the repository root:

```powershell
& C:\xampp\php\php.exe tests/Zone/release-isolation.php
& C:\xampp\php\php.exe tests/Zone/city-reports.php
& C:\xampp\php\php.exe tests/Zone/exchange.php
& C:\xampp\php\php.exe zone-platfrom/server/tests/run.php
cd 'zone-platfrom\dashboard ui'
npm.cmd run typecheck
npm.cmd run build
```

The PHP suites use in-memory and temporary databases. The isolation check is static; it does not prove a production upgrade. Zone CI runs independently. The city push filter skips Zone-only paths; **mixed changes, edits to the city deploy workflow itself and manual city deployments still update the whole checkout**. Verify the city web server excludes `zone-platfrom` and staging release packaging before merging. The included `.htaccess` denies direct Apache access to this source directory where overrides are honored.

For a Zone staging deployment, use a separate host and artifact containing the standalone server, its own vendor dependencies and compiled frontend. Serve **only `server/public`** at the origin root, serve `/assets/` as static files, and route `/api/*` to `public/index.php` with the request URI intact. Use HTTPS, PHP-FPM with a dedicated account, `display_errors=Off`, private writable persistent `server/storage` and file sessions. Do not copy development databases, sessions, city settings, or the parent `.htaccess` into the public artifact. Back up the SQLite database consistently before schema changes and verify restore in isolation. Roll back the Zone artifact and matching backup without touching cities.

Before operational rollout: lock and verify standalone dependencies, enforce privileged MFA at the identity gateway, establish account revocation and audit retention, test backup/restore and load, and reconcile pilot reports. SQLite is for a single-host pilot. Validate a server database, paginated analytics reads and asynchronous exports before larger concurrent rollouts. Pilot sign-off and secure exam execution remain separate gates in the [Zone roadmap](../docs/ZONE_CITY_SCHOOL_ROADMAP.md).
