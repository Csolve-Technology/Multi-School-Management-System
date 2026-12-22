# Add a city to East Oromia Zone

Use this procedure once per independent installation. There is no 37-city hard limit. **The 37 demonstration cities are not the real registry.** Do not copy a working connector directory into a new city. No connector is activated by a normal city upgrade. The Zone never opens a city database or requires a public city API. The exchange design, schedules and storage split are described in [Zone–city synchronization architecture](ZONE_SYNC_ARCHITECTURE.md).

## Local loopback test

Production still requires HTTPS. For a same-machine XAMPP test only, set `ZONE_LOCAL_SYNC=1` in `zone-platfrom/.env` and start the office with `php zone.php serve`. Set the same flag in the city `.env` when running `php scripts/zone/sync.php`. The connector then accepts `http://127.0.0.1:PORT` and the Zone accepts loopback exchanges. Do not set this flag on a public host. Register the city with `php zone.php connect register CODE "Official Name"` if the local office is not on HTTPS.

## 1. Prepare the Zone once

1. Follow the [standalone office setup](../zone-platfrom/README.md). Use a separate staging host and storage first. Back up the Zone database using an SQLite-aware backup and rehearse restoration. Run `php zone.php init` from `zone-platfrom/server` with `ZONE_DEMO` unset. This adds the connection, queue, rate-limit, revision and audit tables. Use local storage with WAL support, not a shared filesystem.
2. Deploy the built frontend and server together. Expose **only** `server/public` on a dedicated HTTPS origin. Forward `/api/*` to `index.php`. With TLS termination configure a trusted server to set PHP `HTTPS=on` **only for verified HTTPS requests** and pass `HTTP_AUTHORIZATION`. Never trust a client-supplied forwarding header. Restrict direct access to the origin. Do not enable sample mode.
3. Require administrator MFA at the gateway. Allow `/api/v1/exchange` through the browser login gateway as a machine route **only**; it requires its own per-installation bearer token and UUID. Set a 4 MiB body limit, edge rate limits, timeouts and access logging without request bodies or credentials. Use restricted accounts, encrypted disks/backups and a retention policy. Suppress production PHP debug output.
4. Maintain a controlled roster with the official code, name, installation owner, school IDs, operator approvals, reporting dates, pilot outcome and activation date. Never put credentials in this roster, Git, URLs, screenshots or support messages.

## 2. Register one city

1. Sign in as a Zone administrator at the **non-demo HTTPS** office. Open **Administration & Settings → City connections → Register city**. Use a permanent code such as `EO01` and the verified official city name. Use the **exact** existing code/name if taking over a manually imported city. Verify that its current school IDs, names and levels match the local installation. Use a first sync date **after** the last manual reporting date.
2. Securely deliver the returned installation UUID and one-time credential to that city's authorized administrator. Only the digest is stored at the Zone. If lost, rotate the credential; do not re-register or reuse a different city's token.
3. An enrolled city is **not yet online**. The dashboard directory and totals are populated by its first approved report, not by enrollment. Check **Last contact**, **Last report**, school count and pending deliveries separately.

## 3. Configure the existing city

Deploy `scripts/zone/connector/`, `scripts/zone/sync.php`, `config/education_bridge.php`, the inbox controller and view, and the guarded routes through the normal city release. No city schema changes, permission seeds, installer or database reset. Check CLI PHP 8.2+, cURL with a current CA trust store, PDO SQLite, mbstring and the normal city DB driver. Keep the existing local aggregation schedule operational.

Create a **private absolute directory outside all web roots and the checkout**, for example `/srv/private/eo01` or `C:\EducationData\EO01`. Restrict access to the worker and office application. The CLI needs read access to `installation.json` and `credential` plus write access to this directory. Laravel needs access to the SQLite inbox and journal, not the credential. Use OS permissions/ACLs, distinct service identities where possible and a protected parent directory. Deny unrelated tenants access. Do not allow a web request to change connector configuration.

Put only the one-time token in `credential` (plain text, no quotes or BOM, restricted to the worker). Create `installation.json` from this **illustrative** example; replace all identity, school and calendar values:

