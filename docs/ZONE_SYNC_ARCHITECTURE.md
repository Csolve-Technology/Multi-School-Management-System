# Zone–city synchronization architecture

This is the recommended production design for East Oromia Zone and its independent city systems. It matches the connector already implemented in this repository. Use the [city onboarding runbook](ZONE_CITY_CONNECTOR.md) for installation steps and the [reporting contract](../zone-platfrom/server/examples/REPORTING.md) for the snapshot schema.

The Zone dashboard never opens a city database. Each city keeps its own Laravel installation, MySQL database, logins and school operations. The city initiates every exchange. City work continues if the Zone is unavailable.

## Recommended approach

Use **city-initiated, scheduled, two-way HTTPS exchange** with durable local and central queues.

1. The city worker reads only approved local aggregates and its private inbox.
2. The city posts a bounded JSON page to `POST /api/v1/exchange` on the Zone.
3. The Zone stores the accepted report or delivery update in the dedicated Zone MySQL database.
4. The same exchange returns that city’s queued instructions.
5. The city stores those instructions locally, then later returns receipts and operator replies.

This is more reliable than the Zone connecting into 37 city databases, and more practical than real-time replication across independent hosts. Near-real-time behaviour comes from short polling intervals, not from live cross-database queries.

```text
City MySQL  -->  city daily aggregates  -->  city connector worker
                                              |  HTTPS, city-initiated
                                              v
                                    Zone /api/v1/exchange
                                              |
                                              v
                                    Zone MySQL reporting + queues
                                              |
                                              v
                                    Zone dashboard reads Zone data only
```

## 1. Data synchronization

### What moves

| Direction | Payload | When |
| --- | --- | --- |
| City → Zone | Closed-day school aggregates. The first upload for a date sends the full roster; later hours send only new or changed schools | After the city finalizes that day’s `school_daily_metrics`, then hourly. Empty or missing aggregates are not published over a stored Zone day |
| Zone → City | Scoped instructions: announcements, plans, interventions, textbook movements, exam schedules | As soon as the Zone publishes them |
| City → Zone | Technical receipts, acknowledgments, progress and completion notes | On the next successful poll |

The automatic adapter sends enrollment, attendance, gender when complete, teachers, staff and sections. Missing values stay missing. Zero is used only when the city actually recorded zero. Personal records, student lists, exam papers and answer keys are not synchronized.

### How often

Use **scheduled intervals**, staggered per city. Do not run synchronization inside a city page request.

| Channel | Recommended interval | Reason |
| --- | --- | --- |
| Workflow poll and replies | Every 2 minutes | Announcements and assignments should arrive quickly without a permanent connection |
| City and school aggregate sync | Every hour | Sends only new or changed school rows, then verifies the Zone checksum and city totals |
| Late correction | Manual `correct YYYY-MM-DD` after the local aggregate is finalized | Replaces that date with the next revision |
| Reconciliation review | Daily by Zone operators | Check last contact, last report, coverage, hourly status and oldest pending delivery |

`php scripts/zone/sync.php run` polls workflows every time and runs the hourly incremental report sync when it is due. The worker catches up closed days from `start_date` through yesterday in Africa/Addis_Ababa, at most 14 changed days per hourly cycle.

Real-time push from the Zone into cities is not recommended for this estate. Many cities will sit behind ordinary hosting, firewalls or intermittent links. City-initiated polling works without opening inbound ports on city servers.

### Example schedule

Finalize city aggregates first, for example after 01:15. Then run the connector:

```cron
1-59/2 * * * * cd /srv/city && /usr/bin/php scripts/zone/sync.php run >> /srv/private/eo01/worker.log 2>&1
```

Give each city a different minute or second offset so 37 workers do not hit the Zone at the same instant.

## 2. Centralized storage

Each record has one authoritative home.

| Data | Remains in the city database | Stored at Zone level |
| --- | --- | --- |
| Students, staff, guardians, attendance registers, marks, fees | Yes | No |
| School operations, CMS, local users and permissions | Yes | No |
| Daily school aggregates used for Zone dashboards | Source of truth | Approved snapshot copy |
| City and school directory used by Zone filters | Local IDs and names | Zone IDs such as `MECHARA:12` |
| Zone announcements, plans, allocations, interventions, exam schedules | Local inbox copy | Official record and delivery ledger |
| Delivery receipts and city replies | Local outbox until confirmed | Central status history |
| Connector credential | Private city file; Zone stores only a digest | Digest, UUID, last contact |

The Zone dashboard reads only the Zone MySQL database. A city outage delays that city’s updates; it does not block other cities or the dashboard.

Do not copy city operational tables into the Zone. Do not point the Zone at `mmschool` or any other city database.

