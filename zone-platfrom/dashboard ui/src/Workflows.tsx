import { useEffect, useRef, useState } from "react";
import type { FormEvent, ReactNode } from "react";

type School = { id: string; name: string; city: string; level: string };
type Props = {
  view: string;
  data: WorkflowData | null;
  save: (input: Record<string, unknown>) => Promise<void>;
  directory: School[];
  filters: { year: string; city: string; school: string };
  user: { id: number; name: string; role: string };
};
type RecordId = { id: number; year: string; version: number };
type Plan = RecordId & {
  school: string;
  city: string;
  target: string;
  deadline: string;
  progress: number | null;
  evidence: string | null;
  review: string | null;
  status: string;
};
type Notice = {
  id: number;
  year: string;
  title: string;
  body: string;
  author: string;
  published_at: string;
  read_at: string | null;
  audience: string;
  targets: string[];
};
type Intervention = RecordId & {
  city: string;
  school: string | null;
  title: string;
  owner: string;
  deadline: string;
  status: string;
  note: string | null;
};
type Books = RecordId & {
  city: string;
  school: string;
  title: string;
  grade: number;
  allocated: number;
  dispatched: number;
  received: number;
  distributed: number;
};
type Site = {
  id: number;
  school: string;
  city: string;
  packet: string | null;
  rooms: number | null;
  invigilators: number | null;
  arrangements: string | null;
  expected: number | null;
  attended: number | null;
  submitted: number | null;
  marked: number;
  passed: number | null;
};
type Exam = RecordId & {
  title: string;
  starts_at: string;
  duration: number;
  grade: number;
  sites: Site[];
  questions: { id: number; question: string; marks: number }[];
};
type Event = {
  id: number;
  action: string;
  record_id: number;
  at: string;
  actor: string;
  details: Record<string, string | number | null>;
};
type Data = {
  plans: Plan[];
  notices: Notice[];
  interventions: Intervention[];
  books: Books[];
  exams: Exam[];
  audit: Event[];
};
export type WorkflowData = Data;
type Scope = {
  year: string;
  city: string;
  school: string;
  schools: School[];
  cities: string[];
  write: boolean;
  schoolName: (id: string) => string;
  matches: (row: { city: string; school: string | null }) => boolean;
};

const card = "min-w-0 rounded-xl border border-[#dce5ef] bg-white shadow-[0_1px_2px_#102a4307]";
const button =
  "inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-[#dce5ef] bg-white px-3.5 text-sm font-semibold text-[#30475f] hover:bg-slate-50 disabled:opacity-50";
const solid =
  "inline-flex min-h-11 items-center justify-center rounded-lg bg-[#047653] px-3.5 text-sm font-semibold text-white hover:bg-[#05674b] disabled:opacity-50";
const control =
  "min-h-11 w-full min-w-0 rounded-lg border border-[#dce5ef] bg-white px-3 text-sm font-medium text-[#30475f]";
const subtitle = "text-sm text-[#52677d]";
const inset = "space-y-2 rounded-lg bg-[#f4f7fb] p-3 text-sm";
const icons = {
  plan: "M22 12a10 10 0 1 1-10-10m7 10a7 7 0 1 1-7-7m3 7a3 3 0 1 1-3-3m0 3 8-8m-4 0h4v4",
  intervention: "m12 3 10 17H2zm0 6v4m0 3h.01",
  notice: "M3 9h5l12-5v16L8 15H3zm5 6 2 6h3l-2-5",
  exam: "M5 3h9l5 5v13H5zM14 3v6h5M8 13h8m-8 4h8",
  book: "M4 19V5c0-1 1-2 2-2h14v17H6c-3 0-3-4 0-4h14M8 7h8m-8 4h5",
  plus: "M12 5v14M5 12h14",
  close: "m6 6 12 12M6 18 18 6",
  right: "m9 6 6 6-6 6",
};
function Icon({ name }: { name: keyof typeof icons }) {
  return (
    <svg
      width="18"
      height="18"
      className="shrink-0"
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.65"
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden
    >
      <path d={icons[name]} />
    </svg>
  );
}
function Panel({
  icon,
  title,
  description,
  tools,
  children,
}: {
  icon: keyof typeof icons;
  title: string;
  description: string;
  tools?: ReactNode;
  children: ReactNode;
}) {
  const tone =
    icon === "intervention"
      ? "bg-amber-50 text-amber-800"
      : icon === "exam"
        ? "bg-blue-50 text-blue-700"
        : "bg-[#e6f7ef] text-[#047857]";
  return (
    <section className={card}>
      <div className="flex flex-wrap items-start justify-between gap-3 p-4 sm:p-5">
        <div className="flex min-w-0 flex-1 basis-64 gap-3">
          <span className={`grid size-9 shrink-0 place-items-center rounded-lg ${tone}`}>
            <Icon name={icon} />
          </span>
          <div>
            <h2 className="text-base leading-5 font-bold tracking-[-.018em]">{title}</h2>
            <p className={`mt-1 ${subtitle}`}>{description}</p>
          </div>
        </div>
        {tools && <div className="flex max-w-full flex-wrap gap-2">{tools}</div>}
      </div>
      {children}
    </section>
  );
}
function Badge({ label }: { label: string }) {
  const color = ["Approved", "Resolved", "Read", "Reported", "Distributed", "Ready"].includes(label)
    ? "bg-emerald-100 text-emerald-900"
    : label === "Returned"
      ? "bg-red-100 text-red-900"
      : ["Not submitted", "Scheduled", "Allocated"].includes(label)
        ? "bg-slate-100 text-slate-700"
        : "bg-amber-100 text-amber-900";
  return (
    <span
      className={`inline-flex whitespace-nowrap rounded-full px-2 py-1 text-xs font-semibold ${color}`}
    >
      {label}
    </span>
  );
}
const num = (n: number | null) => (n === null ? "Not reported" : n.toLocaleString("en-US"));
const date = (s: string) =>
  new Date(`${s}T00:00:00Z`).toLocaleDateString("en-GB", {
    day: "numeric",
    month: "short",
    year: "numeric",
    timeZone: "UTC",
  });
