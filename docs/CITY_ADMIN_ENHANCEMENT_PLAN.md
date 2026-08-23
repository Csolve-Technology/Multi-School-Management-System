# City Administration Enhancement Plan

This plan **extends what already exists**. It does not replace the current city layer, RolePermission module, MenuManage, `school_id` scopes, or `city:onboard-school`.

Implementation should proceed **one phase at a time** after review. Always inspect the current feature first, then expand it.

Related docs:

- [CITY_ONBOARDING.md](CITY_ONBOARDING.md) — CLI onboarding and local/city setup
- [CITY_CPANEL_DEPLOY.md](CITY_CPANEL_DEPLOY.md) — cPanel + subdomain deployment
- [CITY_PERFORMANCE.md](CITY_PERFORMANCE.md) — indexing, cache, scale notes

---

## Goals

For **City Administration** (City Education Officer, role 22):

1. A **metrics-driven dashboard** with comprehensive KPIs and performance insights across all schools: enrolment, attendance, fees, **exam results, averages, pass rate, promotion, city rankings, and top 5 students per class**, plus a full **school comparison table**.
2. A **configurable sidebar/menu** for City Admin users (using existing Role & Permission).
3. **Break-glass access** so a City Admin can temporarily act as that school’s administrator and monitor school details under authorized permissions.
4. **Onboard and configure new schools** from the city UI (wrapping the existing provisioner).
5. **Security, audit logging, and data isolation** remain first-class.

Default City Admin mode is the city tenant (read-only over schools). Break-glass is the only path into a school’s operational screens.

---

## What already exists (reuse this)

| Area | Current state |
|---|---|
| **Dashboard** | `/city/dashboard` with 4 totals (schools, students, staff, attendance %) and a comparison table. CSV export. |
| **Metrics store** | `school_daily_metrics` already has `fees_due` and `exams_pass_rate` columns, but the aggregator **does not fill them**. Fees collected is a lifetime sum, not daily. |
| **Scheduler** | `city:aggregate-metrics` runs daily at 01:15 (`app/Console/Kernel.php`). |
| **Break-glass** | Reason (≥10 chars), TTL, session bind, global scopes, `User.school_id` accessor, `/city/audit`, Exit. |
| **Read-only** | `CityReadOnlyMiddleware` blocks POST/PUT/DELETE unless break-glass is active. |
| **Menus** | Sidebar is permission-driven (`SidebarComponent` + `assign_permissions` + MenuManage). City Education Officer (22) has city-route assignments on the platform tenant (`city:sync-city-role-permissions`). City-mode sidebar is city items only. |
| **Onboarding** | CLI only: `city:onboard-school` + `CityTenantProvisioner` (settings, theme, permissions, metrics). **No UI.** |
| **Isolation** | `school_id` global scopes; `?school_id=` is gated; city users cannot see other schools without org membership / break-glass. |

Key files today:

- `app/Http/Controllers/Admin/City/CityDashboardController.php`
- `resources/views/backEnd/city/{dashboard,schools,audit}.blade.php`
- `app/Console/Commands/CityAggregateMetrics.php`
- `app/Console/Commands/CityOnboardSchool.php`
- `app/Services/CityTenantProvisioner.php`
- `app/Http/Middleware/CityOfficeMiddleware.php`
- `app/Http/Middleware/CityReadOnlyMiddleware.php`
- `app/Helpers/CityHelper.php`
- `routes/admin_tenant.php` (`/city/*`)
- `Modules/RolePermission` (assign permissions UI)
- `Modules/MenuManage` (menu position)

---

## Target picture

A City Admin lives in the City Education Office tenant (`CITY_PLATFORM_SCHOOL_ID`):

1. **Default:** city dashboard + city menu only (read-only over schools).
2. **Break-glass:** temporarily uses **that school’s Admin permission set**, scoped to that `school_id`, fully audited.
3. **Onboard:** a city UI that calls the same provisioner the CLI already uses.

---

## Phase 1 — Metrics-driven dashboard

**Do not create a new metrics engine.** Extend `CityAggregateMetrics` and `CityDashboardController` / `dashboard.blade.php`.

Results, ranks, and promotion **reuse InfixEdu exam tables** already used by school report cards and merit lists:

