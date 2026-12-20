import { useState, type ReactNode } from "react";
import {
  Panel,
  Bars,
  Badge,
  button,
  select,
  subtitle,
  num,
  percent,
  band,
  FilterField,
} from "./ui";
import { ZoneMap, Trend } from "./Charts";
import type { Dashboard, Row, Filters, Bounds } from "./types";

type Props = {
  view: string;
  data: Dashboard;
  filters: Filters;
  bounds: Bounds;
  cityTable: ReactNode;
  schoolTable: ReactNode;
  alerts: ReactNode;
  onDetail: (row: Row) => void;
  onCity: (city: string) => void;
  onBenchmarks: () => void;
  compareId: string;
};

const group = "grid gap-4 xl:grid-cols-2";
const item =
  "flex min-h-11 w-full items-center justify-between gap-3 border-b border-[#e6edf5] py-2 text-left text-sm text-[#1559a4] last:border-0 hover:underline";
const green = "#059669";
const amber = "#bd6112";

function Facts({ entries }: { entries: [string, ReactNode][] }) {
  return (
    <dl className="divide-y divide-[#e6edf5] text-sm">
      {entries.map(([label, value]) => (
        <div
          key={label}
          className="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 py-2 first:pt-0 last:pb-0"
        >
          <dt className="text-[#415870]">{label}</dt>
          <dd className="font-semibold tabular-nums">{value}</dd>
        </div>
      ))}
    </dl>
  );
}

function Coverage({ coverage }: Pick<Dashboard, "coverage">) {
  const { expected, reported, asOf } = coverage;
  const share = (100 * reported) / expected;
  return (
    <Panel
      title="Reporting Coverage"
      description="Schools with at least one report in the selected period"
      icon="clock"
      tone="green"
    >
      {expected ? (
        <>
          <Bars
            lines={[
              {
                label: "Schools reporting",
                value: share,
                display: `${num(reported)} / ${num(expected)} · ${percent(share)}`,
                color: green,
              },
            ]}
          />
          <p className={`${subtitle} mt-3`}>
            {asOf ? `Latest report: ${asOf}` : "No reports received for this selection."}
          </p>
        </>
      ) : (
        <p className={subtitle}>No registered schools match these filters.</p>
      )}
    </Panel>
  );
}

function Demographics({ data, gender }: { data: Dashboard; gender: string }) {
  const { male, female, students } = data.totals;
  const known = male !== null && female !== null ? male + female : null;
  const single = gender === "Female" || gender === "Male";
  const description = single
    ? "Enrollment for the selected gender"
    : known === null
      ? "Enrollment distribution by gender"
      : `Gender reported for ${num(known)} of ${num(students)} students`;
  const share = known && male !== null ? (100 * male) / known : 0;
  return (
    <Panel title="Student Demographics" description={description} icon="users" tone="purple">
      {single ? (
        <Facts entries={[[gender, num(students)]]} />
      ) : known === null ? (
        <p className={subtitle}>No gender breakdown reported.</p>
      ) : known === 0 ? (
        <Facts
          entries={[
            ["Male", num(male)],
            ["Female", num(female)],
          ]}
        />
      ) : (
        <div className="flex flex-wrap items-center justify-center gap-6">
          <div
            aria-hidden="true"
            className="grid size-30 shrink-0 place-items-center rounded-full"
            style={{ background: `conic-gradient(#3274e8 0 ${share}%, ${green} 0)` }}
          >
            <div className="grid size-[91px] content-center rounded-full bg-white text-center">
              <strong className="text-lg">
                {known.toLocaleString("en-US", { notation: "compact" })}
              </strong>
              <span className={subtitle}>Students</span>
            </div>
          </div>
          <div className="min-w-40 flex-1">
            <Bars
              lines={[
                { label: "Male", value: share, display: `${num(male)} · ${percent(share)}` },
                {
                  label: "Female",
                  value: 100 - share,
                  display: `${num(female)} · ${percent(100 - share)}`,
                  color: green,
                },
              ]}
            />
          </div>
        </div>
      )}
    </Panel>
  );
}

function EnrollmentByLevel({ schools, totals }: Pick<Dashboard, "schools" | "totals">) {
  const levels = new Map<string, number>();
  for (const school of schools) {
    if (school.students === null || !school.level) continue;
    levels.set(school.level, (levels.get(school.level) ?? 0) + school.students);
  }
  return (
    <Panel
      title="Enrollment by School Level"
      description="Share of reported enrollment"
      icon="school"
    >
      {!levels.size ? (
        <p className={subtitle}>No enrollment reported.</p>
      ) : !totals.students ? (
        <Facts entries={Array.from(levels, ([level, count]) => [level, num(count)])} />
      ) : (
        <Bars
          lines={Array.from(levels, ([label, count]) => ({
            label,
            value: (100 * count) / totals.students!,
            display: num(count),
          }))}
        />
      )}
    </Panel>
  );
}

