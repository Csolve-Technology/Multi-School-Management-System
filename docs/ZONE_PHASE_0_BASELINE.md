# Phase 0 — East Oromia city baseline

This is a local assessment for the [Zone–City–School roadmap](ZONE_CITY_SCHOOL_ROADMAP.md). It does not install the Zone application, connect cities or approve production rollout.

## 1. Collect a local inventory

Run from the city project root with the site's PHP CLI and existing Composer dependencies. Prefer a protected, isolated restore or a read-only database account. Use the **same agreed, closed school day** across cities. The date is the Gregorian `metric_date` in the database, not an academic year label.

```bash
php scripts/zone-baseline.php --site=C01 --date=2026-12-17 --release=pilot-build-1
```

Replace the example values. `--site` is a non-personal inventory code (letters, digits, `_` or `-`), **not** a tenant selector. `--release` is an optional operator-supplied release tag or commit. The tool reads only the configured default database. Run it separately at each installation; changing the site label does not change databases.

The CLI loads Laravel environment and configuration without starting application providers, scheduling jobs, registering users, running migrations, generating missing metrics or calling a Zone API. It prints JSON to standard output. Keep reports in approved restricted storage outside the web root and repository. Do not include credentials, database dumps, names or contact details in the register.

- Exit `0`: report produced. Inspect `review`; a successful run is **not** a readiness decision.
- Exit `1`: dependencies, configuration or database access failed. Resolve locally without sharing credentials.
- Exit `2`: invalid site, date or release argument.

### Interpret the results

- `tables_present` indicates schema availability, not module activation. `migration_count` alone cannot prove two schemas are identical.
- `active_schools` counts the current active roster excluding `city.platform_school_id`. Schools without an organization remain in expected coverage. Confirm the office ID and roster against the city's official list.
- `latest_metric_date` is the latest available date for any currently active school. It does not imply all schools submitted. `snapshot` uses only the requested date.
- `snapshot.students_active` is a point-in-time count for reporting schools. Do not add daily enrollments or treat them as distinct students across cities.
- `attendance_percent` is `100 × sum(present) / sum(recorded)` across reporting schools; a zero denominator returns `null`. A missing snapshot is not zero attendance.
- Partial results are for reconciliation, not ranking. Resolve duplicate or invalid data at the source. Do not fill gaps with live figures. For historical reports reconcile roster changes separately; this baseline uses today's active school list.
- `curl_loaded` and `openssl_loaded` do not demonstrate outbound connectivity. A configured queue driver does not establish that a worker or cron is running.

## 2. Complete the seven-city register

Use a private copy of this register. Codes are placeholders until the Zone and City Offices agree on assignments. Record evidence references and sign-off, not personal or operational secrets.

| Site | City IT owner / build | Reporting date and coverage | Hosting and jobs | Restore evidence | Open issues / approval |
| --- | --- | --- | --- | --- | --- |
| C01 | Pending | Pending | Pending | Pending | Pending |
| C02 | Pending | Pending | Pending | Pending | Pending |
| C03 | Pending | Pending | Pending | Pending | Pending |
| C04 | Pending | Pending | Pending | Pending | Pending |
| C05 | Pending | Pending | Pending | Pending | Pending |
| C06 | Pending | Pending | Pending | Pending | Pending |
| C07 | Pending | Pending | Pending | Pending | Pending |

For each city, record:

- Installed revision, deployment method (including direct Git checkouts), schema history, PHP CLI versus web version, enabled modules and whether school subdomains are in use.
- Hosting limits, disk space, database size, cron and queue execution history, time zone, school-day cutoff and approved outbound HTTPS capability.
- Roster reconciliation, academic-year and grade mappings, school transfers and closures. Compare the stored snapshot with the city dashboard at equivalent scope; investigate academic-year or cutoff differences before signing off.
- Normal and peak student concurrency, exam autosave frequency, representative page and report timings, acceptable latency and outage procedures.
- Backup age, retention, recovery owner, maximum acceptable data loss and restoration time. Record actual recovery exercise results.

## 3. Prove the baseline in isolation

Run the synthetic fixture checks using PHP CLI with `pdo_sqlite` and existing Laravel dependencies:

```bash
php tests/Zone/baseline.php
```

The test creates two independent in-memory databases with overlapping school IDs and different platform tenants, an empty schema and additional edge cases. Reads run under SQLite `query_only`. The test does not boot the city application or use the configured city database.

These tests are **not** a full installation or recovery drill. Before Phase 1 sign-off:

1. Provision isolated staging hosts with no production connections, credentials, cron, messaging, payment or delivery integrations. Restore approved, sanitized backups for two representative cities to separate databases. Verify the selected backup, restore time and reconciled totals.
2. Use a third isolated, empty database for a [fresh installation](CITY_NEW_INSTALL.md) without Zone variables. Never use the installer against a restored or live city.
3. In each staging environment, record expected results for login, school routing, City Office permissions, school isolation, admission, ID cards, attendance, fees, notices, inventory, exams, reports, exports and CMS. Confirm school ID collisions across cities cannot mix their results.
4. Preserve the release identifiers and results for comparison after the release-isolation changes. Do not deploy or register any city from this exercise.

## 4. Decision gate

- [ ] City IT: seven inventories reviewed, unresolved differences assigned to owners.
- [ ] Education leads: school identifiers, academic calendars, KPI denominators, cutoffs, reporting deadlines and textbook units agreed.
- [ ] Data owner: permitted fields, access, retention, audit, exception handling and evidence storage approved.
- [ ] Exam board: release authority, accommodations, retakes, interruptions, marking and appeal policy approved.
- [ ] Operations: load budget, backup restore, recovery objectives and alert ownership verified.
- [ ] QA: two restored city baselines and a fresh installation verified with no Zone configuration.

Record decision date, responsible approvers and evidence locations. **Next engineering milestone:** isolate the Zone and city release artifacts and prove that a Zone-only release cannot change an existing or fresh city installation.
