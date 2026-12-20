import { useEffect, useRef, useState } from "react";
import type { ReactNode } from "react";
import type { Bounds } from "./types";
const glyphs: Record<string, string> = {
  logo: "M3 6.5C6 5 9 5 12 7v13c-3-2-6-2-9-1z M21 6.5c-3-1.5-6-1.5-9 .5v13c3-2 6-2 9-1z M12 2v2M6 2l1 2m11-2-1 2",
  grid: "M3 3h7v7H3zm11 0h7v7h-7zM3 14h7v7H3zm11 0h7v7h-7z",
  city: "M3 21h18M5 21V8h6v13m0-17h8v17M7.5 11v1m0 3v1m7-8h1m-1 4h1m-1 4h1",
  school: "m3 10 9-7 9 7M5 9v12h14V9m-9 12v-5h4v5m-2-12v2",
  users:
    "M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-4m-3-12a4 4 0 0 1 0 8M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0z",
  teacher:
    "M9 13h12V4H7v3m-1 6a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5zm-4 8v-3c0-2 2-3 4-3s4 1 4 3v3m5-12 2-2",
  staff: "M3 7h18v13H3zM8 7V4h8v3M3 12c5 3 13 3 18 0m-9 0v4",
  attendance: "M5 4h14v17H5zM9 2v4m6-4v4M5 9h14m-10 6 2 2 4-4",
  chart: "M3 3v18h18M7 15l4-4 4 2 5-6",
  file: "M5 3h9l5 5v13H5zM14 3v6h5M8 13h8m-8 4h8",
  book: "M4 19V5c0-1 1-2 2-2h14v17H6c-3 0-3-4 0-4h14M8 7h8m-8 4h5",
  target: "M22 12a10 10 0 1 1-10-10m7 10a7 7 0 1 1-7-7m3 7a3 3 0 1 1-3-3m0 3 8-8m-4 0h4v4",
  trophy: "M7 3h10v7a5 5 0 0 1-10 0zm0 2H3v3a4 4 0 0 0 4 4m10-7h4v3a4 4 0 0 1-4 4m-5 3v5m-5 1h10",
  alert: "m12 3 10 17H2zm0 6v4m0 3h.01",
  megaphone: "M3 9h5l12-5v16L8 15H3zm5 6 2 6h3l-2-5",
  settings: "M4 6h16M4 12h16M4 18h16M9 3v6m6 0v6m-6 0v6",
  collapse: "M4 4h16v16H4zm6 0v16m6-11-2 3 2 3",
  search: "M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zm5-2 5 5",
  bell: "M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0",
  globe: "M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0zM2 12h20M12 2c5 5 5 15 0 20-5-5-5-15 0-20z",
  down: "m6 9 6 6 6-6",
  right: "m9 6 6 6-6 6",
  export: "M12 3v12m-4-4 4 4 4-4M4 16v4h16v-4",
  filter: "M3 5h18l-7 8v5l-4 2v-7z",
  clock: "M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0zM12 6v6l4 2",
  map: "m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3zm6-3v15m6-12v15",
  pin: "M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0zm-7 2a2 2 0 1 0 0-4 2 2 0 0 0 0 4z",
  ratio: "M4 19V5m16 14V5M8 8h8m-8 8h8m-2-10 2 2-2 2m-4 4-2 2 2 2",
  up: "m3 17 6-6 4 4 7-8m-5 0h5v5",
  decline: "m3 7 6 6 4-4 7 8m-5 0h5v-5",
  plus: "M12 5v14M5 12h14",
  minus: "M5 12h14",
  close: "m6 6 12 12M6 18 18 6",
  layers: "m12 3 9 5-9 5-9-5zm-9 9 9 5 9-5m-18 4 9 5 9-5",
  check: "m5 12 4 4L19 6",
  arrow: "M4 12h15m-6-6 6 6-6 6",
};
function Icon({
  name,
  size = 18,
  className = "",
}: {
  name: string;
  size?: number;
  className?: string;
}) {
  return (
    <svg
      className={`shrink-0 ${className}`}
      width={size}
      height={size}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.65"
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
    >
      <path d={glyphs[name] || glyphs.file} />
    </svg>
  );
}
const num = (n: number | null) =>
  n === null ? "Not reported" : Math.round(n).toLocaleString("en-US");
const card = "rounded-xl border border-[#dce5ef] bg-white shadow-[0_1px_2px_#102a4307]";
const button =
  "inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-[#dce5ef] bg-white px-3.5 text-sm font-semibold text-[#30475f] hover:bg-slate-50";
const select =
  "min-h-11 w-full rounded-lg border border-[#dce5ef] bg-white px-3 text-sm font-medium text-[#30475f]";
const iconButton =
  "relative inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-[#53687e] hover:bg-slate-100";