const stamp = (s: string) =>
  new Date(s).toLocaleString("en-GB", {
    dateStyle: "medium",
    timeStyle: "short",
    timeZone: "Africa/Addis_Ababa",
  }) + " EAT";
const today = () =>
  new Intl.DateTimeFormat("sv-SE", { timeZone: "Africa/Addis_Ababa" }).format(new Date());
function Deadline({ row }: { row: Plan | Intervention }) {
  const overdue = row.deadline < today() && !["Approved", "Resolved"].includes(row.status);
  return (
    <span className={overdue ? "font-semibold text-red-800" : ""}>
      {date(row.deadline)}
      {overdue ? " · Overdue" : ""}
    </span>
  );
}

type Column<T> = [string, (row: T) => string | number | null, ((row: T) => ReactNode)?];
function Table<T extends { id: number }>({
  title,
  rows,
  columns,
  open,
  empty = "No records for this selection.",
}: {
  title: string;
  rows: T[];
  columns: Column<T>[];
  open?: (r: T) => void;
  empty?: string;
}) {
  const [query, setQuery] = useState("");
  const [page, setPage] = useState(0);
  const [sort, setSort] = useState({ index: -1, asc: true });
  const [hidden, setHidden] = useState<string[]>([]);
  const [choosing, setChoosing] = useState(false);
  const visible = columns.filter(([label]) => !hidden.includes(label));
  const term = query.trim().toLowerCase();
  const matches = rows.filter(
    (r) =>
      !term ||
      columns.some(([, get]) =>
        String(get(r) ?? "")
          .toLowerCase()
          .includes(term),
      ),
  );
  if (sort.index >= 0) {
    const get = columns[sort.index][1];
    matches.sort((a, b) => {
      const x = get(a),
        y = get(b);
      if (x === null || y === null) return x === y ? 0 : x === null ? 1 : -1;
      return (
        (typeof x === "number" && typeof y === "number"
          ? x - y
          : String(x).localeCompare(String(y))) * (sort.asc ? 1 : -1)
      );
    });
  }
  const pages = Math.max(1, Math.ceil(matches.length / 10)),
    active = Math.min(page, pages - 1);
  return (
    <>
      <div className="flex flex-wrap items-center gap-2 px-4 pb-3 sm:px-5">
        <span className={`mr-auto ${subtitle}`}>
          {num(matches.length)} matching {matches.length === 1 ? "record" : "records"}
          {open && matches.length > 0 ? " · Select a row name for details" : ""}
        </span>
        <input
          type="search"
          className={`${control} w-44! max-w-full`}
          placeholder="Search records…"
          aria-label={`Search ${title}`}
          value={query}
          onChange={(e) => {
            setQuery(e.target.value);
            setPage(0);
          }}
        />
        <button className={button} aria-expanded={choosing} onClick={() => setChoosing(!choosing)}>
          Columns
        </button>
      </div>
      {choosing && (
        <div className="mx-4 mb-3 flex flex-wrap gap-x-4 rounded-lg bg-[#f4f7fb] px-3">
          {columns.slice(1).map(([label]) => (
            <label key={label} className="flex min-h-11 items-center gap-2 text-sm">
              <input
                type="checkbox"
                checked={!hidden.includes(label)}
                onChange={() =>
                  setHidden(
                    hidden.includes(label) ? hidden.filter((h) => h !== label) : [...hidden, label],
                  )
                }
              />
              {label}
            </label>
          ))}
        </div>
      )}
      <div
        tabIndex={0}
        role="region"
        aria-label={title}
        className="max-h-[460px] overflow-auto rounded-b-xl"
      >
        <table className="w-full min-w-max text-left text-sm">
          <thead className="sticky top-0 z-10 border-y border-[#e6edf5] bg-[#f7f9fc] text-[#496077]">
            <tr>
              {visible.map((c) => {
                const index = columns.indexOf(c),
                  selected = index === sort.index;
                return (
                  <th
                    key={c[0]}
                    scope="col"
                    aria-sort={selected ? (sort.asc ? "ascending" : "descending") : undefined}
                  >
                    <button
                      className="flex min-h-11 items-center gap-1.5 px-4 font-semibold hover:text-blue-800"
                      onClick={() => {
                        setSort({ index, asc: !selected || !sort.asc });
                        setPage(0);
                      }}
                    >
                      {c[0]}
                      <span aria-hidden>{selected ? (sort.asc ? "↑" : "↓") : "↕"}</span>
                    </button>
                  </th>
                );
              })}
            </tr>
          </thead>
          <tbody>
            {matches.slice(active * 10, active * 10 + 10).map((r) => (
              <tr key={r.id} className="border-t border-[#e6edf5] hover:bg-[#f8fbfd]">
                {visible.map(([label, get, render], i) => {
                  const content = render?.(r) ?? get(r) ?? (
                    <span className={subtitle}>Not reported</span>
                  );
                  return i === 0 ? (
                    <th
                      key={label}
                      scope="row"
                      className="max-w-64 px-4 py-2 font-semibold [overflow-wrap:anywhere]"
                    >
                      {open ? (
                        <button
                          className="min-h-11 max-w-60 text-left text-[#1559a4] hover:underline"
                          onClick={() => open(r)}
                        >
                          {content}
                        </button>
                      ) : (
                        content
                      )}
                    </th>
                  ) : (
                    <td key={label} className="max-w-60 px-4 py-2 [overflow-wrap:anywhere]">
                      {content}
                    </td>
                  );
                })}
              </tr>
            ))}
          </tbody>
        </table>
        {!matches.length && (
          <p className={`p-4 ${subtitle}`}>
            {rows.length ? "No records match this search." : empty}
          </p>
        )}
      </div>
      {pages > 1 && (
        <div className="flex flex-wrap items-center justify-between gap-2 border-t border-[#e6edf5] px-4 py-3 text-sm">
          <span>
            Page {active + 1} of {pages}
          </span>
          <div className="flex gap-2">
            <button className={button} disabled={!active} onClick={() => setPage(active - 1)}>
              Previous
            </button>
            <button
              className={button}
              disabled={active === pages - 1}
              onClick={() => setPage(active + 1)}
            >
              Next
            </button>
          </div>
        </div>
      )}
    </>
  );
}