```json
{
  "origin": "https://zone.example.org",
  "code": "EO01",
  "uuid": "REPLACE-WITH-ISSUED-UUID",
  "modules": ["announcements", "planning", "resources", "interventions", "exams"],
  "approved_daily_reporting": false,
  "start_date": "2026-12-01",
  "terms": [
    {"from":"2026-09-01","to":"2027-01-31","year":"2026/2027","semester":"Semester 1"},
    {"from":"2027-02-01","to":"2027-08-31","year":"2026/2027","semester":"Semester 2"}
  ],
  "levels": {"7":"Primary","8":"Secondary","14":"Preparatory"},
  "aliases": {"7":"Example Primary School"}
}
```

- Origin is HTTPS only, with no path, query, credentials or trailing slash. No redirects or certificate exceptions.
- Map **every active enabled school**, excluding the platform office ID, to its reviewed level (`Preprimary`, `Primary`, `Secondary` or `Preparatory`). Use canonical numeric IDs as object keys. An alias is an optional approved official display name; otherwise `sm_schools.school_name` is used. Confirm organization ownership and avoid renamed, transferred or reused IDs until reconciled. `EO01:7` is distinct from `EO02:7`.
- Use Gregorian reporting dates and explicitly approved, gap-free term mappings. Do not copy example semester dates as policy. Update mappings before the next period. The current roster applies to backfill; do not start before the roster is valid. `modules` selects the instruction types polled. Disabled types remain queued. The example does **not** authorize daily transmission.

Add only these settings to the **city's** existing `.env` after approvals. The example user IDs are placeholders:

```dotenv
ZONE_INTEGRATION_ENABLED=true
ZONE_CONNECTOR_DIR=/srv/private/eo01
ZONE_CITY_OPERATORS=8,9
ZONE_SCHOOL_OPERATORS=7:28,8:51,14:103
```

City operators must be active platform city officers. School entries are `localSchoolId:localUserId` for active staff at their own school. No grants are automatic. Empty lists deny access. Existing authentication, tenant checks, 2FA middleware and CSRF remain in force. Refresh config and route caches using the city's normal release procedure. On Windows use the canonical path without a trailing separator.

## 4. Test, authorize and schedule

From the city repository root as the dedicated CLI worker:

```sh
php scripts/zone/sync.php init
php scripts/zone/sync.php check 2026-12-01
php scripts/zone/sync.php run
php scripts/zone/sync.php hourly
php scripts/zone/sync.php status
```

`init` binds the separate local journal to the UUID. `check` performs a read-only aggregate/roster validation with **no network traffic**. With daily reporting off, `run` polls for selected instructions and returns any queued responses. Confirm contact in the Zone panel. Check the selected date against the local city dashboard and original registers. Do not interpret zero attendance from a missing aggregation job as actual absence.

After the city approves automatic publication, set `approved_daily_reporting` to `true` in the private JSON and run again. The first report registers the schools. Review **Reporting Coverage** and a school-level total against the same cutoff. The worker then synchronizes closed days every hour, beginning with `start_date` and catching up through yesterday (Africa/Addis_Ababa). The first upload for a date sends the full roster. Later hours send only new or changed schools. After each upload the city asks the Zone to confirm the stored checksum and city totals. Use the city's established process to finalize `school_daily_metrics` before upload. The worker never recomputes, writes to, or repairs those city tables. A day whose aggregates are not yet finalized is skipped, not published as zero. A later correction cannot clear metrics the Zone already stored. After an upgrade, the city adopts the stored Zone checksum when the current aggregates still match, instead of resending the day. Use `correct` for a full-day correction. `php scripts/zone/sync.php status` shows the hourly checkpoint, pending upload, retry clocks and recent sync log.

Only after the manual cycle succeeds, add a bounded **city-side** cron or Task Scheduler job. Example for a two-minute interval with a city-specific offset, after changing the paths:

```cron
1-59/2 * * * * cd /srv/city && /usr/bin/php scripts/zone/sync.php run >> /srv/private/eo01/worker.log 2>&1
```

Stagger jobs across installations; use different minute or scheduler second offsets. Monitor exit codes and rotate logs. The worker uses a nonblocking process lock, 4-second connect and 12-second request timeouts, two pages per poll, at most 50 events and 50 deliveries per page and 1,000 schools per report. It handles reporting and workflow retries independently with persistent exponential delays and jitter. The Zone limits successful exchanges to 30 per installation per minute. Do not run this in a city user's request or point multiple machines at a shared inbox file.

