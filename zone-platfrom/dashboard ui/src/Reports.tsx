import type { Bounds, Dashboard, Row, Filters } from "./types";
import { Badge, DataTable, Kpi, band, num, percent, button, type Tone, type Column } from "./ui";
import { printReport, workbook } from "./report-export";

const ratio = (row: Row) =>
  row.teachers && row.students !== null ? Math.round(row.students / row.teachers) : null;
const ratioLabel = (row: Row) => (ratio(row) === null ? "Not reported" : `${ratio(row)}:1`);
type Format = "xlsx" | "csv" | "pdf";
export function exportRows(
  type: "Cities" | "Schools",
  rows: Row[],
  format: Format,
  filters: Filters,
  demo: boolean,
) {
  const schools = type === "Schools";
  const records = [
    [
      schools ? "School" : "City",
      schools ? "City" : "Schools",
      "Enrollment",
      "Attendance %",
      "Pass %",
      "Teachers",
      "Vacancies",
      "Students/teacher",
    ],
    ...rows.map((r) => [
      r.name,
      schools ? r.city! : r.schools,
      r.students,
      r.attendance,
      r.pass,
      r.teachers,
      r.gap,
      ratio(r),
    ]),
  ];
  if (format === "pdf") {
    const scope = [demo ? "Sample data" : "City reports", ...Object.values(filters)]
      .filter(Boolean)
      .join(" · ");
    return printReport(`East Oromia Zone · ${type}`, scope, records);
  }
  records[0].push(
    "ID",
    "Male",
    "Female",
    "Support staff",
    "Rooms",
    "Sections",
    "Books needed",
    "Allocated",
    "Dispatched",
    "Received",
    "Distributed",
  );
  rows.forEach((r, i) =>
    records[i + 1].push(
      r.id,
      r.male,
      r.female,
      r.staff,
      r.rooms,
      r.sections,
      r.books,
      r.allocated,
      r.dispatched,
      r.received,
      r.distributed,
    ),
  );
  const file =
    format === "xlsx"
      ? workbook(records)
      : new Blob(
          [
            "\uFEFF",
            records
              .map((row) => row.map((v) => `"${String(v ?? "").replaceAll('"', '""')}"`).join(","))
              .join("\r\n"),
          ],
          { type: "text/csv;charset=utf-8;" },
        );
  const url = URL.createObjectURL(file);
  const link = document.createElement("a");
  link.download = `east-oromia-${demo ? "sample-" : ""}${type.toLowerCase()}-${filters.year.replace("/", "-")}.${format}`;
  link.href = url;
  link.click();
  setTimeout(() => URL.revokeObjectURL(url), 1000);
}

type Props = { data: Dashboard; filters: Filters; demo: boolean };
export function Exports({ data, filters, demo }: Props) {
  return (
    <div className="grid gap-5">
      {(["Cities", "Schools"] as const).map((type) => {
        const rows = type === "Cities" ? data.cities : data.schools;
        return (
          <section key={type}>
            <h3 className="mb-2 font-semibold">
              {type} · {num(rows.length)} records
            </h3>
            <div className="flex flex-wrap gap-2">
              {(["xlsx", "csv", "pdf"] as const).map((format) => (
                <button
                  key={format}
                  disabled={!rows.length}
                  className={button}
                  onClick={() => exportRows(type, rows, format, filters, demo)}
                >
                  {format === "csv" ? "CSV" : format === "xlsx" ? "Excel" : "Print / PDF"}
                </button>
              ))}
            </div>
          </section>
        );
      })}
      <p className="text-sm text-slate-600">
        Includes all pages matching the dashboard filters. Use Excel inside a table to also apply
        its search. Blank values are unreported.
      </p>
    </div>
  );
}

export function DirectoryTable({
  data,
  filters,
  demo,
  schools,
  bounds,
  onDetail,
}: Props & { schools: boolean; bounds: Bounds; onDetail: (r: Row) => void }) {
  const rows = schools ? data.schools : data.cities;
  const ranks = new Map<number, number>();
  rows
    .map((r) => r.pass)
    .filter((v): v is number => v !== null)
    .sort((a, b) => b - a)
    .forEach((v, i) => {
      if (!ranks.has(v)) ranks.set(v, i + 1);
    });
  const columns: Column<Row>[] = [
    { label: schools ? "School" : "City", value: (r) => r.name },
    { label: "Pass rank", value: (r) => (r.pass === null ? null : ranks.get(r.pass)!) },
    schools
      ? { label: "City", value: (r) => r.city! }
      : { label: "Schools", value: (r) => r.schools },
    { label: "Enrollment", value: (r) => r.students, render: (r) => num(r.students) },
    { label: "Attendance", value: (r) => r.attendance, render: (r) => percent(r.attendance) },
    { label: "Pass rate", value: (r) => r.pass, render: (r) => percent(r.pass) },
    { label: "Student : teacher", value: ratio, render: ratioLabel },
    { label: "Teacher gap", value: (r) => r.gap },
    {
      label: "Status",
      value: (r) => band(r.attendance, r.pass, bounds).label,
      render: (r) => <Badge {...band(r.attendance, r.pass, bounds)} />,
    },
  ];
  return (
    <DataTable
      title={schools ? "School comparison" : "City Performance Overview"}
      icon={schools ? "school" : "city"}
      rows={rows}
      columns={columns}
      onDetail={onDetail}
      defaultColumn={schools ? 0 : 1}
      searchText={(r) => `${r.name} ${r.id} ${r.city ?? ""}`}
      onExport={(matches) =>
        exportRows(schools ? "Schools" : "Cities", matches, "xlsx", filters, demo)
      }
    />
  );
}

export function Metrics({
  data,
  bounds,
  onOpen,
  view,
}: {
  data: Dashboard;
  bounds: Bounds;
  onOpen: (index: number) => void;
  view: string;
}) {
  const { totals: t, coverage, trend } = data;
  const entries: [string, string, string, Tone, string][] = [
    [
      "Total Cities",
      num(data.cities.length),
      "city",
      "blue",
      `Of ${num(data.options.city.length - 1)} registered`,
    ],
    ["Total Schools", num(t.schools), "school", "green", `${num(coverage.reported)} reported`],
    ["Total Students", num(t.students), "users", "blue", "Latest enrollment"],
    [
      "Total Teachers",
      num(t.teachers),
      "teacher",
      "purple",
      t.gap === null ? "Vacancies unknown" : `${num(t.gap)} vacancies`,
    ],
    ["Support Staff", num(t.staff), "staff", "cyan", "Non-teaching roles"],
    [
      "Attendance Rate",
      percent(t.attendance),
      "attendance",
      "green",
      `Target: ${bounds.attendance}%`,
    ],
    ["Exam Pass Rate", percent(t.pass), "trophy", "amber", `Target: ${bounds.pass}%`],
    ["Student–Teacher Ratio", ratioLabel(t), "ratio", "purple", "Students per teacher"],
  ];
  const indices =
    view === "Executive Dashboard"
      ? entries.map((_, i) => i)
      : view === "Teachers & Staff"
        ? [2, 3, 4, 7]
        : [2, 3, 5, 6];
  return (
    <div className="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-3.5">
      {indices.map((i) => {
        const [label, value, icon, tone, detail] = entries[i];
        return (
          <Kpi
            key={label}
            label={label}
            value={value}
            icon={icon}
            tone={tone}
            detail={detail}
            onClick={() => onOpen(i)}
            series={
              i === 2 || i === 5 ? trend.map((p) => (i === 2 ? p.students : p.attendance)) : []
            }
          />
        );
      })}
    </div>
  );
}