function Field({
  name,
  label,
  type = "text",
  value,
  min = 1,
  max = 1000000,
  length = 200,
}: {
  name: string;
  label: string;
  type?: "text" | "textarea" | "number" | "date" | "datetime-local";
  value?: string | number;
  min?: number;
  max?: number;
  length?: number;
}) {
  return (
    <label className="block text-sm font-semibold text-[#425a73]">
      {label}
      {type === "textarea" ? (
        <textarea
          name={name}
          required
          maxLength={4000}
          defaultValue={value}
          className={`${control} mt-1.5 min-h-24 py-2 font-normal`}
          rows={3}
        />
      ) : (
        <input
          name={name}
          required
          type={type}
          min={type === "number" ? min : undefined}
          max={type === "number" ? max : undefined}
          maxLength={type === "text" ? length : undefined}
          defaultValue={value}
          className={`${control} mt-1.5`}
        />
      )}
    </label>
  );
}
function SchoolField({ scope }: { scope: Scope }) {
  return (
    <label className="block text-sm font-semibold text-[#425a73]">
      School
      <select name="school" className={`${control} mt-1.5`} required defaultValue={scope.school}>
        <option value="" disabled>
          Select a school
        </option>
        {scope.schools.map((s) => (
          <option key={s.id} value={s.id}>
            {s.name} · {s.city} · {s.id}
          </option>
        ))}
      </select>
    </label>
  );
}
function ActionTarget({ scope }: { scope: Scope }) {
  const [school, setSchool] = useState(!!scope.school);
  return (
    <>
      {!scope.school && (
        <label className="block text-sm font-semibold text-[#425a73]">
          Assign for
          <select
            className={`${control} mt-1.5`}
            value={school ? "school" : "city"}
            onChange={(e) => setSchool(e.target.value === "school")}
          >
            <option value="city">City education office</option>
            <option value="school">School</option>
          </select>
        </label>
      )}
      {school ? (
        <SchoolField scope={scope} />
      ) : (
        <label className="block text-sm font-semibold text-[#425a73]">
          City education office
          <select name="city" className={`${control} mt-1.5`} required defaultValue={scope.city}>
            <option value="" disabled>
              Select a city
            </option>
            {scope.cities.map((c) => (
              <option key={c}>{c}</option>
            ))}
          </select>
        </label>
      )}
    </>
  );
}
function Audience({ scope, exam }: { scope: Scope; exam: boolean }) {
  const [audience, setAudience] = useState(
    scope.school ? "schools" : scope.city ? "cities" : "zone",
  );
  const [targets, setTargets] = useState([scope.school || scope.city].filter(Boolean));
  const [query, setQuery] = useState("");
  const options =
    audience === "schools"
      ? scope.schools.map((s) => ({ id: s.id, name: `${s.name} · ${s.city} · ${s.id}` }))
      : scope.cities.map((c) => ({ id: c, name: c }));
  const filtered = options.filter((o) => o.name.toLowerCase().includes(query.trim().toLowerCase()));
  const count =
    audience === "zone"
      ? scope.schools.length
      : scope.schools.filter((s) => targets.includes(audience === "cities" ? s.city : s.id)).length;
  return (
    <>
      <label className="block text-sm font-semibold text-[#425a73]">
        {exam ? "Participating schools" : "Audience"}
        <select
          className={`${control} mt-1.5`}
          name="audience"
          value={audience}
          onChange={(e) => {
            setAudience(e.target.value);
            setTargets([]);
            setQuery("");
          }}
        >
          {!scope.city && !scope.school && <option value="zone">Zone-wide</option>}
          {!scope.school && !!scope.cities.length && (
            <option value="cities">Selected cities</option>
          )}
          {!!scope.schools.length && <option value="schools">Selected schools</option>}
        </select>
      </label>
      {audience !== "zone" && (
        <fieldset className="space-y-2 text-sm">
          <legend className="mb-1 font-semibold text-[#425a73]">
            Choose {audience} · {targets.length} selected
          </legend>
          {options.length > 8 && (
            <input
              className={control}
              type="search"
              aria-label={`Find ${audience}`}
              placeholder={`Find ${audience}…`}
              value={query}
              onChange={(e) => setQuery(e.target.value)}
            />
          )}
          <div className="max-h-48 overflow-auto rounded-lg border border-[#dce5ef] px-3">
            {filtered.map((o) => (
              <label key={o.id} className="flex min-h-11 items-center gap-2">
                <input
                  type="checkbox"
                  checked={targets.includes(o.id)}
                  onChange={(e) =>
                    setTargets(
                      e.target.checked ? [...targets, o.id] : targets.filter((id) => id !== o.id),
                    )
                  }
                />
                {o.name}
              </label>
            ))}
            {!filtered.length && <p className="py-3">No matching destinations.</p>}
          </div>
          {targets.map((id) => (
            <input key={id} type="hidden" name="targets" value={id} />
          ))}
        </fieldset>
      )}
      {exam && (
        <p className={subtitle}>
          {num(count)} schools on this schedule. Check eligibility for the selected grade.
        </p>
      )}
    </>
  );
}