## 3. Security

- **Independence:** Zone and city keep separate hosts or vhosts, databases, credentials and backups.
- **Opt-in:** `ZONE_INTEGRATION_ENABLED` stays false until that city is approved.
- **Authentication:** each installation has a UUID and a 64-character bearer credential. The Zone stores only `sha256` of the token. Rotation and revocation are Zone administrator actions.
- **Authorization:** the authenticated installation decides the city code. A city cannot submit another city’s report or read another city’s queue. School inbox access is limited to approved local operators.
- **Transport:** production uses HTTPS only, with certificate verification and no redirects. Loopback HTTP is allowed only for a same-machine test with `ZONE_LOCAL_SYNC=1`.
- **Least data:** snapshots contain official school names and counts. They exclude personal identifiers, contacts and raw results.
- **Secrets:** keep `credential` and `installation.json` outside the web root and Git. Never put tokens in URLs, screenshots or support messages.
- **Browser vs machine:** Zone staff sign in with Zone accounts. `/api/v1/exchange` is a machine route and does not use city or Zone browser sessions.
- **Audit:** registration, rotation, revocation, deliveries and report revisions are recorded. Technical `Received` means stored, not approved.

## 4. Performance

Protect both platforms by keeping work small, local and bounded.

- The dashboard never fans out to city databases on page load.
- The city worker reads already aggregated `school_daily_metrics` rows, not live student tables.
- One worker lock per city prevents overlapping runs.
- Each poll sends at most two pages, 50 events and 50 instructions.
- A report contains at most 1,000 schools and 4 MiB.
- Connect timeout is 4 seconds; request timeout is 12 seconds.
- The Zone accepts at most 30 successful exchanges per installation per minute.
- City aggregation and Zone synchronization stay separate jobs.

If a city is slow or offline, only that city’s queue waits. Other cities and Zone users continue.

## 5. Reliability

The design assumes retries, not perfect networks.

- Reports and deliveries are accepted only after a matching confirmation.
- Retrying the same report revision with the same contents does not double-count.
- A changed payload for an accepted revision is rejected.
- Workflow poll and daily reporting have independent retry clocks, exponential delay and jitter.
- Authentication or validation failures wait 30 minutes; transient errors retry sooner, up to 30 minutes.
- The city inbox commits instructions before sending a technical receipt.
- Local replies stay in the outbox until the Zone confirms them.
- A missing report day is not treated as zero. Coverage shows who has not reported.
- Hourly sync waits for finalized city aggregates, adopts an already stored Zone checksum after an upgrade, and refuses a correction that would clear previously reported school metrics.
- Validation failures, duplicate revisions, checksum mismatches and incomplete transfers stay in the local journal with retry clocks and a sync log. `status` shows the hourly checkpoint and recent errors.
- Operators investigate last contact older than three polling intervals, a stale last report, rising pending age, or worker failures.
- Recovery uses `status`, `correct` and `repair`. Do not delete the local journal to clear a backlog.

City systems remain usable during a Zone outage. When the link returns, the worker catches up closed days and queued replies.

## 6. Scalability

The registry is not limited to 37 cities. Add each installation with its own code, UUID, credential, private directory and staggered schedule.

Scale by keeping the same pattern:

- one independent city database per city
- one Zone reporting database
- bounded city-initiated exchanges
- no shared city credentials
- no cross-city school IDs without the city code prefix

Pilot one city, reconcile totals, then add cities in small groups. Before a large concurrent rollout, measure poll latency, queue drain time, Zone MySQL load and dashboard read time with representative school counts and broadcasts.

## What the Zone dashboard shows

The dashboard is current as of the latest accepted city snapshots and delivery updates. It is not a live query of city operations.

- Enrollment and other stock figures use the latest snapshot in the selected period.
- Attendance and pass rates use pooled event counts.
- Coverage counts schools that reported, not every metric.
- Last contact and last report show whether a city is synchronizing.

## Practical operating rules

1. Keep city systems independent and the connector optional.
2. Let cities initiate HTTPS exchange; do not open city databases to the Zone.
3. Poll workflows every 2 minutes; synchronize changed city and school aggregates every hour.
4. Store operational records in the city and approved summaries plus Zone workflows in the Zone.
5. Use one credential per city, HTTPS, and least-privilege operators.
6. Bound every sync job so neither platform is slowed by the other.
7. Retry safely, quarantine conflicts and never invent missing totals.
8. Onboard cities one at a time, then expand toward 37 and beyond.

Related documents: [Zone office setup](../zone-platfrom/README.md), [add a city](ZONE_CITY_CONNECTOR.md), [roadmap](ZONE_CITY_SCHOOL_ROADMAP.md).