- `sm_result_stores` — per student/subject marks, GPA, grade (`total_marks`, `total_gpa_point`, `total_gpa_grade`)
- `exam_merit_positions` — class/section rank (`position`, `gpa`, `total_mark`, `class_id`, `section_id`, `exam_term_id`)
- `sm_temporary_meritlists` — merit order, average mark, GPA (fallback if merit positions are empty)
- `sm_student_promotions` — promotion / fail (`result_status`, previous/current class and session)
- `sm_marks_grades` — pass mark / GPA bands for pass-rate
- `sm_exam_types` — exam term filter (midterm, final, etc.)

City never queries another school’s live operational screens. The aggregator copies **summaries** into city tables, then the dashboard ranks those summaries.

### A. Enrolment, people, operations

| KPI | Source (existing tables) | Notes |
|---|---|---|
| Students active / total | `sm_students` | Already there |
| Students male / female | `sm_students.gender_id` | Optional breakdown |
| Parents | `sm_parents` or users `role_id = 3` | New column |
| Teachers | `sm_staffs` where `role_id = 4` | Split from other staff |
| Other staff | `sm_staffs` where `role_id` not in (1, 4) | Non-teacher employees |
| Student–teacher ratio | derived | `students_active / teachers_total` |
| Classes / sections | `sm_classes`, `sm_sections` | Classes already counted |
| Daily attendance rate | `sm_student_attendances` | Keep; also 7-day average |
| Fees collected (period) | `sm_fees_payments.payment_date` | **Change from lifetime sum to date-bounded** |
| Fees due | `sm_fees_assigns` − payments (or existing due helpers) | Column already exists, currently always 0 |

### B. Academic results (school level)

Compute for the **selected exam term** (default: latest published term in each school’s current academic year). Store on `school_daily_metrics` (or a sibling `school_exam_metrics` keyed by `school_id + academic_id + exam_type_id` if daily grain is the wrong fit — prefer sibling table so nightly attendance is not mixed with exam snapshots).

| KPI | How (existing data) | Notes |
|---|---|---|
| Average marks % | `AVG(total_marks)` vs subject full mark, or average of student totals from merit lists | School result average |
| Average GPA | `AVG(total_gpa_point)` from `sm_result_stores` or `exam_merit_positions.gpa` | |
| Pass rate / fail rate | students at or above pass grade vs sat exam (`sm_marks_grades` + `total_gpa_grade`) | Fills existing `exams_pass_rate` |
| Distinction / first-class share | count of grades in top bands | Optional |
| Students examined | distinct `student_id` in result stores for that term | Denominator for rates |
| Result completeness | examined / active students in those classes | Flags schools that have not entered marks |

### C. Promotion

| KPI | Source | Notes |
|---|---|---|
| Promoted count | `sm_student_promotions` where current class &gt; previous class (or `result_status` pass) | Confirm pass/fail codes in the existing promotion UI (`result_status` currently includes `F`) |
| Repeat / fail count | `result_status = F` or current class = previous class | |
| Promotion rate | promoted / (promoted + failed) for the academic year | City-wide and per school |
| Promotion by class | group by `previous_class_id` | Used on school drill-down |

### D. Rankings (city-wide, computed in the controller from stored KPIs)

Do **not** store city rank in each school row as a source of truth; **rank at read time** so filters (date, exam term, org) stay correct.

Leaderboards on the dashboard (each is a sortable table, top/bottom N):

| Rank schools by | Metric |
|---|---|
| Result (average GPA or average %) | `avg_gpa` / `avg_marks_percent` |
| Pass rate | `exams_pass_rate` |
| Promotion rate | `promotion_rate` |
| Attendance | `attendance_rate` / 7-day average |
| Number of students | `students_active` |
| Number of teachers / staff | `teachers_total`, `staff_total` |
| Student–teacher ratio | lower or higher as a configurable sort |
| Fees collection rate | collected / (collected + due) |

Show **city rank** (1 = best) and **delta vs previous snapshot** on the school comparison table.

### E. Top 5 students per school, per class

This is a **snapshot**, not a live student module.