type DrawerState = {
  title: string;
  content: ReactNode;
  kind?: string;
  record?: { id: number; version?: number };
};
type Show = (dialog: DrawerState) => void;
function Drawer({
  dialog,
  close,
  save,
  year,
  audit,
}: {
  dialog: DrawerState;
  close: () => void;
  save: Props["save"];
  year: string;
  audit: Event[];
}) {
  const ref = useRef<HTMLDialogElement>(null);
  const [pending, setPending] = useState(false);
  const [error, setError] = useState("");
  useEffect(() => {
    const el = ref.current;
    el?.showModal();
    return () => el?.close();
  }, []);
  const history = dialog.record
    ? audit.filter(
        (e) => e.record_id === dialog.record?.id && e.action.startsWith(dialog.kind + "."),
      )
    : [];
  async function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (pending) return;
    const action = ((e.nativeEvent as SubmitEvent).submitter as HTMLButtonElement | null)?.value;
    if (!action) return;
    const form = new FormData(e.currentTarget);
    const input: Record<string, unknown> = { year, action };
    if (dialog.record) {
      input.id = dialog.record.id;
      input.version = dialog.record.version;
    }
    for (const [name, raw] of form) {
      if (name === "targets") continue;
      const value = String(raw).trim();
      if (!value) {
        setError("Fill in all required fields.");
        return;
      }
      input[name] = value;
    }
    if (input.audience && input.audience !== "zone") {
      const targets = form.getAll("targets");
      if (!targets.length) {
        setError("Select one or more destinations.");
        return;
      }
      input.targets = targets;
    }
    setError("");
    setPending(true);
    try {
      await save(input);
      close();
    } catch (err) {
      setError(
        err instanceof Error
          ? err.message
          : typeof err === "string"
            ? err
            : "Changes could not be saved. Please try again.",
      );
      setPending(false);
    }
  }
  return (
    <dialog
      ref={ref}
      aria-labelledby="workflow-title"
      onCancel={(e) => {
        e.preventDefault();
        if (!pending) close();
      }}
      className="fixed inset-y-0 right-0 left-auto m-0 h-dvh max-h-dvh w-[min(100vw,510px)] max-w-full overflow-y-auto border border-[#dce5ef] bg-white p-5 text-[#13283f] shadow-xl backdrop:bg-[#102a43]/55 [overflow-wrap:anywhere] sm:rounded-l-xl sm:p-6"
    >
      <div className="mb-4 flex items-center justify-between gap-3">
        <h2 id="workflow-title" className="text-xl font-bold">
          {dialog.title}
        </h2>
        <button
          className="grid size-11 shrink-0 place-items-center rounded-lg text-[#53687e] hover:bg-slate-100"
          disabled={pending}
          onClick={close}
          aria-label="Close dialog"
        >
          <Icon name="close" />
        </button>
      </div>
      <p className={`mb-4 ${subtitle}`}>Academic year {year}</p>
      <form onSubmit={submit}>
        <fieldset disabled={pending} className="min-w-0 space-y-4">
          {dialog.content}
        </fieldset>
        {pending && (
          <p className="mt-3 text-sm" role="status">
            Saving…
          </p>
        )}
        {error && (
          <p className="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-800" role="alert">
            {error}
          </p>
        )}
      </form>
      {!!history.length && (
        <details
          className="mt-5 border-t border-[#dce5ef] pt-3 text-sm"
          open={dialog.kind === "book"}
        >
          <summary className="cursor-pointer font-semibold">
            {dialog.kind === "book" ? "Movement ledger" : "Activity history"} ({history.length})
          </summary>
          <ol className="divide-y divide-[#e6edf5]">
            {history.map((event) => (
              <li key={event.id} className="space-y-1 py-3">
                <strong className="capitalize">{event.action.split(".")[1]}</strong> · {event.actor}
                <p className={subtitle}>{stamp(event.at)}</p>
                {Object.entries(event.details).map(
                  ([key, value]) =>
                    value !== null && (
                      <p key={key} className="whitespace-pre-wrap">
                        <span className="capitalize">{key.replaceAll("_", " ")}</span>: {value}
                      </p>
                    ),
                )}
              </li>
            ))}
          </ol>
        </details>
      )}
    </dialog>
  );
}
function Add({
  label,
  show,
  content,
  disabled = false,
}: {
  label: string;
  show: Show;
  content: ReactNode;
  disabled?: boolean;
}) {
  return (
    <button className={button} disabled={disabled} onClick={() => show({ title: label, content })}>
      <Icon name="plus" />
      {label}
    </button>
  );
}
function Submit({
  action,
  children,
  secondary = false,
}: {
  action: string;
  children: ReactNode;
  secondary?: boolean;
}) {
  return (
    <button type="submit" value={action} className={secondary ? button : solid}>
      {children}
    </button>
  );
}
type SectionProps = { data: Data; scope: Scope; show: Show };

function Plans({ data, scope, show }: SectionProps) {
  const rows = data.plans.filter((r) => r.year === scope.year && scope.matches(r));
  const approved = rows.filter((p) => p.status === "Approved").length;
  const year = Number(scope.year.slice(0, 4));
  const open = (p: Plan) =>
    show({
      title: p.target,
      kind: "plan",
      record: p,
      content: (
        <>
          <p className={subtitle}>
            {scope.schoolName(p.school)} · Due <Deadline row={p} />
          </p>
          <Badge label={p.status} />
          <div className={inset}>
            <p>Reported progress: {p.progress === null ? "Not reported" : `${p.progress}%`}</p>
            <p className="whitespace-pre-wrap">Evidence: {p.evidence || "Not provided"}</p>
            {p.review && <p className="whitespace-pre-wrap">Reviewer note: {p.review}</p>}
          </div>
          {scope.write && ["Not submitted", "Returned"].includes(p.status) && (
            <>
              <Field
                label="Completion (%)"
                name="progress"
                type="number"
                min={0}
                max={100}
                value={p.progress ?? undefined}
              />
              <Field
                label="Evidence summary or document reference"
                name="evidence"
                type="textarea"
                value={p.evidence ?? ""}
              />
              <Submit action="plan.submit">Submit for review</Submit>
            </>
          )}
          {scope.write && p.status === "Submitted" && (
            <>
              <Field label="Reviewer note" name="review" type="textarea" />
              <label className="block text-sm font-semibold text-[#425a73]">
                Decision
                <select name="status" required defaultValue="" className={`${control} mt-1.5`}>
                  <option value="" disabled>
                    Select a decision
                  </option>
                  <option value="Approved">Approve submission</option>
                  <option value="Returned">Return for revision</option>
                </select>
              </label>
              <Submit action="plan.review">Record review</Submit>
            </>
          )}
        </>
      ),
    });
  return (
    <Panel
      icon="plan"
      title="School Submissions"
      description={`${approved} of ${rows.length} milestones approved · ${rows.filter((r) => r.status === "Submitted").length} awaiting review`}
      tools={
        scope.write && (
          <Add
            show={show}
            label="Add milestone"
            disabled={!scope.schools.length}
            content={
              <>
                <SchoolField scope={scope} />
                <Field name="target" label="Measurable annual target" length={400} />
                <Field
                  name="deadline"
                  label="Due date"
                  type="date"
                  value={year ? `${year + 1}-06-30` : undefined}
                />
                <Submit action="plan.add">Add milestone</Submit>
              </>
            }
          />
        )
      }
    >
      <Table
        title="School submissions"
        rows={rows}
        open={open}
        columns={[
          ["Annual milestone", (p) => p.target],
          ["School", (p) => scope.schoolName(p.school)],
          ["City", (p) => p.city],
          ["Due date", (p) => p.deadline, (p) => <Deadline row={p} />],
          [
            "Progress",
            (p) => p.progress,
            (p) =>
              p.progress !== null ? (
                <span className="flex items-center gap-2">
                  <progress
                    aria-label="Milestone completion"
                    className="w-16 accent-[#059669]"
                    value={p.progress}
                    max={100}
                  />
                  {p.progress}%
                </span>
              ) : null,
          ],
          ["Review status", (p) => p.status, (p) => <Badge label={p.status} />],
          ["Evidence", (p) => (p.evidence ? "Provided" : null)],
        ]}
      />
    </Panel>
  );
}