function CityRates({
  data,
  metric,
  onCity,
}: Pick<Props, "data" | "onCity"> & { metric: "attendance" | "pass" }) {
  const exams = metric === "pass";
  const rows = data.cities
    .filter((row) => row[metric] !== null)
    .sort((a, b) => (exams ? b.pass! - a.pass! : a.attendance! - b.attendance!));
  return (
    <Panel
      title={exams ? "Academic Performance by City" : "Attendance by City"}
      icon={exams ? "chart" : "attendance"}
      tone={exams ? "blue" : "green"}
      description={`${exams ? "Highest pass rates" : "Lowest attendance rates"} · Select a city to filter`}
    >
      {rows.length ? (
        <div className="[overflow-wrap:anywhere]">
          <Bars
            lines={rows.slice(0, 5).map((row) => ({
              label: row.name,
              value: row[metric]!,
              display: percent(row[metric]),
              color: exams ? undefined : green,
              onClick: () => onCity(row.name),
            }))}
          />
        </div>
      ) : (
        <p className={subtitle}>
          No {exams ? "examination results" : "attendance rates"} reported.
        </p>
      )}
    </Panel>
  );
}

function Performance({
  rows,
  onDetail,
  schools = false,
}: {
  rows: Row[];
  onDetail: Props["onDetail"];
  schools?: boolean;
}) {
  const ranked = rows.filter((row) => row.pass !== null).sort((a, b) => b.pass! - a.pass!);
  const limit = schools ? 2 : 3;
  const render = (row: Row) => (
    <button type="button" key={row.id} className={item} onClick={() => onDetail(row)}>
      <span className="[overflow-wrap:anywhere]">
        {row.name}
        {row.city && <span className={subtitle}> · {row.city}</span>}
      </span>
      <strong className="text-[#13283f]">{percent(row.pass)}</strong>
    </button>
  );
  return (
    <Panel
      title={schools ? "School Performance" : "City Performance"}
      description="Ranked by reported examination pass rate"
      icon={schools ? "school" : "trophy"}
      tone={schools ? "green" : "amber"}
    >
      {!ranked.length ? (
        <p className={subtitle}>No examination results reported.</p>
      ) : ranked.length <= limit * 2 ? (
        ranked.map(render)
      ) : (
        <div className="grid gap-4 sm:grid-cols-2">
          <div>
            <h3 className="text-sm font-bold">Highest rates</h3>
            {ranked.slice(0, limit).map(render)}
          </div>
          <div>
            <h3 className="text-sm font-bold">Lowest rates</h3>
            {ranked.slice(-limit).reverse().map(render)}
          </div>
        </div>
      )}
    </Panel>
  );
}

function Results({
  data,
  bounds,
  metric,
}: Pick<Props, "data" | "bounds"> & { metric: "attendance" | "pass" }) {
  const target = bounds[metric];
  const reported = data.schools.filter((row) => row[metric] !== null);
  const met = reported.filter((row) => row[metric]! >= target).length;
  const exams = metric === "pass";
  return (
    <Panel
      title={exams ? "Results & Achievement Gaps" : "Attendance Benchmarks"}
      icon={exams ? "trophy" : "attendance"}
      tone={exams ? "amber" : "green"}
      description={`${exams ? "Pass rate" : "Attendance"} target: ${target}% · ${num(reported.length)} of ${num(data.schools.length)} schools with rates`}
    >
      {reported.length ? (
        <Facts
          entries={[
            [exams ? "Overall pass rate" : "Overall attendance", percent(data.totals[metric])],
            ["Schools meeting target", num(met)],
            ["Schools below target", num(reported.length - met)],
          ]}
        />
      ) : (
        <p className={subtitle}>No rates available for this selection.</p>
      )}
    </Panel>
  );
}