const subtitle = "text-sm text-[#52677d]";
const themes = {
  blue: ["#2563eb", "#edf4ff"],
  green: ["#047857", "#e6f7ef"],
  purple: ["#6944ce", "#f2edff"],
  amber: ["#a75508", "#fff4df"],
  cyan: ["#087a9c", "#e6f7fb"],
  pink: ["#a83d78", "#fcecf5"],
};
type Tone = keyof typeof themes;
function Kpi({
  label,
  value,
  icon,
  tone,
  detail,
  series,
  onClick,
}: {
  label: string;
  value: string;
  icon: string;
  tone: Tone;
  detail: string;
  series: (number | null)[];
  onClick: () => void;
}) {
  const [color, bg] = themes[tone];
  return (
    <article className={`${card} relative min-w-0 px-4 pt-3.5 pb-3`}>
      <button
        aria-label={`${label}: ${value}. View metric details`}
        onClick={onClick}
        className="group absolute inset-0 z-10 rounded-xl hover:ring-1 hover:ring-[#79a99d] focus-visible:ring-2 focus-visible:ring-[#047653]"
      >
        <Icon
          name="right"
          size={14}
          className="absolute top-2 right-2 text-[#52677d] opacity-0 group-hover:opacity-100 group-focus-visible:opacity-100"
        />
      </button>
      <div className="flex items-center gap-2.5">
        <span
          className="grid size-8 shrink-0 place-items-center rounded-lg"
          style={{ color, background: bg }}
        >
          <Icon name={icon} size={17} />
        </span>
        <h2 className="text-sm font-semibold text-[#415870]">{label}</h2>
      </div>
      <div className="mt-1.5 flex min-w-0 items-end justify-between gap-2">
        <strong className="text-[27px] leading-tight font-bold tracking-[-.045em] text-[#142b43]">
          {value}
        </strong>
        <span className="hidden min-[520px]:block max-[1200px]:max-w-[49px] overflow-hidden">
          <Spark color={color} series={series} />
        </span>
      </div>
      <p className={`mt-2 ${subtitle}`}>{detail}</p>
    </article>
  );
}
function Head({
  icon,
  title,
  description,
  children,
  tone = "blue",
}: {
  icon: string;
  title: string;
  description: string;
  children?: ReactNode;
  tone?: Tone;
}) {
  return (
    <div className="flex flex-wrap items-start justify-between gap-2 px-4 pt-4 sm:px-5">
      <div className="flex items-start gap-3">
        <span
          className="grid size-9 shrink-0 place-items-center rounded-lg"
          style={{ color: themes[tone][0], background: themes[tone][1] }}
        >
          <Icon name={icon} />
        </span>
        <div>
          <h2 className="text-base leading-5 font-bold tracking-[-.018em]">{title}</h2>
          <p className={`mt-1 ${subtitle}`}>{description}</p>
        </div>
      </div>
      {children}
    </div>
  );
}
function Panel({
  title,
  description,
  icon,
  children,
  tone,
}: {
  title: string;
  description: string;
  icon: string;
  children: ReactNode;
  tone?: Tone;
}) {
  return (
    <section className={`${card} min-w-0`}>
      <Head title={title} description={description} icon={icon} tone={tone} />
      <div className="p-4 sm:p-5">{children}</div>
    </section>
  );
}
type Line = {
  label: string;
  value: number;
  display?: string;
  color?: string;
  onClick?: () => void;
};
function Bars({ lines }: { lines: Line[] }) {
  return (
    <div className="space-y-3.5">
      {lines.map(({ label, value, display, color, onClick }) => {
        const summary = display ?? `${value.toFixed(1)}%`;
        const inner = (
          <>
            <span className="mb-1.5 flex items-center justify-between gap-2 text-sm">
              <span className="font-medium text-[#415870]">{label}</span>
              <strong>{summary}</strong>
            </span>
            <span className="block h-2 overflow-hidden rounded-full bg-[#eaf0f6]">
              <span
                className="block h-full rounded-full"
                style={{
                  width: `${Math.min(100, Math.max(0, value))}%`,
                  background: color ?? "#3274e8",
                }}
              />
            </span>
          </>
        );
        return onClick ? (
          <button
            key={label}
            title={`${label}: ${summary}. Filter dashboard.`}
            className="block min-h-11 w-full rounded-md text-left hover:bg-slate-50"
            onClick={onClick}
          >
            {inner}
          </button>
        ) : (
          <div key={label} title={`${label}: ${summary}`}>
            {inner}
          </div>
        );
      })}
    </div>
  );
}
const percent = (n: number | null) => (n === null ? "Not reported" : `${n.toFixed(1)}%`);
function Badge({
  label,
  tone = "neutral",
}: {
  label: string;
  tone?: "green" | "amber" | "red" | "neutral";
}) {
  return (
    <span
      className={`inline-flex w-fit whitespace-nowrap rounded-full px-2 py-1 text-xs font-semibold ${
        {
          green: "bg-emerald-100 text-emerald-900",
          amber: "bg-amber-100 text-amber-900",
          red: "bg-red-100 text-red-900",
          neutral: "bg-slate-100 text-slate-700",
        }[tone]
      }`}
    >
      {label}
    </span>
  );
}
function band(attendance: number | null, pass: number | null, bounds: Bounds) {
  if (attendance === null || pass === null)
    return { label: "Not reported", tone: "neutral" } as const;
  const delta = Math.min(attendance - bounds.attendance, pass - bounds.pass);
  if (delta >= 0) return { label: "On target", tone: "green" } as const;
  if (delta >= -bounds.amber) return { label: "Watch", tone: "amber" } as const;
  return { label: "Priority", tone: "red" } as const;
}
type Column<T> = {
  label: string;
  value: (row: T) => string | number | null;
  render?: (row: T) => ReactNode;
};
function DataTable<T extends { name: string; id?: string }>({
  title,
  icon,
  rows,
  columns,
  onDetail,
  pageSize = 10,
  defaultColumn = 0,
  searchText,
  onExport,
  children,
}: {
  title: string;
  icon: string;
  rows: T[];
  columns: Column<T>[];
  onDetail: (r: T) => void;
  pageSize?: number;
  defaultColumn?: number;
  searchText?: (r: T) => string;
  onExport?: (rows: T[]) => void;
  children?: ReactNode;
}) {
  const [query, setQuery] = useState("");
  const [sort, setSort] = useState({ column: defaultColumn, ascending: true });
  const [page, setPage] = useState(0);
  const [hidden, setHidden] = useState<string[]>([]);
  const [choosing, setChoosing] = useState(false);
  const visible = columns.filter((c) => !hidden.includes(c.label));
  const filtered = rows
    .filter((r) => (searchText?.(r) ?? r.name).toLowerCase().includes(query.trim().toLowerCase()))
    .sort((a, b) => {
      const value = columns[sort.column].value,
        va = value(a),
        vb = value(b);
      if (va === null || vb === null) return va === vb ? 0 : va === null ? 1 : -1;
      return (
        (typeof va === "number" && typeof vb === "number"
          ? va - vb
          : String(va).localeCompare(String(vb))) * (sort.ascending ? 1 : -1)
      );
    });
  const count = Math.max(1, Math.ceil(filtered.length / pageSize)),
    active = Math.min(page, count - 1);
  return (
    <section className={`${card} min-w-0`}>
      <Head
        title={title}
        description={`${num(filtered.length)} matching records · Select a row name for details`}
        icon={icon}
      >
        <div className="flex max-w-full flex-wrap gap-2">
          <input
            type="search"
            className={`${select} w-40! max-w-full`}
            value={query}
            aria-label={`Search ${title.toLowerCase()}`}
            placeholder="Search records…"
            onChange={(e) => {
              setQuery(e.target.value);
              setPage(0);
            }}
          />
          <button
            className={button}
            aria-expanded={choosing}
            onClick={() => setChoosing(!choosing)}
          >
            <Icon name="settings" size={16} />
            Columns
          </button>
          {onExport && (
            <button
              className={button}
              disabled={!filtered.length}
              onClick={() => onExport(filtered)}
            >
              <Icon name="export" size={16} />
              Excel
            </button>
          )}
          {children}
        </div>
      </Head>
      {choosing && (
        <div className="mx-4 mt-3 flex flex-wrap gap-x-4 rounded-lg bg-[#f4f7fb] px-3">
          {columns.slice(1).map((c) => (
            <label key={c.label} className="flex min-h-11 items-center gap-2 text-sm">
              <input
                type="checkbox"
                checked={!hidden.includes(c.label)}
                onChange={() =>
                  setHidden((v) =>
                    v.includes(c.label) ? v.filter((l) => l !== c.label) : [...v, c.label],
                  )
                }
              />
              {c.label}
            </label>
          ))}
        </div>
      )}
      <div
        className="mt-4 max-h-[460px] overflow-auto"
        tabIndex={0}
        role="region"
        aria-label={`${title} scrollable table`}
      >
        <table className="w-full min-w-max text-left text-sm">
          <thead className="sticky top-0 z-10 border-y border-[#e6edf5] bg-[#f7f9fc] text-[#496077]">
            <tr>
              {visible.map((c) => {
                const i = columns.indexOf(c);
                return (
                  <th
                    key={c.label}
                    scope="col"
                    aria-sort={
                      sort.column === i ? (sort.ascending ? "ascending" : "descending") : undefined
                    }
                  >
                    <button
                      onClick={() => {
                        setSort({
                          column: i,
                          ascending: sort.column === i ? !sort.ascending : true,
                        });
                        setPage(0);
                      }}
                      className="flex min-h-11 items-center gap-1.5 px-4 text-left font-semibold hover:text-blue-800"
                    >
                      {c.label}
                      <span aria-hidden="true">
                        {sort.column === i ? (sort.ascending ? "↑" : "↓") : "↕"}
                      </span>
                    </button>
                  </th>
                );
              })}
            </tr>
          </thead>
          <tbody>
            {filtered.slice(active * pageSize, (active + 1) * pageSize).map((r) => (
              <tr key={r.id ?? r.name} className="border-t border-[#e6edf5] hover:bg-[#f8fbfd]">
                <th scope="row" className="px-4">
                  <button
                    className="min-h-11 max-w-[245px] text-left font-semibold text-[#1559a4] hover:underline"
                    onClick={() => onDetail(r)}
                  >
                    {r.name}
                  </button>
                </th>
                {visible.slice(1).map((c) => (
                  <td key={c.label} className="px-4 py-2">
                    {c.render?.(r) ?? c.value(r) ?? (
                      <span className="text-[#52677d]">Not reported</span>
                    )}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
        {!filtered.length && (
          <p className="p-4 text-sm text-[#52677d]">No records match this search.</p>
        )}
      </div>
      {count > 1 && (
        <div className="flex flex-wrap items-center justify-between gap-2 border-t border-[#e6edf5] px-4 py-3 text-sm">
          <span>
            Page {active + 1} of {count}
          </span>
          <div className="flex gap-2">
            <button
              className={`${button} disabled:opacity-60`}
              disabled={!active}
              onClick={() => setPage(active - 1)}
            >
              Previous
            </button>
            <button
              className={`${button} disabled:opacity-60`}
              disabled={active === count - 1}
              onClick={() => setPage(active + 1)}
            >
              Next
            </button>
          </div>
        </div>
      )}
    </section>
  );
}

function Modal({
  title,
  children,
  onClose,
  drawer = false,
}: {
  title: string;
  children: ReactNode;
  onClose: () => void;
  drawer?: boolean;
}) {
  const ref = useRef<HTMLDialogElement>(null);
  useEffect(() => {
    ref.current?.showModal();
  }, []);
  return (
    <dialog
      ref={ref}
      onCancel={(e) => {
        e.preventDefault();
        onClose();
      }}
      onClick={(e) => {
        if (e.target === e.currentTarget) onClose();
      }}
      aria-labelledby="dialog-label"
      className={`fixed overflow-y-auto border border-[#dce5ef] bg-white p-5 text-[#13283f] shadow-xl backdrop:bg-[#102a43]/55 sm:p-6 ${drawer ? "inset-y-0 right-0 left-auto m-0 h-dvh max-h-dvh w-[min(100vw,510px)] max-w-full sm:rounded-l-xl" : "inset-0 m-auto max-h-[90dvh] w-[min(92vw,620px)] rounded-xl"}`}
    >
      <div className="mb-4 flex items-center justify-between gap-3">
        <h2 id="dialog-label" className="text-xl font-bold">
          {title}
        </h2>
        <button className={iconButton} aria-label="Close dialog" onClick={onClose}>
          <Icon name="close" />
        </button>
      </div>
      {children}
    </dialog>
  );
}
function FilterField({
  label,
  options,
  value,
  onChange,
}: {
  label: string;
  options: string[];
  value: string;
  onChange: (s: string) => void;
}) {
  return (
    <label className="block min-w-0">
      <span className="mb-1.5 block text-sm font-semibold text-[#425a73]">{label}</span>
      <select className={select} value={value} onChange={(e) => onChange(e.target.value)}>
        {options.map((o) => (
          <option key={o}>{o}</option>
        ))}
      </select>
    </label>
  );
}
function Spark({ color, series }: { color: string; series: (number | null)[] }) {
  if (series.length < 2 || series.some((v) => v === null)) return null;
  const values = series as number[];
  const min = Math.min(...values),
    span = Math.max(...values) - min;
  const points = values
    .map((v, i) =>
      [1 + (i * 72) / (values.length - 1), span ? 28 - (24 * (v - min)) / span : 18].join(","),
    )
    .join(" ");
  return (
    <svg width="75" height="36" viewBox="0 0 75 36" aria-hidden="true">
      <polygon points={"1,36 " + points + " 73,36"} fill={color} opacity=".09" />
      <polyline
        points={points}
        fill="none"
        stroke={color}
        strokeWidth="1.65"
        strokeLinejoin="round"
      />
    </svg>
  );
}
export {
  Icon,
  num,
  card,
  button,
  select,
  iconButton,
  subtitle,
  Kpi,
  Head,
  Panel,
  Bars,
  percent,
  Badge,
  band,
  DataTable,
  Modal,
  FilterField,
};
export type { Tone, Column };