- Source: `exam_merit_positions` ordered by `position` (fallback: `sm_temporary_meritlists.merit_order` / `gpa_point`).
- Grain: school + class (+ section optional) + exam term.
- Keep **top 5** (and optionally bottom 5) per class: student name, admission no, class, section, GPA, total marks, school rank-in-class.
- Store in a small table `city_exam_top_performers` filled by the same aggregator (or a `city:aggregate-exam-rankings` substep). Do not open `student-list` across tenants.
- UI: on **school drill-down**, accordion per class “Top 5”. On the city dashboard, optional “City top 5 overall” (highest GPA across all schools for that exam term) — names + school, still from the snapshot table.

### School comparison table (main dashboard grid)

One row per school. All columns sortable. Flags: attendance &lt; 80%, pass rate &lt; 50%, no exam data, promotion rate &lt; 70%.

| Column | Content |
|---|---|
| School | Name + subdomain |
| Students | Active / total |
| Teachers | Count |
| Staff | Non-teacher staff |
| Ratio | Students per teacher |
| Attendance | % + 7-day avg |
| Avg result | Average % and/or GPA |
| Pass rate | % |
| City result rank | Rank among org schools |
| Promotion rate | % |
| City promotion rank | Rank among org schools |
| Fees collected / due | Period amounts |
| Status | Colour flags |
| Break-glass | Existing Enter action |

Below the grid, compact **rank boards** (top 5 / bottom 5 schools) for: result, promotion, attendance, enrolment, teachers.

### Dashboard UI layout

Reuse `backEnd.city.dashboard` and existing `white-box` cards:

- **Filters:** date, organization, academic year, exam term (new; exam KPIs need a term).
- **Row 1 — city totals:** schools, students, teachers, staff, attendance %, avg GPA / avg %, pass rate, promotion rate, fees collected (MTD), fees due.
- **Row 2 — city ranks at a glance:** #1 school by result, by promotion, by attendance, by size (name + value).
- **Row 3 — trends:** last 7 / 30 days from `school_daily_metrics` (simple table or Chart.js if the theme already loads it). Operational trends stay daily; exam/promotion trends follow exam term / academic year.
- **School comparison table:** as specified above.
- **Rank boards:** result / promotion / attendance / students / teachers.
- **School drill-down** (`city.schools.show`): 30-day ops trend + exam snapshot + promotion by class + **top 5 per class**.
- Keep CSV export; add result, rank, promotion, and people columns.

### Data rules

- Aggregator continues to use `withoutGlobalScopes()` + `school_id` (already correct).
- Add a migration **only for new columns** on `school_daily_metrics` (`teachers_total`, `parents_total`, `attendance_7d_rate`, etc.). Do not rebuild the table.
- Prefer **`school_exam_metrics`** for exam/GPA/pass-rate (unique on `school_id, academic_id, exam_type_id`) and **`city_exam_top_performers`** for top 5. Nightly job fills ops metrics; exam metrics refresh when an exam term is selected or via the same command with `--exam=`.
- Rank is computed in the dashboard query (`ORDER BY` / window), not written as a permanent rank column (avoids stale ranks when a school is filtered out).
- Cache payload with existing `CITY_DASHBOARD_CACHE_TTL`; invalidate after aggregate (already `Cache::forget`).
- Schools with no marks yet show “—” and are excluded from result ranking (or ranked last — configurable, default exclude).

**Out of scope for v1:** live cross-school student lists, GIS maps, BI tools, editing marks from the city dashboard.

---

## Phase 2 — Configurable City Admin sidebar / permissions

**Do not invent a new menu system.** Use `Modules/RolePermission` (`assign-permission/{id}`) and MenuManage.

### City-mode menu (no break-glass)

Seed `assign_permissions` for role **City Education Officer (22)** on the **platform school** (`CITY_PLATFORM_SCHOOL_ID`), pointing at **city routes only**:

- City dashboard
- Schools list + school KPI drill-down
- Onboard / configure school
- Export
- Break-glass audit
- (optional) Role & permission for this role, if city admins should tune their own menu later

Then the existing `SidebarComponent` will render those items. Remove the hardcoded “City Education Office” link from `administrator_menu.blade.php` **or** keep it as a fallback only when permissions are empty.

Implementation approach:

1. Add Permission rows for city routes (same `permissions` table the module already uses).
2. Artisan: `city:sync-city-role-permissions` (mirrors `city:sync-permissions` but for role 22).
3. In `sidebar-component.blade.php`: if `isCityOfficer()` and **no** break-glass, hide school operational menus (students, fees, exams) even if a permission leak exists.
4. Superadmin can still open **Role & Permission → City Education Officer** to tick/untick city menu items.