function Comparison({
  data,
  bounds,
  compareId,
  onBenchmarks,
}: Pick<Props, "data" | "bounds" | "compareId" | "onBenchmarks">) {
  const [type, setType] = useState(
    data.schools.some((row) => row.id === compareId) ? "Schools" : "Cities",
  );
  const [ids, setIds] = useState([compareId, ""]);
  const options = type === "Cities" ? data.cities : data.schools;
  const first = options.find((row) => row.id === ids[0]) ?? options[0];
  const second =
    options.find((row) => row.id === ids[1] && row !== first) ??
    options.find((row) => row !== first);
  return (
    <Panel
      title="Side-by-Side Comparison"
      description="Compare cities or schools within the current filters"
      icon="ratio"
      tone="purple"
    >
      <div className="mb-4 flex flex-wrap items-end gap-2">
        <div className="min-w-36">
          <FilterField
            label="Compare by"
            options={["Cities", "Schools"]}
            value={type}
            onChange={(value) => {
              setType(value);
              setIds(["", ""]);
            }}
          />
        </div>
        <button type="button" className={button} onClick={onBenchmarks}>
          Benchmarks
        </button>
      </div>
      <div className="grid gap-3 sm:grid-cols-2">
        {[first, second].map(
          (row, i) =>
            row && (
              <div className="min-w-0 rounded-lg border border-[#e1e9f2] bg-[#f7f9fc] p-3" key={i}>
                <label className="block text-sm font-semibold text-[#425a73]">
                  Selection {i + 1}
                  <select
                    className={`${select} mt-1.5 mb-3`}
                    value={row.id}
                    onChange={(e) => {
                      const id = e.target.value;
                      setIds(
                        i
                          ? [first.id, id]
                          : [id, id === second?.id ? first.id : (second?.id ?? "")],
                      );
                    }}
                  >
                    {options.map((option) => (
                      <option
                        key={option.id}
                        value={option.id}
                        disabled={i === 1 && option === first}
                      >
                        {option.city
                          ? `${option.name} · ${option.city} (${option.id})`
                          : option.name}
                      </option>
                    ))}
                  </select>
                </label>
                <Facts
                  entries={[
                    ["Enrollment", num(row.students)],
                    ["Attendance", percent(row.attendance)],
                    ["Pass rate", percent(row.pass)],
                    ["Teacher vacancies", num(row.gap)],
                    ["Status", <Badge {...band(row.attendance, row.pass, bounds)} />],
                  ]}
                />
              </div>
            ),
        )}
      </div>
      <p className={`${subtitle} mt-3`}>
        {second
          ? `Targets: ${bounds.attendance}% attendance and ${bounds.pass}% pass rate. Watch tolerance: ${bounds.amber} percentage points.`
          : `Select at least two ${type.toLowerCase()} using the dashboard filters to compare.`}
      </p>
    </Panel>
  );
}

// Calculate deficits before summing so surpluses cannot cover another school's shortage.
function bookGap(row: Row) {
  return row.books === null || row.distributed === null
    ? null
    : Math.max(0, row.books - row.distributed);
}

function sumKnown(rows: Row[], read: (row: Row) => number | null) {
  let count = 0,
    total = 0;
  for (const row of rows) {
    const value = read(row);
    if (value === null) continue;
    count++;
    total += value;
  }
  return count ? `${num(total)} · ${num(count)}/${num(rows.length)} schools` : "Not reported";
}

function Shortages({ schools }: Pick<Dashboard, "schools">) {
  return (
    <Panel
      title="Resource Shortages"
      description="School deficits · Schools with data / in scope"
      icon="layers"
      tone="amber"
    >
      <Facts
        entries={[
          ["Teacher vacancies", sumKnown(schools, (row) => row.gap)],
          ["Textbook shortfall", sumKnown(schools, bookGap)],
        ]}
      />
    </Panel>
  );
}

function Books({ schools }: Pick<Dashboard, "schools">) {
  return (
    <Panel
      title="Distribution Pipeline"
      description="Reported textbook counts · Schools with data / in scope"
      icon="book"
      tone="green"
    >
      <Facts
        entries={[
          ["Required", sumKnown(schools, (row) => row.books)],
          ["Allocated", sumKnown(schools, (row) => row.allocated)],
          ["Dispatched", sumKnown(schools, (row) => row.dispatched)],
          ["Received", sumKnown(schools, (row) => row.received)],
          ["Distributed", sumKnown(schools, (row) => row.distributed)],
          ["Unmet requirement", sumKnown(schools, bookGap)],
        ]}
      />
    </Panel>
  );
}

function Facilities({ schools }: Pick<Dashboard, "schools">) {
  return (
    <Panel
      title="Infrastructure & Facilities"
      description="Reported counts · Schools with data / in scope"
      icon="layers"
      tone="cyan"
    >
      <Facts
        entries={[
          ["Usable classrooms", sumKnown(schools, (row) => row.rooms)],
          ["Active sections", sumKnown(schools, (row) => row.sections)],
        ]}
      />
    </Panel>
  );
}