function Interventions({ data, scope, show }: SectionProps) {
  const rows = data.interventions.filter((r) => r.year === scope.year && scope.matches(r));
  const open = (a: Intervention) =>
    show({
      record: a,
      kind: "intervention",
      title: a.title,
      content: (
        <>
          <p className={subtitle}>
            {a.city}
            {a.school && ` · ${scope.schoolName(a.school)}`} · Assigned to {a.owner} · Due{" "}
            <Deadline row={a} />
          </p>
          <Badge label={a.status} />
          {a.note && <p className={`${inset} whitespace-pre-wrap`}>{a.note}</p>}
          {scope.write && a.status !== "Resolved" && (
            <ActionUpdate assigned={a.status === "Assigned"} />
          )}
        </>
      ),
    });
  return (
    <Panel
      icon="intervention"
      title="Corrective Actions"
      description={`${rows.filter((r) => r.status !== "Resolved").length} open actions · Assign a city office or school follow-up`}
      tools={
        scope.write && (
          <Add
            label="Assign action"
            show={show}
            disabled={!scope.schools.length}
            content={
              <>
                <Field label="Corrective action" name="title" />
                <ActionTarget scope={scope} />
                <Field label="Assignee or team" name="owner" length={160} />
                <Field label="Due date" name="deadline" type="date" value={today()} />
                <Submit action="intervention.assign">Assign action</Submit>
              </>
            }
          />
        )
      }
    >
      <Table
        title="Corrective actions"
        rows={rows}
        open={open}
        columns={[
          ["Corrective action", (r) => r.title],
          ["City", (r) => r.city],
          ["School", (r) => (r.school ? scope.schoolName(r.school) : "City-wide")],
          ["Assignee", (r) => r.owner],
          ["Due date", (r) => r.deadline, (r) => <Deadline row={r} />],
          ["Status", (r) => r.status, (r) => <Badge label={r.status} />],
        ]}
      />
    </Panel>
  );
}
function ActionUpdate({ assigned }: { assigned: boolean }) {
  const [resolve, setResolve] = useState(!assigned);
  return resolve ? (
    <>
      <Field name="note" label="Resolution note or evidence" type="textarea" />
      <Submit action="intervention.resolve">Record resolution</Submit>
    </>
  ) : (
    <div className="flex flex-wrap gap-2">
      <Submit action="intervention.start">Mark in progress</Submit>
      <button type="button" className={button} onClick={() => setResolve(true)}>
        Resolve action
      </button>
    </div>
  );
}

function Notices({ data, scope, show }: SectionProps) {
  const ids = new Set(scope.schools.map((s) => s.id));
  const rows = data.notices.filter(
    (n) =>
      n.year === scope.year &&
      (n.audience === "zone" ||
        (!scope.city && !scope.school) ||
        (n.audience === "cities"
          ? n.targets.includes(scope.city)
          : n.targets.some((id) => ids.has(id)))),
  );
  const names = (n: Notice) =>
    n.audience === "zone"
      ? "Zone-wide"
      : n.targets.map((t) => (n.audience === "cities" ? t : scope.schoolName(t))).join(", ");
  const open = (n: Notice) =>
    show({
      record: n,
      kind: "notice",
      title: n.title,
      content: (
        <>
          <p className={subtitle}>
            {n.author} · {stamp(n.published_at)}
          </p>
          <p className={inset}>Audience: {names(n)}</p>
          <p className="whitespace-pre-wrap text-sm">{n.body}</p>
          {n.read_at ? (
            <p className={subtitle}>Marked read {stamp(n.read_at)}</p>
          ) : (
            scope.write && <Submit action="notice.read">Mark as read</Submit>
          )}
        </>
      ),
    });
  const note = "Announcements are queued for connected cities in the audience. No email or SMS is sent.";
  return (
    <Panel
      icon="notice"
      title="Zone Announcements"
      description={note}
      tools={
        scope.write && (
          <Add
            label="New announcement"
            show={show}
            content={
              <>
                <p className={subtitle}>{note}</p>
                <Audience scope={scope} exam={false} />
                <Field name="title" label="Announcement title" />
                <Field name="body" label="Message" type="textarea" />
                <Submit action="notice.publish">Publish announcement</Submit>
              </>
            }
          />
        )
      }
    >
      <div className="divide-y divide-[#e6edf5] px-4 pb-4 sm:px-5">
        {rows.map((n) => (
          <button
            key={n.id}
            className="flex min-h-14 w-full items-center justify-between gap-3 py-3 text-left text-sm hover:text-blue-800"
            onClick={() => open(n)}
          >
            <span className="min-w-0 [overflow-wrap:anywhere]">
              <strong className="block">{n.title}</strong>
              <span className={subtitle}>
                {n.targets.length > 2 ? `${n.targets.length} ${n.audience}` : names(n)} ·{" "}
                {stamp(n.published_at)}
              </span>
            </span>
            <span className="flex items-center gap-2">
              {scope.write && <Badge label={n.read_at ? "Read" : "Unread"} />}
              <Icon name="right" />
            </span>
          </button>
        ))}
        {!rows.length && <p className={subtitle}>No announcements for this selection.</p>}
      </div>
    </Panel>
  );
}