## 5. Prove two-way workflow delivery

1. Create an announcement for **one** test school. Confirm a separate city office copy and the intended school's copy under `/education-inbox` on their existing authenticated city installation. Verify that another school and a different city do not see it.
2. Acknowledge the city copy. From the school account send progress and completion notes without personal data. Refresh **City connections → Recent deliveries** after the next polls. Technical `Received` means the item is committed to the local inbox, not that a person has read or approved it. Replaying an existing delivery does not reset a completed task.
3. Repeat with a city-wide and Zone-wide announcement. Verify annual milestones and review decisions, intervention assignments, textbook allocations and dispatches, and exam schedules. Recipients are captured at creation for enabled registrations with directory schools. A city-only intervention has no school recipients. Existing work, newly added cities/schools and items created during revocation are not retroactively broadcast. Issue a reviewed follow-up where required.
4. Replies are scoped delivery statuses and notes. They **do not** change formal approval, financial inventory, school grades or exam results. Question banks, answer keys, student records and raw exams are not sent. Exam execution is a separate project. The automatic adapter sends enrollment, daily attendance and supported aggregate gender/staff/section counts, not every field available in the [manual reporting contract](../zone-platfrom/server/examples/REPORTING.md).

## Operations and recovery

- **Protocol:** `POST /api/v1/exchange` over TLS with `Authorization: Bearer …`, JSON `{version:1, uuid, code, kinds, events}`, `{version:1, uuid, code, report}` or `{version:1, uuid, code, verify}`. The authenticated installation determines the code. Both ends verify identity. A report has `date`, `year`, `semester`, `schools`, and monotonic `revision` per date. Optional `mode:"delta"` sends only changed schools after the first full roster for that date. The Zone rejects conflicting, stale, incomplete and cross-city updates; a retry with the same contents does not duplicate totals. A delta or correction cannot clear a previously stored school snapshot. Verification succeeds only when the stored checksum and city totals match.
- **Delivery:** originating writes and queued commands commit together. City inbox inserts and technical receipts commit together. Local replies and the pending outbox commit together. The server validates destination, version, sequence and transition. Only confirmed uploads leave the pending queue. Business status and replay state are independent. The panel shows the newest 100 deliveries, not a permanent audit export.
- **Alerts:** investigate contact older than three polling intervals, rising oldest pending age, a stale last report, incomplete roster, or nonzero worker failures. `status` shows the daily checkpoint, pending date and Unix retry times. HTTP 401/403: verify deployment, HTTPS forwarding, credential and UUID. 422: reconcile the report period, approved roster, source data or delivery state. 429/5xx/timeout: allow automatic retry and check host capacity. Never delete a journal to clear a backlog.
- **Corrections:** after updating a finalized local aggregate, `php scripts/zone/sync.php correct YYYY-MM-DD` sends the next revision for an already synchronized date. For a **definitively rejected**, still-pending report, correct the source and mappings, then `php scripts/zone/sync.php repair YYYY-MM-DD` to rebuild the pending payload without incrementing its revision. Never repair an uncertain timeout; retry the original first. If the Zone already accepted different data for that revision, stop and reconcile from backups. A correction cannot remove previously reported schools.
- **Rotate or suspend:** stop the job, rotate the credential from the Zone panel, replace the worker secret securely, restart and verify. **Revoke** disables the existing credential immediately; rotation re-enables it. To roll back locally stop cron, disable the master flag and refresh city caches. Preserve both databases and their journals. Manual uploads stay blocked for registered codes. Verify signed-off retention and backup recovery before production.
- **Rollout:** run the disposable `tests/Zone/exchange.php` simulation, then two staging installations with actual TLS and different local operators. Test missing reports, partial outages, acknowledgement recovery, unauthorized access, backup restoration and concurrent dashboard reads. Pilot one of the seven existing cities, reconcile, then add the other six in small groups. Expand toward 37 only with per-city sign-off. Verify peak latency, lock contention, queue drain time and disk growth under representative enrollment and broadcast volume. The local 37-city simulation proves functional routing, not concurrent production capacity or remote deployment.