function Infrastructure({
  data: { schools },
  filters,
  onDetail,
}: Pick<Props, "data" | "filters" | "onDetail">) {
  const [classSize, setClassSize] = useState("45");
  const [shifts, setShifts] = useState(2);
  const size = Number(classSize);
  const valid = Number.isInteger(size) && size >= 10 && size <= 100;
  const allGenders = filters.gender === "All genders";
  const required = (row: Row) =>
    !valid || !allGenders || row.students === null
      ? null
      : Math.ceil(row.students / (size * shifts));
  const deficit = (row: Row) => {
    const need = required(row);
    return need === null || row.rooms === null ? null : Math.max(0, need - row.rooms);
  };
  const gaps = schools
    .map((row) => ({ row, rooms: deficit(row), books: bookGap(row), teachers: row.gap }))
    .filter(
      ({ rooms, books, teachers }) => (rooms ?? 0) > 0 || (books ?? 0) > 0 || (teachers ?? 0) > 0,
    )
    .sort(
      (a, b) =>
        (b.rooms ?? 0) - (a.rooms ?? 0) ||
        (b.teachers ?? 0) - (a.teachers ?? 0) ||
        (b.books ?? 0) - (a.books ?? 0),
    );
  return (
    <div className={group}>
      <Panel
        title="Classroom Capacity Calculator"
        description="Planning assumptions applied separately to each school"
        icon="school"
      >
        <div className="mb-4 grid gap-3 sm:grid-cols-2">
          <label className="text-sm font-semibold">
            Class-size standard
            <input
              className={`${select} mt-2`}
              type="number"
              min={10}
              max={100}
              required
              value={classSize}
              aria-invalid={!valid}
              onChange={(e) => setClassSize(e.target.value)}
            />
          </label>
          <label className="text-sm font-semibold">
            Daily shifts
            <select
              className={`${select} mt-2`}
              value={shifts}
              onChange={(e) => setShifts(Number(e.target.value))}
            >
              {[1, 2, 3].map((value) => (
                <option key={value}>{value}</option>
              ))}
            </select>
          </label>
        </div>
        <div aria-live="polite">
          {!valid ? (
            <p className="text-sm text-red-800">Enter a whole class size from 10 to 100.</p>
          ) : !allGenders ? (
            <p className={subtitle}>Select All genders to calculate school-wide capacity.</p>
          ) : (
            <>
              <Facts
                entries={[
                  ["Required classrooms", sumKnown(schools, required)],
                  ["Classroom deficit", sumKnown(schools, deficit)],
                ]}
              />
              <p className={`${subtitle} mt-3`}>
                Counts show schools with data / in scope. Deficits require both enrollment and
                usable rooms.
              </p>
            </>
          )}
        </div>
      </Panel>
      <Facilities schools={schools} />
      <Shortages schools={schools} />
      <Panel
        title="Priority Resource Gaps"
        description="Schools with shortages, ordered by classroom deficit then vacancies"
        icon="alert"
        tone="amber"
      >
        {gaps.length ? (
          <div className="max-h-72 overflow-y-auto">
            {gaps.map(({ row, rooms, books, teachers }) => (
              <button type="button" key={row.id} className={item} onClick={() => onDetail(row)}>
                <span className="min-w-0 [overflow-wrap:anywhere]">
                  {row.name}
                  <span className={`block ${subtitle}`}>
                    {row.city} · {row.id}
                  </span>
                </span>
                <span className="text-right font-semibold text-amber-900">
                  {rooms !== null && rooms > 0 && (
                    <span className="block">{num(rooms)} classrooms</span>
                  )}
                  {teachers !== null && teachers > 0 && (
                    <span className="block">{num(teachers)} vacancies</span>
                  )}
                  {books !== null && books > 0 && (
                    <span className="block">{num(books)} textbooks</span>
                  )}
                </span>
              </button>
            ))}
          </div>
        ) : (
          <p className={subtitle}>No shortages identified from the available data.</p>
        )}
      </Panel>
    </div>
  );
}