const bookSteps = [
  ["dispatch", "Record dispatch", "allocated", "dispatched"],
  ["receive", "Confirm receipt", "dispatched", "received"],
  ["distribute", "Record distribution", "received", "distributed"],
] as const;
function Movement({ book }: { book: Books }) {
  const available = bookSteps.filter(([, , from, to]) => book[from] > book[to]);
  const [index, setIndex] = useState(0);
  if (!available.length) return null;
  const [action, label, from, to] = available[index];
  const max = book[from] - book[to];
  return (
    <>
      <label className="block text-sm font-semibold text-[#425a73]">
        Movement
        <select
          className={`${control} mt-1.5`}
          value={index}
          onChange={(e) => setIndex(Number(e.target.value))}
        >
          {available.map(([key, name, start, end], i) => (
            <option key={key} value={i}>
              {name} · {num(book[start] - book[end])} available
            </option>
          ))}
        </select>
      </label>
      <Field
        key={action}
        name="quantity"
        type="number"
        label={`Quantity (up to ${num(max)})`}
        max={max}
      />
      <Field key={`${action}-ref`} name="reference" label="Document reference or note" />
      <Submit action={`book.${action}`}>{label}</Submit>
    </>
  );
}
function bookStatus(r: Books) {
  return r.distributed === r.allocated
    ? "Distributed"
    : r.distributed
      ? "Partly distributed"
      : r.received === r.allocated
        ? "Received"
        : r.received
          ? "Partly received"
          : r.dispatched === r.allocated
            ? "Dispatched"
            : r.dispatched
              ? "Partly dispatched"
              : "Allocated";
}
function Textbooks({ data, scope, show }: SectionProps) {
  const rows = data.books.filter((b) => b.year === scope.year && scope.matches(b));
  const stages = ["allocated", "dispatched", "received", "distributed"] as const;
  const totals = stages.map((key) => rows.reduce((sum, b) => sum + b[key], 0));
  const open = (b: Books) =>
    show({
      record: b,
      kind: "book",
      title: `${b.title} · Grade ${b.grade}`,
      content: (
        <>
          <p className={subtitle}>
            Allocation #{b.id} · {scope.schoolName(b.school)} · {b.city}
          </p>
          <div className={inset}>
            {stages.map((k) => (
              <div className="flex justify-between capitalize" key={k}>
                {k}
                <strong>{num(b[k])}</strong>
              </div>
            ))}
          </div>
          {scope.write && <Movement book={b} />}
        </>
      ),
    });
  return (
    <>
      <Panel
        icon="book"
        title="Distribution Pipeline"
        description="New allocations only. Imported opening counts are reported separately."
      >
        <div className="grid gap-4 px-4 pb-4 sm:grid-cols-2 sm:px-5 sm:pb-5 xl:grid-cols-4">
          {stages.map((k, i) => (
            <div key={k}>
              <div className="mb-1.5 flex justify-between text-sm capitalize">
                <span>{k}</span>
                <strong>{num(totals[i])}</strong>
              </div>
              <div className="h-2 overflow-hidden rounded-full bg-[#eaf0f6]">
                <div
                  className="h-full rounded-full bg-[#059669]"
                  style={{ width: `${totals[0] ? (totals[i] / totals[0]) * 100 : 0}%` }}
                />
              </div>
            </div>
          ))}
        </div>
      </Panel>
      <Panel
        icon="book"
        title="Shipment Tracking"
        description={`${num(totals[1] - totals[2])} in transit · ${num(totals[2] - totals[3])} received but not distributed`}
        tools={
          scope.write && (
            <Add
              label="Allocate books"
              show={show}
              disabled={!scope.schools.length}
              content={
                <>
                  <SchoolField scope={scope} />
                  <Field name="title" label="Textbook title or subject" />
                  <Field name="grade" label="Grade" type="number" max={12} />
                  <Field name="quantity" label="Quantity" type="number" />
                  <Field name="reference" label="Allocation reference or note" />
                  <Submit action="book.allocate">Allocate books</Submit>
                </>
              }
            />
          )
        }
      >
        <Table
          title="Shipment tracking"
          rows={rows}
          open={open}
          columns={[
            ["Allocation", (b) => `#${b.id} · ${b.title}`],
            ["Grade", (b) => b.grade],
            ["School", (b) => scope.schoolName(b.school)],
            ["City", (b) => b.city],
            ["Allocated", (b) => b.allocated],
            ["Dispatched", (b) => b.dispatched],
            ["Received", (b) => b.received],
            ["Distributed", (b) => b.distributed],
            ["Status", bookStatus, (b) => <Badge label={bookStatus(b)} />],
          ]}
        />
      </Panel>
    </>
  );
}

const examViews = [
  "Schedule",
  "Question bank",
  "Distribution",
  "School readiness",
  "Live participation",
  "Submissions",
  "Marking",
  "Results",
] as const;
type ExamView = (typeof examViews)[number];
const examName = (e: Exam) => `Grade ${e.grade} · ${e.title}`;
const startTime = (e: Exam) => `${date(e.starts_at.slice(0, 10))} · ${e.starts_at.slice(11)} EAT`;
const rate = (passed: number | null, marked: number) =>
  passed === null || !marked ? null : (passed / marked) * 100;
