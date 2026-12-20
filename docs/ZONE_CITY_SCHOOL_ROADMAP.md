# East Oromia Zone–City–School implementation roadmap

**Status:** Phase 0 in progress. Start with the [read-only city inventory, fixture tests and sign-off checklist](ZONE_PHASE_0_BASELINE.md). The Zone application, connector, configuration keys, tables and APIs described below are proposed work. Do not run Zone migrations or change live city settings based on this document.

**Scope:** Connect the seven independent city installations and onboard more than 30 additional cities without moving their operational databases or replacing their existing school systems.

**Decision:** Build one Zone Education Office application for coordination and reporting. Add an optional connector to the existing city application. Cities retrieve approved work from the Zone, distribute it to schools locally and return acknowledgments, progress and results. Existing city and school operations must not depend on Zone availability.

## Contents

- [Architecture and ownership](#architecture-and-ownership)
- [Existing code and reuse decisions](#existing-code-and-reuse-decisions)
- [Shared repository and release safety](#shared-repository-and-release-safety)
- [Data model and identity](#data-model-and-identity)
- [Communication and synchronization](#communication-and-synchronization)
- [Permissions and approvals](#permissions-and-approvals)
- [Business workflows](#business-workflows)
- [Dashboard and reporting](#dashboard-and-reporting)
- [Delivery phases and acceptance gates](#delivery-phases-and-acceptance-gates)
- [Testing and operational readiness](#testing-and-operational-readiness)
- [Migration, rollout and recovery](#migration-rollout-and-recovery)

## Architecture and ownership

| Level | Owns | Receives and returns |
| --- | --- | --- |
| Zone Education Office | Official plans, city targets, central allocations, common exams, directives, consolidation and final approvals | Publishes approved instructions; receives status, exceptions and authorized reports |
| City Education Office | Local coordination, school assignments, city stock custody, mapping and review | Retrieves Zone instructions, assigns schools, verifies submissions and reports upward |
| School | Local users, students, operations, implementation evidence, receipt confirmations and exam attempts | Works through the existing city installation; submits evidence and results to its City Office |

Use a separate Laravel application and SQL database for the Zone. Start with modules in one application, an API, background workers, private file storage and a reporting database schema. Separate exam, delivery and bulk reporting queues so a large export cannot delay urgent work. Add capacity based on load tests rather than the number of cities alone.

Each city keeps its own Laravel installation, database, login, domains, school tenancy, permissions and CMS. The connector runs locally using scheduled jobs. Schools use their existing accounts and dashboards; they do not need another installation or a Zone account.

**Normal communication path:**

1. The Zone approves a version of an instruction and creates a delivery record for each targeted city.
2. Each city initiates outbound HTTPS requests to collect its instructions and acknowledge durable receipt.
3. City staff distribute work to authorized schools, or an approved routing rule does so automatically.
4. Schools complete local tasks. The city reviews submissions and sends decisions, progress and exceptions upstream.
5. The Zone updates reporting views, requests corrections if necessary and closes the activity after acceptance.

The Zone dashboard queries its own reporting data. It does not open connections to city databases or wait for every city to respond on each page load. A city outage delays synchronization for that city only. Record-level access, if authorized, is a separate city-controlled workflow.

## Existing code and reuse decisions

| Repository component | Implementation decision |
| --- | --- |
| [Organization](../app/Models/Organization.php), [City helpers](../app/Helpers/CityHelper.php) and [city configuration](../config/city.php) | Preserve local organization scopes. The hierarchy resolves schools within one database; use a Zone registry across installations. Exclude the configured platform school, not a hard-coded ID. |
| [City routes](../routes/admin_tenant.php) and [CityReadOnlyMiddleware](../app/Http/Middleware/CityReadOnlyMiddleware.php) | Add permission-protected City Office workflow routes. Do not weaken read-only access to school operations or use emergency access for routine delegation. |
| [CityLiveDashboard](../app/Services/CityLiveDashboard.php), [CityAggregateMetrics](../app/Console/Commands/CityAggregateMetrics.php) and [scheduler](../app/Console/Kernel.php) | Reconcile live academic-year filters with scheduled counts. The scheduled command defaults to today at 01:15; that is not necessarily a completed school day. Use an explicit reporting cutoff. |
| [Notice controller](../app/Http/Controllers/Admin/Communicate/SmNoticeController.php) | Reuse local notification channels through a school-scoped adapter. Track delivery and official acknowledgment separately. |
| [Inventory receiving](../app/Http/Controllers/Admin/Inventory/SmItemReceiveController.php) | The purchase flow can create expenses and bank entries. Introduce a non-purchase transfer receipt for donated or allocated textbooks. |
| [Exam administration](../app/Http/Controllers/Admin/OnlineExam/SmOnlineExamController.php) and [student exam delivery](../app/Http/Controllers/Student/SmOnlineExamController.php) | Reuse compatible local capabilities behind an adapter. Validate local academic, class, section and subject mappings, timing, answer recovery and marking before authorizing common exams. |

## Shared repository and release safety

Keep one GitHub repository and produce two independently deployable artifacts. Preserve the current city application at the repository root. A possible layout is:

```text
app/, resources/, routes/, database/     Existing city application
Modules/ZoneIntegration/                Optional city connector
zone-platform/                          Separate Laravel application and migrations
contracts/zone-api/                     Versioned specifications and test fixtures
scripts/cpanel-deploy.sh                Existing city deployment path
scripts/zone-deploy.sh                  Proposed independent Zone deployment
```

**Release isolation is the first engineering milestone.** The [current cPanel workflow](../.github/workflows/deploy-cpanel.yml) updates a checkout from `main`, and [cpanel-deploy.sh](../scripts/cpanel-deploy.sh) runs normal Laravel migrations. A feature flag alone does not isolate code copied by Git or migrations discovered by Laravel.

1. Inventory automated deployments and manual `git pull` sites. Before adding the Zone runtime, ensure city releases exclude Zone files from served directories and migration discovery. Convert full-checkout deployments to tested release artifacts or an equivalent isolated layout.
2. Give the Zone its own web root, dependencies, application key, database credentials, queues, storage and deployment approvals. Zone-only releases must not deploy cities.
3. Maintain three migration tracks: existing city migrations, explicitly installed connector migrations and independent Zone migrations. Use additive changes first; defer destructive changes until all supported versions no longer need the old schema.
4. Test shared contract changes against both targets. Deploy a compatible Zone receiver first, then upgrade cities in waves. Support the previous contract during the rollout.
5. Keep the existing [new-install and production-update procedures](CITY_NEW_INSTALL.md) valid. Never rerun the installer, replace an existing `.env`, reset a production database or overwrite live CMS content to enable integration.

### Proposed city feature flags

All flags default to `false` when absent. Existing installations must not need to add these settings.

```dotenv
ZONE_INTEGRATION_ENABLED=false
ZONE_REPORTING_ENABLED=false
ZONE_ANNOUNCEMENTS_ENABLED=false
ZONE_PLANNING_ENABLED=false
ZONE_RESOURCES_ENABLED=false
ZONE_EXAMS_ENABLED=false
```

Only an enrolled city needs `ZONE_API_URL`, `ZONE_CITY_UUID` and a securely provisioned service credential. The master switch, module flag, required schema and registration must all be valid before enabling a feature. If configuration is incomplete, stop the connector, alert the operator and leave existing city operations available.

When disabled, register no active connector schedules, outbound requests, visible menus or automatic role grants. Never change existing school permissions as a side effect of installation.

## Data model and identity

The following are proposed logical entities, not a requirement to create every table in the first release.

| Domain | Zone database | City database or connector |
| --- | --- | --- |
| Registry | `cities`, `city_installations`, `zone_schools`, `school_mappings`, `academic_periods` | Local school, calendar, grade, subject and resource mappings |
| Access | Zone users, roles, permissions, scoped grants, integration clients | Existing users and roles plus explicit workflow permissions |
| Workflow | Definitions, published revisions, city assignments, approvals and status history | School assignments, submissions, review decisions, evidence references |
| Planning | Plans, objectives, indicators, targets and accepted reports | Local activities, school targets, progress revisions and evidence |
| Resources | Catalog, Zone stock ledger, allocations, shipments and reconciliations | City and school custody ledgers, receipts, discrepancies and returns |
| Exams | Paper versions, schedules, readiness, participation, approved results and appeals | Local roster mappings, attempts, answer checkpoints and submission receipts |
| Communications | Announcement revisions, recipient snapshots and office acknowledgments | Local recipients, notifications, read state and responses |
| Synchronization | Command feed, inbox, outbox, checkpoints, failures and audit history | Separate local inbox, outbox, checkpoints, retry state and audit history |
| Reporting | School facts, metric definitions, reporting periods and coverage | Validated snapshots and submission history |

### Identity and consistency rules

- Assign immutable UUIDs to cities, schools and shared business objects. Keep all existing local IDs. A school with local ID `5` in one city is unrelated to school `5` in another.
- Enforce a unique active mapping for `(city_uuid, local_school_id)`. Track effective dates for transfers, closures and replacements. Preserve historical ownership.
- Map academic years, terms, grade levels, subjects and editions explicitly. Unmapped records require review; never guess from a display name.
- Each object has one authoritative writer. The Zone owns an approved plan; a city owns its school assignments; the receiver owns its confirmation. Other copies are read-only projections.
- Link child assignments to the parent assignment and published revision. Store the actor, organization, previous and new state, reason, timestamps and correlation ID on every decision.
- Store timestamps in UTC and retain the local school-day and academic-calendar context. Use server-controlled deadlines and record the time zone displayed to users.

## Communication and synchronization

### Proposed API contract

Publish an OpenAPI specification and sample fixtures before building the two clients. The Zone hosts the following versioned endpoints; cities initiate requests.

| Method and path | Purpose |
| --- | --- |
| `POST /api/v1/connector/status` | Report installation version, capabilities, health and roster revision |
| `GET /api/v1/commands?after={cursor}` | Fetch a bounded page of instructions for the authenticated city |
| `POST /api/v1/receipts` | Confirm durable storage or reject an invalid instruction with a reason |
| `POST /api/v1/events` | Upload progress, review decisions, shipment receipts, acknowledgments and exam status; return a decision per event |
| `POST /api/v1/metrics` | Submit a dated reporting batch with revision, expected row count and metric definition version |
| `GET /api/v1/reconciliation` | Identify missing deliveries, revisions, reporting periods and unresolved discrepancies |

Use restricted, short-lived file access for approved documents and a separate protected channel for examination materials and responses. Do not place files, answer keys or personal records in ordinary message logs.

A typical event envelope:

```json
{
  "event_id": "b55140b3-6b32-4412-802b-c2dae4a8d1a2",
  "event_type": "plan.progress_submitted",
  "entity_uuid": "1bf10e46-9d20-4278-a143-52194964ee33",
  "entity_version": 3,
  "schema_version": 1,
  "occurred_at": "2026-12-20T08:00:00Z",
  "payload": { "period": "Q1", "achieved": 84, "target": 100 }
}
```

### Delivery guarantees

1. Commit each business change and its outgoing message in the same local database transaction.
2. Deliver at least once. Save incoming messages in a durable inbox before acknowledging them. Advance the feed cursor only through durably stored messages.
3. Enforce uniqueness on source and event ID. Apply the business operation and mark the message processed in one transaction. Use additional business keys for stock postings, exam submissions and report revisions.
4. Validate message type, sender scope, target school, version and allowed state transition. Reject stale changes, request missing revisions and quarantine conflicting submissions for review.
5. Retry transient failures with increasing delays and jitter. Expose failed deliveries, oldest queued message, last success and targeted replay in an operator console.
6. Reconcile expected records against confirmed records periodically. A receipt means stored, not reviewed, approved or completed.

Start with staggered polling: 1–2 minutes for urgent announcements where supported, 5 minutes for assignments, 5–15 minutes for progress and 15–30 minutes for operational metrics. Publish finalized daily reports after the agreed cutoff. Use a separately tested exam schedule. On limited cPanel hosts, use bounded, non-overlapping cron jobs. Do not promise instant delivery to offline sites.

## Permissions and approvals

| Role | Permitted responsibilities |
| --- | --- |
| Zone administrator | Register installations, assign scoped access, manage integration health; no automatic access to exam content |
| Zone director and delegated approvers | Approve plans, sensitive broadcasts, allocations and official releases within assigned scope |
| Zone planning, logistics, exam and communications officers | Create and manage work in their own departments |
| Monitoring officers and auditors | View authorized reports and history; export only with explicit permission |
| City director and coordinators | Acknowledge instructions, assign schools, verify submissions and report upward |
| School head, teacher, storekeeper and proctor | Perform assigned tasks in their school; confirm handoffs or submit evidence within role |
| Student | Access eligible examinations and released personal results only |

Implement server-side policies for role, organization, school, action, object version and workflow state. Require independent approval for sensitive publications and adjustments. Apply the same policies to exports, attachments and background processing.

Require MFA for privileged users. Use distinct revocable service credentials per installation, encrypted transport and storage, protected backups and audited access. Derive city identity from authenticated credentials rather than trusting submitted identifiers. Validate uploaded files and use private storage with retention rules.

Keep named student and parent records local by default. Any exceptional detail access needs a documented purpose, city-side authorization, limited scope, expiry and an audit trail at both ends. Suppress small reporting groups where necessary to prevent identification.

## Business workflows

Build shared assignment, approval, revision, comment, notification and audit services. Keep business rules specific to each module. Track **technical delivery**, **office acknowledgment** and **business completion** separately.

Typical lifecycle: draft → submitted → approved → published → assigned → acknowledged → in progress → submitted for review → accepted → closed. Allow returns for correction, suspension and cancellation with reasons. Calculate overdue status from the deadline without discarding the current workflow state.

### 1. Announcements and broadcasting

1. The Zone or City Office drafts a message, chooses its priority, audience, publication time, expiry, attachments and acknowledgment requirements.
2. An authorized publisher approves a fixed recipient snapshot. Support all cities, selected cities, individual schools and local recipient roles.
3. Route through the city connector. Routine notices can require city forwarding; authorized urgent notices can route automatically to named schools with city visibility.
4. Use existing in-app channels first, with optional SMS, email or push reminders. Keep sensitive material behind authenticated access.
5. Track delivered, read, officially acknowledged, responded and completed independently. Escalate overdue acknowledgments to the responsible office. Issue corrections as new versions.

City-originated local announcements must continue working when the Zone is unavailable.

### 2. Annual education plans

1. The Zone defines the academic year, objectives, indicators, units, baselines, city targets, owners, milestones, deadlines, reporting frequency, evidence and aggregation formula.
2. A separate approver publishes a locked revision. Each city acknowledges it and breaks its targets into school assignments without changing the original objectives.
3. School heads assign staff, record achieved values, attach evidence, explain challenges and submit progress for each period.
4. The city accepts or returns submissions with reasons, then submits a consolidated report. The Zone reviews, requests corrections or accepts the period.
5. Retain all revisions. A replacement submission affects approved totals only after approval. Distinguish missing reports from zero progress.

### 3. Textbook and resource distribution

1. Standardize title, ISBN or resource code, grade, subject, language, edition and unit. Verify opening balances and custodians.
2. The Zone approves a quantity for each city. Allocation reserves stock; dispatch records physical movement. Track shipment lines, delivery reference, transporter, date and sender.
3. The city independently confirms usable, damaged and missing quantities. Resolve differences through an exception record. Only confirmed usable stock becomes available for onward dispatch.
4. The city sends stock to schools. School storekeepers confirm quantities and evidence. Return custody and discrepancy reports to the Zone.
5. Lock balances during posting. Prevent negative stock, duplicate receipts and unauthorized adjustments. Correct posted movements through approved reversals, not deletion.

**Reconciliation example:** Of 5,000 dispatched books, 4,950 arrive usable and 50 are missing. After dispatching 4,700 to schools, the city has 250 usable books remaining. Keep the shortage of 50 open until resolved and the 4,700 in transit until schools confirm receipt. Do not create a purchase expense.

### 4. Zone-wide online examinations

1. **Author and approve:** The Zone prepares a common paper, rubric, eligible cohort, schedule, duration, accommodations, retake rules and incident policy. An independent reviewer approves a locked version.
2. **Map and verify:** Each city maps academic year, grade, class, section and subject. Schools verify eligibility, supervisors, clocks, hosting capacity and local recovery procedures. Report readiness by school.
3. **Stage and release:** Protect exam packages in transit and at rest. Verify integrity and require explicit release authorization. Keep answer keys separate from student delivery. Defer unready sites under the approved policy.
4. **Execute locally:** Students use their current accounts. Enforce server-side start and end times, incremental saves, resume rules, attempt uniqueness and final submission receipts. After authorized release, a Zone link outage must not interrupt local saving.
5. **Monitor:** Report eligible, started, active, submitted, absent, interrupted and pending-marking counts with timestamps. Distinguish stale telemetry from absent students.
6. **Mark and moderate:** Use authorized central marking with pseudonymous submissions or an approved common local marking policy. Reconcile every attempt, moderate subjective answers and record exceptions.
7. **Publish and appeal:** Require Zone approval before release. Return results to the correct city and school. Preserve appeal decisions and revised marks.

Run a non-graded rehearsal before any high-stakes exam. Test loss of the Zone connection separately from a local server failure. During an incident, protect active attempts and saved answers; never restore an older database over a running exam.

## Dashboard and reporting

Provide Zone → city → school drill-down with academic year, term, grade, subject, date and authorized demographic filters. Include enrollment, staffing, attendance, examinations, promotion, plan progress, resources in transit, unresolved discrepancies and pending office acknowledgments.

- Show the reporting cutoff, latest synchronization, expected versus reporting schools and missing cities on dashboards and exports.
- Compute attendance as total present divided by total recorded attendance. If the denominator is zero, show unavailable rather than 0%. Compare equivalent exam cohorts and thresholds only.
- Treat enrollment as a snapshot, not a daily amount to sum. Do not claim unique individuals across cities without an approved identity-matching process.
- Publish validated complete revisions atomically. Label partial reports explicitly and keep the last complete report available. Never replace missing data with zero.
- Generate large exports asynchronously using the same filters and access policies as the dashboard.

## Delivery phases and acceptance gates

The estimates assume a dedicated team and sequential phases. Re-estimate after the initial site assessment. A phase ends when its acceptance gate passes, not simply when its time estimate expires.

| Phase | Estimate | Lead and deliverables | Acceptance gate |
| --- | --- | --- | --- |
| 0. Baseline | 2–3 weeks | Architect, city IT and education leads: inventory seven sites, agree on identifiers, reporting definitions, privacy, exam policy, load and recovery objectives | Restore a backup in isolation; establish two anonymized city fixtures with overlapping IDs and one fresh installation |
| 1. Release isolation | 2–3 weeks | Platform and operations: separate artifacts, Zone app, disabled connector, migration tracks and CI | Existing upgrade and fresh install work without Zone settings; Zone-only release leaves cities untouched |
| 2. Integration | 4–6 weeks | API and city teams: registry, policies, workflow engine, inbox/outbox, retries and audit | Two test cities exchange an assignment and response; replay and outages cause no duplicate effects |
| 3. First usable release | 3–4 weeks | Reporting and communications: dashboard, metric reconciliation, announcements and acknowledgments | Pilot figures match agreed cutoffs; selected schools receive exactly one notice and excluded schools receive none |
| 4. Planning | 4–5 weeks | Planning officers and developers: targets, evidence, reviews and aggregation | Complete a reporting cycle including correction, resubmission and final acceptance |
| 5. Resources | 4–6 weeks | Logistics and finance: stock ledger, transfers, receipts, exceptions and returns | Reconcile partial deliveries and concurrent dispatches without double posting or financial side effects |
| 6. Common exams | 6–10 weeks | Exam board, engineering and operations: secure release, local execution, monitoring and results | Pass a full rehearsal at projected peak plus agreed headroom, including failure recovery |
| 7. Seven-city rollout | 3–5 weeks | Release manager and city leads: training, staged activation, support and sign-off | Each city passes its own data, access, performance and recovery checks |
| 8. Expansion | Ongoing | Operations and onboarding: cohorts, capacity reviews, support and maintenance | Each new city passes the onboarding checklist; existing sites remain within agreed service objectives |

**Planning range:** 11–16 weeks through the first usable release; 28–42 weeks through Phase 7. Suggested team: technical lead, two Laravel developers, frontend developer, QA automation engineer, operations support and designated education, logistics, finance and examination reviewers.

## Testing and operational readiness

Extend [CityIsolationTest](../tests/Feature/CityIsolationTest.php) with database-backed integration tests. Use disposable test databases, not production records.

- [ ] Test connector absent, installed but disabled, partially enabled, fully enabled, unreachable and one supported version behind.
- [ ] Verify existing login, school routing, admission, student editing, ID cards, staff, attendance, fees, inventory, local exams, notices, city reports, CMS and exports.
- [ ] Test identical numeric IDs in different cities, school transfers, expired grants, excluded recipients and export access restrictions.
- [ ] Simulate a crash after commit but before acknowledgment, duplicate messages, missing revisions, network loss, failed uploads and replay after restore.
- [ ] Test independent approval, conflicting submissions, missing reports, cancellation, overdue reminders and audit history.
- [ ] Test partial shipments, damaged books, stock reversals and simultaneous dispatches against the same balance.
- [ ] Rehearse exam timing, delayed release, clock drift, simultaneous starts, autosave, reconnect, final submission, marking and appeals.
- [ ] Model 7, 15, 30 and 50 cities with representative schools, student concurrency and payload sizes. Measure local request latency, queue age, database load, delivery delay and failed submissions.
- [ ] Assign alert owners, escalation contacts, recovery-time and data-loss objectives. Rehearse restoration and reconciliation before launch.

## Migration, rollout and recovery

### Onboarding checklist for each city

1. Record the city owner, current release, schema, PHP version, supported modules, time zone, cron availability, outbound HTTPS, disk space, backups and capacity.
2. For a new city, complete the normal [city installation](CITY_NEW_INSTALL.md) and [school onboarding](CITY_ONBOARDING.md) first. For a live city, take a verified backup and use the existing update path.
3. Deploy a compatible connector with integration disabled. Confirm the city application passes its normal smoke tests.
4. Register the installation at the Zone. Issue unique credentials privately, install only the approved connector schema and verify supported contract versions.
5. Map schools and academic periods. Exclude the City Office tenant. Resolve missing or duplicate mappings before accepting data.
6. Submit an initial approved reporting snapshot in comparison mode. Reconcile school and city totals for the same cutoff. Import historical data only when trustworthy source snapshots exist.
7. Send a test notice, verify the intended audience, acknowledge it and complete a round-trip assignment. Confirm duplicate replay does not duplicate business activity.
8. Train coordinators, school heads, storekeepers and proctors. Enable modules individually after their acceptance gates. Record configuration, approved scope, contacts and sign-off.

### Rollout waves

- **Pilot:** Two cities of different sizes, at least two schools each. Start with reporting and announcements. Introduce planning, resources and exam rehearsals separately.
- **Second wave:** Two more cities after reviewing pilot discrepancies, local performance, delivery delays and support workload.
- **Third wave:** Remaining three existing cities. Avoid enrollment peaks and active exam periods.
- **Expansion:** More than 30 additional cities in cohorts of three to five initially. Increase cohort size only after measuring capacity and support readiness.

### Rollback and ongoing operation

If a gate fails, stop the next wave. Pause the affected module or city without disabling unrelated school functions. Preserve pending events, checkpoints, approved revisions, physical stock records and exam submissions. Revert to a compatible application release if needed; do not wipe tables or replay every transaction indiscriminately.

After recovery, reconcile missing messages and open business items, replay only what is needed and obtain local sign-off before reactivation. Review access grants, credentials, backups, contract support, academic mappings and incident procedures regularly.

**First development milestone:** Prove that a Zone-only release cannot change a city installation, and that an existing city and a fresh installation both operate normally without any Zone configuration. Only then begin connecting production cities.