export default function Analytics(props: Props) {
  const {
    view,
    data,
    filters,
    bounds,
    cityTable,
    schoolTable,
    alerts,
    onDetail,
    onCity,
    compareId,
    onBenchmarks,
  } = props;
  const { cities, schools } = data;
  const filterCity = (name: string) => onCity(name === filters.city ? "All cities" : name);
  const trend = <Trend points={data.trend} />;
  const distribution = <Demographics data={data} gender={filters.gender} />;
  const academics = <CityRates data={data} metric="pass" onCity={filterCity} />;
  const performance = <Results data={data} bounds={bounds} metric="pass" />;
  const comparison = <Performance rows={cities} onDetail={onDetail} />;
  const schoolPerformance = <Performance rows={schools} schools onDetail={onDetail} />;
  const coverage = <Coverage coverage={data.coverage} />;
  const shortages = <Shortages schools={schools} />;
  const alertPanel = (
    <Panel
      title="Critical Alerts & Interventions"
      description="Alerts for the current selection"
      icon="alert"
      tone="amber"
    >
      {alerts}
    </Panel>
  );

  switch (view) {
    case "Executive Dashboard":
      return (
        <>
          <div className="grid gap-4 xl:grid-cols-[0.97fr_1.03fr]">
            <ZoneMap cities={cities} selected={filters.city} onCity={filterCity} />
            {trend}
          </div>
          <div className={group}>
            {distribution}
            {academics}
            {comparison}
            {shortages}
            {performance}
            {alertPanel}
          </div>
          {cityTable}
          <div className={group}>
            {coverage}
            {schoolPerformance}
          </div>
        </>
      );
    case "City Education Offices":
      return cityTable;
    case "School Directory":
      return schoolTable;
    case "City profile":
    case "School profile":
      return (
        <>
          <div className={group}>
            {trend}
            {distribution}
            {performance}
            <Facilities schools={schools} />
            {shortages}
            {alertPanel}
          </div>
          <Books schools={schools} />
          {view === "City profile" && schoolTable}
        </>
      );
    case "Student Analytics":
    case "Attendance Monitoring":
      return (
        <>
          <div className={group}>
            {trend}
            {view === "Student Analytics" ? (
              distribution
            ) : (
              <Results data={data} bounds={bounds} metric="attendance" />
            )}
            <CityRates data={data} metric="attendance" onCity={filterCity} />
            {view === "Student Analytics" ? (
              <EnrollmentByLevel schools={schools} totals={data.totals} />
            ) : (
              coverage
            )}
          </div>
          {schoolTable}
        </>
      );
    case "Teachers & Staff":
      return (
        <>
          <div className={group}>
            <Panel
              title="Teacher Availability"
              description="Reported counts · Schools with data / in scope"
              icon="teacher"
              tone="purple"
            >
              <Facts
                entries={[
                  ["Teachers", sumKnown(schools, (row) => row.teachers)],
                  ["Vacant posts", sumKnown(schools, (row) => row.gap)],
                  ["Support staff", sumKnown(schools, (row) => row.staff)],
                ]}
              />
            </Panel>
            <Panel
              title="Teacher Vacancies by City"
              description="Largest reported vacancy counts · Select a city to filter"
              icon="teacher"
              tone="amber"
            >
              {data.totals.gap === null ? (
                <p className={subtitle}>No vacancy counts reported.</p>
              ) : data.totals.gap === 0 ? (
                <p className={subtitle}>Reported vacancies: 0</p>
              ) : (
                <Bars
                  lines={cities
                    .filter((row) => row.gap !== null && row.gap > 0)
                    .sort((a, b) => b.gap! - a.gap!)
                    .slice(0, 5)
                    .map((row) => ({
                      label: row.name,
                      value: (100 * row.gap!) / data.totals.gap!,
                      display: num(row.gap),
                      color: amber,
                      onClick: () => filterCity(row.name),
                    }))}
                />
              )}
            </Panel>
          </div>
          {cityTable}
        </>
      );
    case "Academic Performance":
      return (
        <>
          <div className={group}>
            {academics}
            {performance}
            {comparison}
            {schoolPerformance}
          </div>
          {cityTable}
        </>
      );
    case "Rankings & Comparisons":
      return (
        <>
          <div className={group}>
            <Comparison
              key={compareId}
              data={data}
              bounds={bounds}
              compareId={compareId}
              onBenchmarks={onBenchmarks}
            />
            {comparison}
          </div>
          {cityTable}
          {schoolTable}
        </>
      );
    case "Infrastructure & Resources":
      return <Infrastructure data={data} filters={filters} onDetail={onDetail} />;
    case "Reports & Exports":
    case "Annual Education Plans":
      return coverage;
    case "Textbook Distribution":
      return <Books schools={schools} />;
    case "Alerts & Interventions":
      return (
        <div className={group}>
          {alertPanel}
          {shortages}
        </div>
      );
    default:
      return null;
  }
}