const asPercent = (n: number | null) => (n === null ? "—" : `${n.toFixed(1)}%`);
function siteStatus(s: Site) {
  if (s.passed !== null) return "Reported";
  if (s.submitted !== null)
    return s.marked === s.submitted ? "Marked" : s.marked ? "Marking" : "Submitted";
  if (s.attended !== null) return "Participation recorded";
  if (s.expected !== null) return "Ready";
  return s.packet ? "Packet recorded" : "Scheduled";
}
function SiteForm({ site: s, exam }: { site: Site; exam: Exam }) {
  if (s.passed !== null) return null;
  if (!s.packet)
    return (
      <>
        <p className={subtitle}>
          Record a physical or external packet receipt. The first receipt locks the question bank
          for all schools. This does not send any materials.
        </p>
        <Field label="Packet receipt reference" name="packet" />
        <Submit action="exam.packet">Record packet receipt</Submit>
      </>
    );
  if (s.expected === null)
    return (
      <>
        <Field name="expected" label="Expected candidates" type="number" />
        <Field name="rooms" label="Rooms verified" type="number" />
        <Field name="invigilators" label="Invigilators assigned" type="number" />
        <Field name="arrangements" label="Accommodations and readiness checks" type="textarea" />
        <Submit action="exam.ready">Confirm school readiness</Submit>
      </>
    );
  if (s.attended === null)
    return Date.parse(`${exam.starts_at}:00+03:00`) > Date.now() ? (
      <p className={subtitle}>
        Participation reporting opens at the scheduled start. Reopen this record after{" "}
        {startTime(exam)}.
      </p>
    ) : (
      <>
        <Field
          name="attended"
          label={`Candidates present (of ${num(s.expected)})`}
          type="number"
          min={0}
          max={s.expected}
        />
        <Submit action="exam.attendance">Record participation</Submit>
      </>
    );
  if (s.submitted === null)
    return (
      <>
        <Field
          name="submitted"
          label={`Final scripts submitted (up to ${num(s.attended)})`}
          type="number"
          min={0}
          max={s.attended}
        />
        <Submit action="exam.submit">Record submissions</Submit>
      </>
    );
  if (s.marked < s.submitted)
    return (
      <>
        <Field
          name="quantity"
          label={`Additional scripts marked (${num(s.submitted - s.marked)} remaining)`}
          type="number"
          max={s.submitted - s.marked}
        />
        <Submit action="exam.mark">Record marking</Submit>
      </>
    );
  return (
    <>
      <Field
        name="passed"
        label={`Candidates who passed (of ${num(s.marked)} marked)`}
        type="number"
        min={0}
        max={s.marked}
      />
      <Submit action="exam.results">Report final results</Submit>
    </>
  );
}
function ExamSites({
  view,
  exam,
  sites,
  scope,
  show,
}: {
  view: Exclude<ExamView, "Schedule" | "Question bank">;
  exam: Exam;
  sites: Site[];
  scope: Scope;
  show: Show;
}) {
  const columns: Record<typeof view, Column<Site>[]> = {
    Distribution: [["Packet receipt", (s) => s.packet]],
    "School readiness": [
      ["Expected", (s) => s.expected],
      ["Rooms", (s) => s.rooms],
      ["Invigilators", (s) => s.invigilators],
      ["Arrangements", (s) => s.arrangements],
    ],
    "Live participation": [
      ["Expected", (s) => s.expected],
      ["Present", (s) => s.attended],
      [
        "Absent",
        (s) => (s.attended === null || s.expected === null ? null : s.expected - s.attended),
      ],
    ],
    Submissions: [
      ["Present", (s) => s.attended],
      ["Submitted", (s) => s.submitted],
      [
        "Unsubmitted",
        (s) => (s.attended === null || s.submitted === null ? null : s.attended - s.submitted),
      ],
    ],
    Marking: [
      ["Submitted", (s) => s.submitted],
      ["Marked", (s) => (s.submitted === null ? null : s.marked)],
      ["Remaining", (s) => (s.submitted === null ? null : s.submitted - s.marked)],
    ],
    Results: [
      ["Marked", (s) => (s.submitted === null ? null : s.marked)],
      ["Passed", (s) => s.passed],
      ["Failed", (s) => (s.passed === null ? null : s.marked - s.passed)],
      [
        "Pass rate",
        (s) => rate(s.passed, s.marked),
        (s) => (s.passed === null ? null : asPercent(rate(s.passed, s.marked))),
      ],
    ],
  };
  const reported = sites.filter((s) => s.passed !== null);
  const passed = reported.reduce((n, s) => n + (s.passed ?? 0), 0),
    marked = reported.reduce((n, s) => n + s.marked, 0);
  const open = (s: Site) =>
    show({
      title: scope.schoolName(s.school),
      record: exam,
      kind: "exam",
      content: (
        <>
          <p className={subtitle}>
            {examName(exam)} · {startTime(exam)} · {s.city}
          </p>
          <Badge label={siteStatus(s)} />
          <div className={inset}>
            <p>Packet receipt: {s.packet ?? "Not reported"}</p>
            {s.expected !== null && (
              <>
                <p>
                  {num(s.rooms)} rooms · {num(s.invigilators)} invigilators
                </p>
                <p className="whitespace-pre-wrap">{s.arrangements}</p>
              </>
            )}
            <p>
              Expected: {num(s.expected)} · Present: {num(s.attended)}
            </p>
            <p>
              Submitted: {num(s.submitted)} · Marked: {num(s.submitted === null ? null : s.marked)}
            </p>
            {s.passed !== null && (
              <p>
                Passed: {num(s.passed)} · Pass rate: {asPercent(rate(s.passed, s.marked))}
              </p>
            )}
          </div>
          {scope.write && (
            <>
              <input type="hidden" name="school" value={s.school} />
              <SiteForm site={s} exam={exam} />
            </>
          )}
        </>
      ),
    });
  return (
    <>
      {view === "Results" && (
        <p className={`px-5 pb-4 ${subtitle}`}>
          {reported.length} of {sites.length} schools reported
          {reported.length > 0 &&
            ` · ${num(passed)} passed of ${num(marked)} marked · Pass rate: ${asPercent(rate(passed, marked))}`}
        </p>
      )}
      {view === "Live participation" && (
        <p className={`px-5 pb-4 ${subtitle}`}>
          School counts are entered manually, not streamed live.
        </p>
      )}
      <Table
        title={view}
        rows={sites}
        open={open}
        columns={[
          ["School", (s) => scope.schoolName(s.school)],
          ["City", (s) => s.city],
          ...columns[view],
          ["Status", siteStatus, (s) => <Badge label={siteStatus(s)} />],
        ]}
      />
    </>
  );
}
function Exams({ data, scope, show }: SectionProps) {
  const [view, setView] = useState<ExamView>("Schedule");
  const [selected, setSelected] = useState<number>();
  const exams = data.exams.filter((e) => e.year === scope.year && e.sites.some(scope.matches));
  const exam = exams.find((e) => e.id === selected) ?? exams[0];
  const sites = (e: Exam) => e.sites.filter(scope.matches);
  const locked = exam?.sites.some((s) => s.packet !== null);
  return (
    <Panel
      icon="exam"
      title="Examination Operations"
      description="Connected cities receive exam instructions. Questions and exam packets are not sent."
      tools={
        <>
          <select
            className={`${control} w-auto! max-w-full`}
            aria-label="Examination view"
            value={view}
            onChange={(e) => setView(e.target.value as ExamView)}
          >
            {examViews.filter((v) => scope.write || v !== "Question bank").map((v) => (
              <option key={v}>{v}</option>
            ))}
          </select>
          {view === "Schedule" && scope.write && (
            <Add
              label="Add exam"
              show={show}
              disabled={!scope.schools.length}
              content={
                <>
                  <Field name="title" label="Exam name or subject" />
                  <Field name="grade" label="Grade" type="number" max={12} />
                  <Field name="starts_at" label="Start date and time (EAT)" type="datetime-local" />
                  <Field name="duration" label="Duration in minutes" type="number" max={720} />
                  <Audience scope={scope} exam />
                  <Submit action="exam.schedule">Schedule exam</Submit>
                </>
              }
            />
          )}
        </>
      }
    >
      {view === "Schedule" ? (
        <Table
          title={view}
          rows={exams}
          open={(e) => {
            setSelected(e.id);
            setView("Distribution");
          }}
          empty="No exams scheduled for this selection."
          columns={[
            ["Examination", examName],
            ["Start", (e) => e.starts_at, startTime],
            ["Minutes", (e) => e.duration],
            ["Schools", (e) => sites(e).length],
            ["Questions", (e) => scope.write ? e.questions.length : "Restricted"],
            ["Readiness confirmed", (e) => sites(e).filter((s) => s.expected !== null).length],
            ["Results reported", (e) => sites(e).filter((s) => s.passed !== null).length],
          ]}
        />
      ) : !exam ? (
        <p className={`px-5 pb-5 ${subtitle}`}>
          No exams for this selection. Open Schedule to view or add exams.
        </p>
      ) : (
        <>
          <div className="flex flex-wrap items-end gap-3 px-5 pb-4">
            <label className="min-w-0 flex-1 basis-64 text-sm font-semibold text-[#425a73]">
              Examination
              <select
                className={`${control} mt-1.5`}
                value={exam.id}
                onChange={(e) => setSelected(Number(e.target.value))}
              >
                {exams.map((e) => (
                  <option key={e.id} value={e.id}>
                    {examName(e)} · {startTime(e)} · #{e.id}
                  </option>
                ))}
              </select>
            </label>
            {view === "Question bank" && scope.write && !locked && (
              <Add
                show={show}
                label="Add question"
                content={
                  <>
                    <p className={subtitle}>
                      {examName(exam)} · Questions stay in the Zone office.
                    </p>
                    <input type="hidden" name="id" value={exam.id} />
                    <input type="hidden" name="version" value={exam.version} />
                    <Field name="question" label="Question text" type="textarea" />
                    <Field name="marks" label="Marks" type="number" max={1000} />
                    <Submit action="exam.question">Add question</Submit>
                  </>
                }
              />
            )}
          </div>
          {view === "Question bank" ? (
            <>
              <p className={`px-5 pb-4 ${subtitle}`}>
                {num(exam.questions.reduce((n, q) => n + q.marks, 0))} marks ·{" "}
                {locked
                  ? "Locked after first packet receipt."
                  : "One bank for this schedule. Recording a packet locks the questions."}
              </p>
              <Table
                key={exam.id}
                title={view}
                rows={exam.questions}
                columns={[
                  [
                    "Question",
                    (q) => q.question,
                    (q) => <span className="whitespace-pre-wrap">{q.question}</span>,
                  ],
                  ["Marks", (q) => q.marks],
                ]}
                empty="No questions recorded in this bank."
              />
            </>
          ) : (
            <ExamSites
              key={`${view}-${exam.id}`}
              view={view}
              scope={scope}
              show={show}
              exam={exam}
              sites={sites(exam)}
            />
          )}
        </>
      )}
    </Panel>
  );
}