### Break-glass menu (enter a school)

Already partially done: `app('permission')` switches to assignments for the target school.

Tighten this:

- Use **school Admin role (5)** permission set for that `school_id`, not Super admin (1), unless full superadmin is explicitly required. Role 5 is the school operator set (`assign_permissions` already copied by `city:sync-permissions`).
- Keep `session('isSchoolAdmin') = true` (already set).
- Banner already exists on the city dashboard; add it to `master` layout so it shows on **every** school page.
- Sidebar then naturally becomes that school’s admin menu via existing permission rendering.

City admin **cannot** configure a *different* menu per school during break-glass in v1; they inherit that school’s Admin menu. Configurable city menu applies only in city-mode.

---

## Phase 3 — Break-glass as school administrator

Keep `enterSchool` / `exitSchool` / `break_glass_logs`. Add:

| Enhancement | Why |
|---|---|
| Permission profile = target school Admin (role 5) | “Act as that school’s administrator” |
| Optional **read-only break-glass** vs **write** (checkbox + column on `break_glass_logs`) | Default read-only; write still requires reason |
| If read-only session: `CityReadOnlyMiddleware` still blocks mutations | Safer monitoring |
| If write session: allow POST/PUT/DELETE; log route + method | Real intervention |
| Persist `ended_at` on TTL expiry (already partly in `activeBreakGlass()`) | Clean audit |
| Prominent Exit + countdown in master layout | Users forget they are elevated |
| Optional `break_glass_actions` table (user_id, school_id, method, path, at) | Deeper audit; v1 can log to `laravel.log` + existing session row |

**Do not** impersonate another user account (no login-as-school-admin user). Stay as the city user with tenant + permission overlay. That preserves audit identity (`city_user_id`).

Isolation during break-glass (already there, keep and test):

- Global scopes honor `break_glass_school_id`
- `resolveTenantSchoolId()` / `User::getSchoolIdAttribute()`
- `cityCanActAsSchool()` for host binding
- Cannot enter platform tenant or a school outside the org

---

## Phase 4 — School onboarding & configuration UI

**Do not rewrite provisioning.** Add a web form that calls `CityTenantProvisioner` + the same steps as `city:onboard-school`.

### New city screens (under `/city`, `cityOffice` middleware)

1. **Schools list** (exists) — add “Add school” + “Configure”.
2. **Onboard form:** name, subdomain key, admin email/password, phone, address, academic year, organization (default City Education Office), optional template school.
3. **Configure school:** edit name/phone/address/domain/active_status; **do not** allow editing another school’s students/fees here.
4. After save: `city:sync-permissions --school=X` + `city:aggregate-metrics --school=X` (already invoked from CLI).

Reuse validation from the command (unique domain, unique email, slug domain).

Keep the Artisan command for cPanel/SSH; UI and CLI share the provisioner.

--- 

## Phase 5 — Security, audit, isolation

Already in place; make it complete:

1. **City routes** stay behind `cityOffice`.
2. **Onboard/configure** = POST allowed without break-glass (already an exception for `city/*`).
3. **Permission seed** for role 22 so city users don’t fall through to “allow all” if `app('permission')` is null.
4. **Audit**
   - Break-glass: existing `break_glass_logs` + optional action log.
   - Onboard/configure: simple `city_admin_logs` (actor, action, school_id, payload summary) **or** reuse `sm_user_logs` with a city action type — prefer a small dedicated table so city reports stay clean.
5. **Isolation tests** (repeat after each phase): `?school_id=` leak, city user cannot open `/student-list` without break-glass, school admin cannot open `/city/dashboard`.
6. **No cross-tenant writes** except onboard (creates a new `school_id`).

---

## Out of scope for this pass

- Buy/install the commercial Saas module (optional later; institution-list already exists for Saas).
- Per-school database or separate apps.
- Letting City Admin permanently be school admin without break-glass.
- Rebuilding RolePermission / MenuManage.
- Real-time dashboards (stay on nightly + on-demand `city:aggregate-metrics`).
- Opening another school’s student module without break-glass (top 5 is a cached snapshot only).

---

