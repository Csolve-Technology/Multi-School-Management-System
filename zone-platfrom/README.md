# East Oromia Zone Education Office

This is a **separate Zone application**, not a city module. The supplied React design is in `dashboard ui`; the PHP API uses Illuminate Database and its own MySQL database. The server does not start the city Laravel app, read its `.env`, run its migrations or contact a city. City users do not inherit Zone access. The sample dashboard still uses a local SQLite file.

## Run locally

Requirements: PHP 8.2+ with `pdo_mysql`, `pdo_sqlite` and `mbstring`, plus MySQL or MariaDB. Copy `zone-platfrom/.env.example` to `zone-platfrom/.env` if `.env` is missing. Keep `ZONE_DEMO=0` for the live local office, or set `ZONE_DEMO=1` and `ZONE_PORT=8787` for the sample dashboard. Create a dedicated database such as `zone_office`. Do not reuse the city database.

From the repository root, this is the only command needed after the first setup:

```bat
C:\xampp\php\php.exe zone-platfrom\server\zone.php serve
```

Open [http://127.0.0.1:8788](http://127.0.0.1:8788). The command reads `.env`, initializes the office database if needed, and starts the PHP server. Keep that window open. `npm run dev` is optional UI development only and still needs this server.

First-time local setup, once:

```bat
cd zone-platfrom\dashboard ui
npm.cmd install --no-package-lock
npm.cmd run build
cd ..\server
C:\xampp\php\php.exe zone.php init
```

Create a Zone administrator with `ZONE_NEW_PASSWORD` set only for that command. There are no default passwords. The sample workspace is created only when `ZONE_DEMO=1`. Do not use real data in demo mode or expose the development server to the network.

For local CLI development only, if there is no `server/vendor`, the bootstrap can load the repository's installed Composer autoloader. For a standalone checkout or deployment, run `composer install` **in `zone-platfrom/server`**. Do not modify the city's Composer dependencies.

## Run on a live server

1. Use a **separate host or vhost**. Do not publish `zone-platfrom` from a city Apache site. The city checkout already denies this folder.
2. Copy the Zone server, compiled dashboard, and `.env` to that host. Run `composer install --no-dev --prefer-dist --optimize-autoloader` in `server`. Build the UI before deploy, or build it on the host with Node 24.
3. Copy `.env.example` to `.env` and set `ZONE_DEMO=0` and `ZONE_LOCAL_SYNC=0`. Set `ZONE_DB_*` to the dedicated Zone MySQL database. `ZONE_HOST` and `ZONE_PORT` are only for the local `serve` command.
4. Make `server/storage` writable by the PHP account and not web-accessible. Create the Zone MySQL database and user, run `php zone.php init`, then create the administrator with `ZONE_NEW_PASSWORD`.
5. Point the site document root at `server/public` only. Enable HTTPS. Forward `/api/*` to `index.php` and pass `Authorization`. The included `public/.htaccess` does this on Apache. Set PHP `HTTPS=on` only for verified HTTPS requests. Never trust a client `X-Forwarded-Proto` header.
6. Keep `display_errors=Off`. Restrict `/api/v1/exchange` as a machine route: it uses the city bearer token, not the browser login. Require administrator MFA at the gateway before production use.
7. Sign in at the HTTPS Zone URL, then register cities from **Administration & Settings → City connections**. Follow the [city connector runbook](../docs/ZONE_CITY_CONNECTOR.md). Do not set `ZONE_LOCAL_SYNC=1` on the live host.

The new Zone MySQL database is empty until a city reports. Provision individual accounts with the `user` command; there are no default passwords. All accounts are **Zone staff**, not city or school logins.

- `viewer`: read aggregate reports and office records, export, acknowledge metric alerts and set personal targets. No question bank or workflow writes.
- `officer`: also create and update office workflows, including reviews, coordination and exam questions. Grant only to trusted Zone operators.
- `admin`: also import approved city snapshots and manage city connections. User creation remains an operator CLI task.

## Connect a city

Follow the [city onboarding and synchronization runbook](../docs/ZONE_CITY_CONNECTOR.md) and the [synchronization architecture](../docs/ZONE_SYNC_ARCHITECTURE.md). Run `php zone.php init` on the **Zone** host after updating the service. In the non-demo HTTPS office go to **Administration & Settings → City connections → Register city**. Every installation needs a unique credential and private inbox. The sample workspace cannot enroll cities. Registration switches this code to connector-managed reports, including while revoked; avoid overlapping previously imported dates.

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

For a Zone staging deployment, use a separate host and artifact containing the standalone server, its own vendor dependencies and compiled frontend. Serve **only `server/public`** at the origin root, serve `/assets/` as static files, and route `/api/*` to `public/index.php` with the request URI intact. Use HTTPS, PHP-FPM with a dedicated account, `display_errors=Off`, private writable persistent `server/storage` and file sessions. Do not copy development databases, sessions, city settings, or the parent `.htaccess` into the public artifact. Back up the Zone MySQL database consistently before schema changes and verify restore in isolation. Roll back the Zone artifact and matching backup without touching cities.

Before operational rollout: lock and verify standalone dependencies, enforce privileged MFA at the identity gateway, establish account revocation and audit retention, test backup/restore and load, and reconcile pilot reports. Use the dedicated Zone MySQL database for the live office. Validate paginated analytics reads and asynchronous exports before larger concurrent rollouts. Pilot sign-off and secure exam execution remain separate gates in the [Zone roadmap](../docs/ZONE_CITY_SCHOOL_ROADMAP.md).