function Workspace({
  view,
  filters,
  directory,
  user,
  save,
  data,
}: Omit<Props, "data"> & { data: Data }) {
  const [dialog, show] = useState<DrawerState | null>(null);
  const byId = new Map(directory.map((s) => [s.id, s]));
  const school = filters.school === "All schools" ? "" : filters.school;
  const city = filters.city === "All cities" ? (byId.get(school)?.city ?? "") : filters.city;
  const matches: Scope["matches"] = (r) =>
    (!city || city === r.city) && (!school || r.school === null || school === r.school);
  const schools = directory.filter((s) => matches({ city: s.city, school: s.id }));
  const scope: Scope = {
    year: filters.year,
    school,
    city,
    schools,
    matches,
    cities: [...new Set(schools.map((s) => s.city))].sort(),
    write: ["admin", "officer"].includes(user.role),
    schoolName: (id) => byId.get(id)?.name ?? id,
  };
  const section = { scope, data, show };
  let content: ReactNode;
  switch (view) {
    case "Annual Education Plans":
      content = <Plans {...section} />;
      break;
    case "Announcements":
      content = <Notices {...section} />;
      break;
    case "Alerts & Interventions":
      content = <Interventions {...section} />;
      break;
    case "Textbook Distribution":
      content = <Textbooks {...section} />;
      break;
    case "Zone Examinations":
      content = <Exams {...section} />;
      break;
    default:
      return null;
  }
  return (
    <>
      {!schools.length && (
        <p className={`${card} p-4 ${subtitle}`}>No directory schools match these filters.</p>
      )}
      {content}
      {dialog && (
        <Drawer
          dialog={dialog}
          close={() => show(null)}
          save={save}
          year={filters.year}
          audit={data.audit}
        />
      )}
    </>
  );
}

export default function Workflows(props: Props) {
  const { data, filters, view, user } = props;
  const records = data;
  if (!records || !Array.isArray(records.audit))
    return (
      <p role="status" className={`${card} p-4 ${subtitle}`}>
        Loading workflow records…
      </p>
    );
  return (
    <Workspace
      key={JSON.stringify([view, user.id, user.role, filters.year, filters.city, filters.school])}
      {...props}
      data={records}
    />
  );
}