## Suggested build order

1. **Dashboard KPIs + aggregator columns + exam/promotion snapshots + rankings + comparison table + school drill-down (top 5 per class) + filters** (visible value, low risk).
2. **City role permission seed + sidebar filtering** (city menu becomes configurable in Role & Permission).
3. **Break-glass: school Admin permission overlay + layout banner + optional read-only vs write.**
4. **Onboard/configure UI** wrapping `CityTenantProvisioner`.
5. **Audit extras + isolation regression checks.**

After each phase: pause for review before starting the next.

---

## Decided (locked for implementation)

1. **Break-glass default:** read-only monitor; optional “allow changes” checkbox. *(Phase 3)*
2. **Break-glass permission set:** school **Admin (role 5)**. *(Phase 3)*
3. **Who may onboard schools:** only `organization_user.access_level = admin`. *(Phase 4)*
4. **Public city dashboard data:** date filter + last 30 days trend in v1; exam term + academic year filters with result/rank/promotion. *(Phase 1 A date/trend; Phase 1 B exam filters)*
5. **Schools with no exam data:** exclude from result/promotion rank; still show the row with “—”. *(Phase 1 B–D)*

### Phase 1 status

- **A.** Enrolment / people / operations KPIs on `school_daily_metrics` and `/city/dashboard`.
- **B–E.** Exam, promotion, city ranks, and top 5 snapshots implemented via `school_exam_metrics`, `school_promotion_metrics`, and `city_exam_top_performers`. Dashboard filters: date, academic year, exam term. Schools with no exam/promotion rows show “—” and are excluded from that rank. School drill-down: `/city/schools/{id}`.

### Phase 2 status

Done. City routes are `permissions` rows; `city:sync-city-role-permissions` assigns them to City Education Officer on the platform tenant and seeds that role’s sidebar (City group at the top, not under Dashboard). Role & Permission on the City Office tenant shows only the city checkbox tree for this role; school tenants cannot assign it. City-mode sidebar is city items only. Break-glass uses school Admin (role 5) and a master-layout banner. Re-login after running the sync command.

### Phase 3 status

Done. Break-glass stays as the city user with school Admin (role 5) overlay — no login-as. Default is **read-only**; “Allow changes” stores `allow_write` on `break_glass_logs` and is required together with the reason. Read-only sessions still have mutations blocked. Write sessions allow POST/PUT/DELETE and log route + method to `break_glass_actions` and `laravel.log`. TTL expiry still writes `ended_at`. Banner on every page shows read-only vs WRITE plus Exit and countdown. Platform tenant cannot be entered.

### Phase 4 status

Done. City UI wraps `CityTenantProvisioner` (same path as `city:onboard-school`): `/city/schools/onboard` and `/city/schools/{id}/configure`. Only `organization_user.access_level = admin` (or platform superadmin) may onboard or configure. After onboard the UI runs `city:sync-permissions` and `city:aggregate-metrics`. Configure edits name/phone/address/domain/active_status only. CLI command remains for cPanel/SSH.

### Phase 5 status

Done. City routes stay on `cityOffice`. Onboard/configure POSTs remain allowed on `city/*` without break-glass. Role 22 is fail-closed (`app('permission')` returns the city route list, never null). Onboard/configure write `city_admin_logs`. Isolation: `city:check-isolation` plus `tests/Feature/CityIsolationTest.php`. `?school_id=` no longer grants city-wide operational reads. Break-glass GET (and datatable/search POST) uses school Admin permissions; TTL expiry redirects to `/city/dashboard`.

---

## Implementation notes

- Prefer extending `CityDashboardController`, `CityAggregateMetrics`, `CityTenantProvisioner`, and city Blade views over new modules.
- Exam/rank/promotion KPIs read `sm_result_stores`, `exam_merit_positions`, `sm_temporary_meritlists`, and `sm_student_promotions` with `withoutGlobalScopes()` + `school_id`, same pattern as attendance.
- New permission routes should be registered in the existing `permissions` table so Role & Permission UI can assign them.
- City officers authenticate against the platform tenant; `school_id` on their user row must not change during break-glass (use session overlay / accessor as today).
- When `CITY_SUBDOMAIN_ROUTING` is later enabled, onboarded `sm_schools.domain` values remain the subdomain keys.
