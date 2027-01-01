import { useEffect, useRef, useState, type FormEvent } from "react";
import {
  Badge,
  Panel,
  Icon,
  FilterField,
  Modal,
  button,
  iconButton,
  card,
  select,
  subtitle,
  num,
  percent,
} from "./ui";
import {
  initialFilters,
  type Bounds,
  type Dashboard,
  type Row,
  type Filters,
  type User,
} from "./types";
import { api, errorText, SessionGate, type Account } from "./Session";
import Analytics from "./Analytics";
import Connections from "./Connections";
import Workflows, { type WorkflowData } from "./Workflows";
import OnlineExams, { type OnlineExamData } from "./OnlineExams";
import { Metrics, Exports, DirectoryTable } from "./Reports";

const navigation = [
  [
    "OVERVIEW",
    [
      ["Executive Dashboard", "grid"],
      ["City Education Offices", "city"],
      ["School Directory", "school"],
    ],
  ],
  [
    "EDUCATION MONITORING",
    [
      ["Student Analytics", "users"],
      ["Teachers & Staff", "teacher"],
      ["Attendance Monitoring", "attendance"],
      ["Academic Performance", "chart"],
      ["Zone Examinations", "file"],
    ],
  ],
  [
    "OPERATIONS",
    [
      ["Textbook Distribution", "book"],
      ["Infrastructure & Resources", "layers"],
      ["Annual Education Plans", "target"],
      ["Rankings & Comparisons", "trophy"],
    ],
  ],
  [
    "MANAGEMENT",
    [
      ["Alerts & Interventions", "alert"],
      ["Announcements", "megaphone"],
      ["Reports & Exports", "export"],
      ["Administration & Settings", "settings"],
    ],
  ],
] as const;
const allViews = navigation.flatMap(([, items]) => [...items]);
const kpiRoutes = [
  "City Education Offices",
  "School Directory",
  "Student Analytics",
  "Teachers & Staff",
  "Teachers & Staff",
  "Attendance Monitoring",
  "Academic Performance",
  "Teachers & Staff",
];
const messages: Record<string, string[]> = {
  English: [
    "Executive Dashboard",
    "Export report",
    "Education Management & Decision Support Platform",
  ],
  "Afaan Oromoo": ["Gabatee Hoggansaa", "Gabaasa buusi", "Sirna Bulchiinsaa fi Murtii Barnootaa"],
  Amharic: ["የአመራር ዳሽቦርድ", "ሪፖርት አውርድ", "የትምህርት አስተዳደር እና ውሳኔ ድጋፍ መድረክ"],
};

const workflowViews = [
  "Annual Education Plans",
  "Announcements",
  "Zone Examinations",
  "Textbook Distribution",
  "Alerts & Interventions",
];
const settings = "Administration & Settings";
const overview = "Executive Dashboard";
const pagePaths: Record<string, string> = {
  [overview]: "/",
  "City Education Offices": "/cities",
  "School Directory": "/schools",
  "Student Analytics": "/students",
  "Teachers & Staff": "/staff",
  "Attendance Monitoring": "/attendance",
  "Academic Performance": "/performance",
  "Zone Examinations": "/examinations",
  "Textbook Distribution": "/textbooks",
  "Infrastructure & Resources": "/infrastructure",
  "Annual Education Plans": "/plans",
  "Rankings & Comparisons": "/rankings",
  "Alerts & Interventions": "/alerts",
  Announcements: "/announcements",
  "Reports & Exports": "/reports",
  [settings]: "/settings",
  "City profile": "/city-profile",
  "School profile": "/school-profile",
};
const viewsByPath = Object.fromEntries(
  Object.entries(pagePaths).map(([name, path]) => [path, name]),
) as Record<string, string>;

function currentPath() {
  return window.location.pathname.replace(/\/+$/, "") || "/";
}

function readPageRoute() {
  const params = new URLSearchParams(window.location.search);
  return {
    view: viewsByPath[currentPath()] ?? overview,
    city: params.get("city") || "",
    school: params.get("school") || "",
  };
}

function pageUrl(view: string, filters: Filters) {
  const path = pagePaths[view] ?? "/";
  const params = new URLSearchParams();
  if ((view === "City profile" || view === "School profile") && filters.city !== "All cities") {
    params.set("city", filters.city);
  }
  if (view === "School profile" && filters.school !== "All schools") {
    params.set("school", filters.school);
  }
  const query = params.toString();
  return query ? `${path}?${query}` : path;
}

const defaults: Bounds = { pass: 90, attendance: 95, amber: 5 };
const labels = {
  year: "Academic year",
  semester: "Semester",
  city: "City",
  school: "School",
  level: "School level",
  gender: "Gender",
  start: "From date",
  end: "Through date",
};

export default function App() {
  return <SessionGate>{(account) => <Office key={account.user.id} {...account} />}</SessionGate>;
}

function Office({ demo, user, logout, updateUser }: Account) {
  const startRoute = readPageRoute();
  const [view, setView] = useState(startRoute.view);
  const [collapsed, setCollapsed] = useState(false);
  const [mobileNav, setMobileNav] = useState(false);
  const [popup, setPopup] = useState("");
  const [query, setQuery] = useState("");
  const [selection, setSelection] = useState(() => ({
    ...initialFilters,
    ...(startRoute.city ? { city: startRoute.city } : {}),
    ...(startRoute.school ? { school: startRoute.school } : {}),
  }));
  const shownView = useRef(startRoute.view);
  const [data, setData] = useState<Dashboard>();
  const [loading, setLoading] = useState(true);
  const [problem, setProblem] = useState("");
  const [message, setMessage] = useState("");
  const [revision, reload] = useState(0);
  const [records, setRecords] = useState<WorkflowData | null>(null);
  const [onlineExams, setOnlineExams] = useState<OnlineExamData | null>(null);
  const [workflowError, setWorkflowError] = useState("");
  const [compareId, setCompare] = useState("");
  const workflow = workflowViews.includes(view);
  useEffect(() => {
    const controller = new AbortController();
    setLoading(true);
    setProblem("");
    api<Dashboard>("dashboard?" + new URLSearchParams(selection), undefined, controller.signal)
      .then((result) => {
        if (!controller.signal.aborted) setData(result);
      })
      .catch((e) => {
        if (!controller.signal.aborted) setProblem(errorText(e));
      })
      .finally(() => {
        if (!controller.signal.aborted) setLoading(false);
      });
    return () => controller.abort();
  }, [selection, revision]);
  useEffect(() => {
    if (!workflow) return;
    const controller = new AbortController();
    setWorkflowError("");
    setRecords(null);
    api<WorkflowData>("workflows", undefined, controller.signal)
      .then((result) => {
        if (!controller.signal.aborted) setRecords(result);
      })
      .catch((e) => {
        if (!controller.signal.aborted) setWorkflowError(errorText(e));
      });
    return () => controller.abort();
  }, [workflow, view, revision]);
  useEffect(() => {
    if (view !== "Zone Examinations") return;
    const controller = new AbortController();
    api<OnlineExamData>("online-exams", undefined, controller.signal)
      .then((result) => {
        if (!controller.signal.aborted) setOnlineExams(result);
      })
      .catch((e) => {
        if (!controller.signal.aborted) setWorkflowError(errorText(e));
      });
    return () => controller.abort();
  }, [view, revision]);
  useEffect(() => {
    const shortcut = (e: KeyboardEvent) => {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === "k") {
        e.preventDefault();
        if (!document.querySelector("dialog[open]")) setPopup("search");
      }
    };
    window.addEventListener("keydown", shortcut);
    return () => window.removeEventListener("keydown", shortcut);
  }, []);
  useEffect(() => {
    if (!message) return;
    const id = setTimeout(() => setMessage(""), 6000);
    return () => clearTimeout(id);
  }, [message]);
  useEffect(() => {
    const restore = () => {
      const route = readPageRoute();
      shownView.current = route.view;
      setView(route.view);
      setSelection((current) => ({
        ...current,
        ...(route.city ? { city: route.city } : {}),
        ...(route.school ? { school: route.school } : {}),
      }));
    };
    window.addEventListener("popstate", restore);
    return () => window.removeEventListener("popstate", restore);
  }, []);
  useEffect(() => {
    const next = pageUrl(view, selection);
    const current = currentPath() + window.location.search;
    document.title =
      view === overview
        ? "East Oromia Zone · Education Office"
        : `${view} · East Oromia Zone`;
    if (current === next) {
      shownView.current = view;
      return;
    }
    const known = viewsByPath[currentPath()] !== undefined;
    if (!known || shownView.current === view) {
      window.history.replaceState({ view }, "", next);
    } else {
      window.history.pushState({ view }, "", next);
    }
    shownView.current = view;
  }, [view, selection]);
  function navigate(next: string) {
    setView(next);
    setMobileNav(false);
    setPopup("");
    setQuery("");
    window.scrollTo(0, 0);
  }
  function reset() {
    setSelection(initialFilters);
    setPopup("");
    if (view.endsWith("profile")) navigate(overview);
  }
  async function action(task: () => Promise<void>, success = "") {
    try {
      await task();
      setPopup("");
      setMessage(success);
    } catch (e) {
      setMessage(errorText(e));
    }
  }
  if (!data)
    return (
      <main className="mx-auto mt-20 max-w-lg p-5">
        <section className={`${card} space-y-4 p-6`}>
          <h1 className="text-xl font-bold">East Oromia Zone Education Office</h1>
          {problem ? (
            <>
              <p role="alert">{problem}</p>
              <button className={button} onClick={() => reload((r) => r + 1)}>
                Retry
              </button>{" "}
              <button className={button} onClick={() => void action(logout)}>
                Sign out
              </button>
            </>
          ) : (
            <p role="status">Loading city reports…</p>
          )}
        </section>
      </main>
    );

  const filters = { ...selection, year: selection.year || data.year };
  const { directory, coverage } = data;
  const schoolCount = coverage.expected;
  const dateLabel = coverage.asOf ?? "No reports";
  const bounds = user.preferences.bounds ?? defaults;
  const language = user.preferences.language ?? "English";
  const initials = user.name
    .split(" ")
    .slice(0, 2)
    .map((part) => part[0])
    .join("")
    .toUpperCase();
  const text = messages[language];
  const title =
    view === overview
      ? text[0]
      : view === "City profile"
        ? filters.city
        : view === "School profile"
          ? (directory.find((s) => s.id === filters.school)?.name ?? filters.school)
          : view;
  const activeFilters = (Object.keys(filters) as (keyof Filters)[]).filter(
    (k) => k !== "year" && filters[k] !== initialFilters[k],
  ).length;
  function apply(next: Filters) {
    if (view === "School profile" && next.school === "All schools")
      navigate(next.city === "All cities" ? "School Directory" : "City profile");
    if (view === "City profile" && next.city === "All cities") navigate("City Education Offices");
    setSelection(next);
  }
  function setFilter(key: keyof Filters, value: string) {
    const next = { ...filters, [key]: value };
    if (key === "city" || key === "level") next.school = "All schools";
    if (key === "year") {
      next.start = "";
      next.end = "";
    }
    if (key === "school" && value !== "All schools")
      next.city = directory.find((s) => s.id === value)!.city;
    apply(next);
  }
  function cityProfile(city: string) {
    setSelection({ ...filters, city, school: "All schools" });
    navigate("City profile");
  }
  function schoolProfile(city: string, school: string) {
    setSelection({ ...filters, city, school, level: "All levels" });
    navigate("School profile");
  }
  function field(key: keyof Filters) {
    if (key === "school")
      return (
        <label key={key} className="block min-w-0 text-sm font-semibold text-[#425a73]">
          School
          <select
            className={`${select} mt-1.5`}
            value={filters.school}
            onChange={(e) => setFilter("school", e.target.value)}
          >
            <option>All schools</option>
            {directory
              .filter(
                (s) =>
                  (filters.city === "All cities" || filters.city === s.city) &&
                  (filters.level === "All levels" || filters.level === s.level),
              )
              .map((s) => (
                <option key={s.id} value={s.id}>
                  {s.name} · {s.city} ({s.id})
                </option>
              ))}
          </select>
        </label>
      );
    return (
      <FilterField
        key={key}
        label={labels[key]}
        options={data!.options[key]}
        value={filters[key]}
        onChange={(v) => setFilter(key, v)}
      />
    );
  }
  function preferences(options: { language?: string; bounds?: Bounds }) {
    void action(
      async () => updateUser(await api<User>("preferences", { language, bounds, ...options })),
      "Preferences saved",
    );
  }
  function importReport(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const file = new FormData(e.currentTarget).get("batch") as File;
    void action(async () => {
      if (file.size > 4194304) throw Error("Select a JSON file up to 4 MB.");
      const batch = JSON.parse(await file.text());
      await api("import", batch);
      setSelection({ ...initialFilters, year: batch.year, city: batch.city.name });
      navigate("City Education Offices");
    }, "City report imported");
  }

  const alerts = data.cities
    .flatMap((r) => {
      const items: string[] = [];
      if (r.attendance !== null && r.attendance < bounds.attendance - bounds.amber)
        items.push(`${percent(r.attendance)} attendance`);
      if (r.pass !== null && r.pass < bounds.pass - bounds.amber)
        items.push(`${percent(r.pass)} pass rate`);
      if (r.gap !== null && r.gap > 0) items.push(`${num(r.gap)} teaching vacancies`);
      if (r.books !== null && r.distributed !== null && r.books > r.distributed)
        items.push(`${num(r.books - r.distributed)} books outstanding`);
      if (r.students === null && filters.gender === "All genders")
        items.push("Missing enrollment report");
      const id = [
        filters.year,
        filters.semester,
        filters.school,
        filters.level,
        coverage.asOf,
        r.id,
        r.attendance,
        r.pass,
        r.gap,
        r.books,
        r.distributed,
      ].join("|");
      return items.length ? [{ r, id, items, ack: user.ack.includes(id) }] : [];
    })
    .sort((a, b) => Number(a.ack) - Number(b.ack) || b.items.length - a.items.length);
  const openAlerts = alerts.filter((a) => !a.ack).length;
  const alertPanel = (
    <div className="max-h-96 divide-y divide-slate-100 overflow-y-auto">
      {!alerts.length && <p className={subtitle}>No priority alerts for this selection.</p>}
      {alerts.map(({ r, id, items, ack }) => (
        <div key={id} className="flex flex-wrap items-center gap-3 py-3">
          <span className="grid size-9 place-items-center rounded-lg bg-amber-50 text-amber-800">
            <Icon name="alert" />
          </span>
          <div className="min-w-36 flex-1">
            <button
              className="text-sm font-semibold text-[#1559a4] hover:underline"
              onClick={() => cityProfile(r.name)}
            >
              {r.name}
            </button>
            <p className={subtitle}>{items.join(" · ")}</p>
          </div>
          {ack ? (
            <Badge label="Acknowledged" tone="green" />
          ) : (
            <button
              className={button}
              onClick={() =>
                void action(
                  async () => updateUser(await api<User>("acknowledge", { alert: id })),
                  "Alert acknowledged",
                )
              }
            >
              Acknowledge
            </button>
          )}
        </div>
      ))}
    </div>
  );

  const onDetail = (r: Row) => (r.city ? schoolProfile(r.city, r.id) : cityProfile(r.name));
  const reportProps = { data, filters, demo };
  const tableProps = { ...reportProps, onDetail, bounds };
  const accountPanel = (
    <Panel
      title={user.name}
      icon="users"
      description={`Zone ${user.role} · ${demo ? "Sample workspace" : "Zone Education Office"}`}
    >
      <div className="flex flex-wrap gap-2">
        <button className={button} onClick={() => setPopup("benchmarks")}>
          Performance benchmarks
        </button>
        <button className={button} onClick={() => setPopup("language")}>
          Language
        </button>
        <button className={button} onClick={() => void action(logout)}>
          Sign out
        </button>
      </div>
    </Panel>
  );
  const onboarding = (
    <Panel
      title="City reporting"
      description={`${num(directory.length)} registered schools · ${num(data.options.city.length - 1)} cities`}
      icon="city"
    >
      {demo ? (
        <p className={subtitle}>Imports are disabled in the sample workspace.</p>
      ) : user.role !== "admin" ? (
        <p className={subtitle}>Ask a Zone administrator to set up city reporting.</p>
      ) : (
        <form className="space-y-3" onSubmit={importReport}>
          <p className={subtitle}>
            Manual imports are disabled for registered cities. Manage city connections in
            Administration &amp; Settings.
          </p>
          <p className={subtitle}>
            Choose one approved version 1 city report. Only school aggregates are permitted.
            Matching school and date entries will be replaced.
          </p>
          <input
            className={`${select} py-2`}
            type="file"
            name="batch"
            aria-label="City snapshot JSON"
            accept=".json,application/json"
            required
          />
          <label className="block text-sm">
            <input type="checkbox" required /> I have verified this report and any corrections.
          </label>
          <button className={button}>
            <Icon name="file" />
            Import report
          </button>
        </form>
      )}
    </Panel>
  );
  const match = (s: string) => s.toLowerCase().includes(query.trim().toLowerCase());
  const results = [
    ...allViews.map(([name]) => ({ name, go: () => navigate(name) })),
    ...data.options.city
      .slice(1)
      .map((city) => ({ name: `City · ${city}`, go: () => cityProfile(city) })),
    ...directory.map((s) => ({
      name: `${s.name} · ${s.city} (${s.id})`,
      go: () => schoolProfile(s.city, s.id),
    })),
  ]
    .filter((r) => match(r.name))
    .slice(0, 35);
  const close = () => setPopup("");
  return (
    <div className="min-h-screen">
      {mobileNav && (
        <button
          aria-label="Close navigation"
          className="fixed inset-0 z-30 bg-[#102a43]/55 lg:hidden"
          onClick={() => setMobileNav(false)}
        />
      )}
      <aside
        aria-label="Main navigation"
        className={`fixed inset-y-0 left-0 z-40 flex flex-col bg-[#102a43] text-white ${collapsed ? "lg:w-[74px]" : "lg:w-[244px]"} ${mobileNav ? "translate-x-0" : "-translate-x-full lg:translate-x-0"} w-[244px]`}
      >
        <div
          className={`flex h-[72px] shrink-0 items-center gap-2.5 border-b border-[#2a435b] ${collapsed ? "lg:justify-center lg:px-0" : ""} px-4`}
        >
          <span className="grid size-10 shrink-0 place-items-center rounded-[10px] bg-[#059669] text-white">
            <Icon name="logo" size={23} />
          </span>
          <div className={collapsed ? "lg:hidden" : ""}>
            <div className="text-[16px] leading-5 font-bold tracking-[-.025em]">
              East Oromia Zone
            </div>
            <div className="mt-0.5 text-sm text-[#bed0e2]">Education Office</div>
          </div>
        </div>
        <nav className="flex-1 overflow-y-auto px-3 py-3 [scrollbar-width:thin] [scrollbar-color:#49627a_transparent]">
          {navigation.map(([label, items]) => (
            <div key={label} className="mb-2.5">
              <div
                className={`px-2 pt-1 pb-1.5 text-xs font-semibold tracking-[.09em] text-[#a8bfd4] ${collapsed ? "lg:hidden" : ""}`}
              >
                {label}
              </div>
              {items.map(([name, icon]) => (
                <button
                  key={name}
                  title={name}
                  aria-current={view === name ? "page" : undefined}
                  aria-label={name}
                  onClick={() => navigate(name)}
                  className={`relative mb-0.5 flex min-h-11 w-full items-center gap-2.5 rounded-lg px-2.5 text-left text-sm font-medium tracking-[-.022em] ${collapsed ? "lg:justify-center lg:px-0" : ""} ${view === name ? "bg-[#075b50] text-[#f4fffb] before:absolute before:inset-y-2 before:left-0 before:w-[3px] before:rounded-r before:bg-[#54e3ab]" : "text-[#d1deeb] hover:bg-[#213e57]"}`}
                >
                  <Icon
                    name={icon}
                    size={17}
                    className={view === name ? "text-[#83f0c8]" : "text-[#a9c1d7]"}
                  />
                  <span className={collapsed ? "lg:hidden" : ""}>{name}</span>
                  {name === "Alerts & Interventions" && openAlerts > 0 && (
                    <span
                      className={`ml-auto rounded bg-[#793c44] px-1.5 py-0.5 text-xs font-bold text-white ${collapsed ? "lg:hidden" : ""}`}
                    >
                      {openAlerts}
                    </span>
                  )}
                </button>
              ))}
            </div>
          ))}
        </nav>
        <button
          aria-label={collapsed ? "Expand navigation" : "Collapse navigation"}
          onClick={() => {
            if (mobileNav) setMobileNav(false);
            else setCollapsed(!collapsed);
          }}
          className={`flex min-h-[55px] shrink-0 items-center gap-2.5 border-t border-[#2a435b] px-5 text-sm text-[#d1deeb] hover:bg-[#213e57] ${collapsed ? "lg:justify-center lg:px-0" : ""}`}
        >
          <Icon name="collapse" size={17} />
          <span className={collapsed ? "lg:hidden" : ""}>Collapse sidebar</span>
        </button>
      </aside>
      <div className={collapsed ? "lg:pl-[74px]" : "lg:pl-[244px]"}>
        <header className="sticky top-0 z-20 flex min-h-[65px] items-center justify-between gap-2 border-b border-[#dce5ef] bg-white px-3 sm:px-6">
          <div className="flex min-w-0 items-center gap-2">
            <button
              className={`${iconButton} lg:hidden`}
              aria-label="Open navigation"
              aria-expanded={mobileNav}
              onClick={() => setMobileNav(true)}
            >
              <Icon name="collapse" />
            </button>
            <div aria-label="Breadcrumb" className="flex min-w-0 items-center gap-2 text-sm">
              <button
                className="hidden min-h-11 shrink-0 items-center text-[#52677d] hover:text-[#075b50] sm:flex"
                onClick={() => navigate("Executive Dashboard")}
              >
                Overview
              </button>
              <Icon name="right" size={13} className="hidden text-[#52677d] sm:block" />
              <span className="truncate font-semibold">
                {view === "Executive Dashboard" ? "Executive Dashboard" : title}
              </span>
            </div>
          </div>
          <div className="flex shrink-0 items-center gap-1 sm:gap-2">
            <button
              className={`${iconButton} md:w-auto md:gap-2 md:border md:border-[#e0e8f0] md:bg-[#f7f9fc] md:px-3`}
              aria-label="Global search"
              onClick={() => setPopup("search")}
            >
              <Icon name="search" size={17} />
              <span className="hidden text-sm text-[#52677d] md:block xl:min-w-[104px] xl:text-left">
                Search directory…
              </span>
              <kbd className="hidden rounded border border-[#dce5ef] bg-white px-1.5 py-0.5 font-sans text-xs text-[#52677d] xl:block">
                Ctrl K
              </kbd>
            </button>
            <button
              className={`${iconButton} sm:w-auto sm:gap-1.5 sm:px-2`}
              aria-label={`Language: ${language}`}
              onClick={() => setPopup("language")}
            >
              <Icon name="globe" size={17} />
              <span className="hidden text-sm font-medium sm:block">{language}</span>
              <Icon name="down" size={13} className="hidden sm:block" />
            </button>
            <button
              className={iconButton}
              aria-label={`Notifications, ${openAlerts} open alerts`}
              onClick={() => setPopup("notifications")}
            >
              <Icon name="bell" size={19} />
              {openAlerts > 0 && (
                <span className="absolute top-2 right-2 size-2.5 rounded-full border-2 border-white bg-[#d85050]" />
              )}
            </button>
            <div className="ml-1 border-l border-[#e4ebf3] pl-1 sm:pl-3">
              <button
                className="flex min-h-11 items-center gap-2 rounded-lg px-1 text-left hover:bg-slate-100"
                aria-label={`${user.name} profile`}
                onClick={() => setPopup("profile")}
              >
                <span className="grid size-8 shrink-0 place-items-center rounded-full bg-[#e0f1ed] text-xs font-bold text-[#08634f]">
                  {initials}
                </span>
                <span className="hidden leading-tight xl:block">
                  <strong className="block text-sm">{user.name}</strong>
                  <span className="block text-sm text-[#52677d]">Zone {user.role}</span>
                </span>
                <Icon name="down" size={13} className="hidden text-[#52677d] xl:block" />
              </button>
            </div>
          </div>
        </header>
        <main className="mx-auto max-w-[1700px] space-y-4 px-3 pt-4 pb-7 sm:px-6 sm:pt-5">
          <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
            <div className="min-w-0">
              {(view === "City profile" || view === "School profile") && (
                <div className="flex flex-wrap items-center gap-2 text-sm">
                  <button
                    className="min-h-11 text-[#1559a4] hover:underline"
                    onClick={() => {
                      setFilter("city", "All cities");
                      navigate("Executive Dashboard");
                    }}
                  >
                    East Oromia Zone
                  </button>
                  <Icon name="right" size={13} />
                  {view === "School profile" ? (
                    <button
                      className="min-h-11 text-[#1559a4] hover:underline"
                      onClick={() => cityProfile(filters.city)}
                    >
                      {filters.city}
                    </button>
                  ) : (
                    <span>{filters.city}</span>
                  )}
                  {view === "School profile" && <Icon name="right" size={13} />}
                </div>
              )}
              <h1
                lang={language === "Amharic" ? "am" : language === "Afaan Oromoo" ? "om" : "en"}
                className="text-[26px] leading-tight font-bold tracking-[-.04em] sm:text-[30px]"
              >
                {title}
              </h1>
              <p className={`mt-1.5 ${subtitle}`}>
                {view === "Executive Dashboard"
                  ? text[2]
                  : view === "School profile"
                    ? `${filters.city} · East Oromia Zone · School profile`
                    : view === "City profile"
                      ? `East Oromia Zone · ${schoolCount} schools`
                      : `East Oromia Zone Education Office · ${filters.year || "Awaiting first report"}`}
              </p>
            </div>
            <div className="flex flex-wrap items-center gap-2.5">
              <div
                className="flex items-center gap-1.5 rounded-lg border border-[#d5e9e2] bg-[#edf8f4] px-2.5 py-2 text-sm font-medium text-[#11634f]"
                title="Newest matching reporting date"
              >
                <span className="size-2 rounded-full bg-[#059669]" />
                {demo ? "Sample data" : "City reports"}{" "}
                <span className="text-[#416b60]">· {dateLabel}</span>
              </div>
              <button
                className="inline-flex min-h-11 items-center gap-2 rounded-lg bg-[#047653] px-3.5 text-sm font-semibold text-white shadow-sm hover:bg-[#05674b]"
                onClick={() => setPopup("export")}
              >
                <Icon name="export" size={17} />
                {text[1]}
                <Icon name="down" size={14} />
              </button>
            </div>
          </div>
          <section
            aria-label="Dashboard filters"
            className={`${card} grid grid-cols-2 items-end gap-2.5 p-3 md:grid-cols-[repeat(4,minmax(0,1fr))_auto] xl:grid-cols-[repeat(5,minmax(0,1fr))_auto] xl:gap-3`}
          >
            {(["year", "semester", "city", "school"] as const).map(field)}
            <div className="hidden xl:block">{field("level")}</div>
            <button className={`${button} border-[#cbd9e7]`} onClick={() => setPopup("filters")}>
              <Icon name="filter" size={16} />
              More filters
              {activeFilters > 0 && (
                <span className="rounded bg-emerald-100 px-1.5 text-xs text-emerald-900">
                  {activeFilters}
                </span>
              )}
            </button>
          </section>
          {message && !popup && (
            <p role="status" className={`${card} p-3 text-sm`}>
              {message}
            </p>
          )}
          {problem ? (
            <div role="alert" className={`${card} p-4`}>
              {problem}{" "}
              <button className={button} onClick={reset}>
                Reset filters
              </button>{" "}
              <button className={button} onClick={() => reload((r) => r + 1)}>
                Retry
              </button>
            </div>
          ) : loading ? (
            <div role="status" className={`${card} p-6`}>
              Updating reports…
            </div>
          ) : view === settings ? (
            <>
              {accountPanel}
              {user.role === "admin" && <Connections demo={demo} />}
              {onboarding}
            </>
          ) : !data.year ? (
            <>
              {onboarding}
              {accountPanel}
            </>
          ) : (
            <>
              {(activeFilters > 0 || coverage.reported !== coverage.expected) && (
                <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-950">
                  <span>
                    {num(coverage.reported)} of {num(coverage.expected)} schools reported ·{" "}
                    {filters.gender !== "All genders"
                      ? `${filters.gender} enrollment only`
                      : "Totals reflect available reports"}
                    {filters.start && ` · From ${filters.start}`}
                    {filters.end && ` · Through ${filters.end}`}
                  </span>
                  <button className="min-h-9 font-semibold underline" onClick={reset}>
                    Reset filters
                  </button>
                </div>
              )}
              {!workflow && view !== "Reports & Exports" && (
                <Metrics
                  data={data}
                  bounds={bounds}
                  view={view}
                  onOpen={(i) => navigate(kpiRoutes[i])}
                />
              )}
              {workflow && (
                <>
                  <p className={subtitle}>
                    Office records · Scoped by academic year, city and school. Other filters apply
                    only to reporting metrics.
                  </p>
                  {workflowError ? (
                    <p role="alert">
                      {workflowError}{" "}
                      <button className={button} onClick={() => reload((r) => r + 1)}>
                        Retry
                      </button>
                    </p>
                  ) : (
                    <>
                      {view === "Zone Examinations" && onlineExams && (
                        <OnlineExams
                          data={onlineExams}
                          directory={directory}
                          year={filters.year}
                          city={filters.city}
                          school={filters.school}
                          write={user.role !== "viewer"}
                          save={async (input) =>
                            setOnlineExams(await api<OnlineExamData>("online-exams", input))
                          }
                        />
                      )}
                      <Workflows
                        view={view}
                        data={records}
                        user={user}
                        directory={directory}
                        filters={filters}
                        save={async (input) =>
                          setRecords(await api<WorkflowData>("workflows", input))
                        }
                      />
                    </>
                  )}
                </>
              )}
              {view === "Reports & Exports" && (
                <Panel
                  title="Export education reports"
                  description="Current reporting selection"
                  icon="export"
                >
                  <Exports {...reportProps} />
                </Panel>
              )}
              {view.endsWith("profile") && (
                <button
                  className={button}
                  onClick={() => {
                    setCompare(
                      view === "School profile" ? filters.school : (data.cities[0]?.id ?? ""),
                    );
                    setSelection({ ...filters, city: "All cities", school: "All schools" });
                    navigate("Rankings & Comparisons");
                  }}
                >
                  <Icon name="chart" />
                  Compare {view === "School profile" ? "schools" : "cities"}
                </button>
              )}
              <Analytics
                view={view}
                data={data}
                filters={filters}
                bounds={bounds}
                onDetail={onDetail}
                onCity={(city) => setFilter("city", city)}
                compareId={compareId}
                onBenchmarks={() => setPopup("benchmarks")}
                alerts={alertPanel}
                cityTable={<DirectoryTable {...tableProps} schools={false} />}
                schoolTable={<DirectoryTable {...tableProps} schools />}
              />
            </>
          )}
          <footer className="flex flex-wrap justify-between gap-2 border-t border-[#dce5ef] py-3 text-sm text-[#52677d]">
            <span>East Oromia Zone Education Office</span>
            <span>
              {demo ? "Local sample workspace" : "Approved city snapshots"} · {coverage.reported}/
              {coverage.expected} schools reported
            </span>
          </footer>
        </main>
      </div>
      {popup && (
        <Modal
          title={
            (
              {
                profile: "Your account",
                benchmarks: "Performance benchmarks",
                notifications: "Priority alerts",
                language: "Language",
                search: "Search the Zone",
                filters: "More filters",
                export: "Export report",
              } as Record<string, string>
            )[popup]
          }
          onClose={close}
          drawer={popup === "notifications"}
        >
          {message && (
            <p role="status" className="mb-3 text-sm">
              {message}
            </p>
          )}
          {popup === "profile" && accountPanel}
          {popup === "notifications" && (
            <>
              {alertPanel}
              <button
                className={`${button} mt-4`}
                onClick={() => navigate("Alerts & Interventions")}
              >
                Manage interventions <Icon name="arrow" />
              </button>
            </>
          )}
          {popup === "language" && (
            <>
              <p className={`${subtitle} mb-3`}>
                Language for the executive heading and export action. Report labels remain in
                English.
              </p>
              <div className="flex flex-wrap gap-2">
                {Object.keys(messages).map((l) => (
                  <button className={button} key={l} onClick={() => preferences({ language: l })}>
                    {language === l && <Icon name="check" />}
                    {l}
                  </button>
                ))}
              </div>
            </>
          )}
          {popup === "export" &&
            (loading || problem ? (
              <p>Wait for a valid reporting selection.</p>
            ) : (
              <Exports {...reportProps} />
            ))}
          {popup === "filters" && (
            <form
              className="grid gap-4 sm:grid-cols-2"
              onSubmit={(e) => {
                e.preventDefault();
                const form = new FormData(e.currentTarget);
                const start = String(form.get("start")),
                  end = String(form.get("end"));
                if (end && start > end) {
                  setMessage("The end date must be on or after the start date.");
                  return;
                }
                apply({ ...filters, start, end });
                close();
              }}
            >
              {field("level")}
              {field("gender")}
              {(["start", "end"] as const).map((k) => (
                <label key={k} className="text-sm font-semibold">
                  {labels[k]}
                  <input
                    name={k}
                    type="date"
                    defaultValue={filters[k]}
                    className={`${select} mt-1.5`}
                  />
                </label>
              ))}
              <button className={button} type="button" onClick={reset}>
                Reset all
              </button>
              <button className={button}>Apply dates & close</button>
            </form>
          )}
          {popup === "benchmarks" && (
            <form
              className="space-y-4"
              onSubmit={(e) => {
                e.preventDefault();
                const form = new FormData(e.currentTarget);
                preferences({
                  bounds: {
                    pass: Number(form.get("pass")),
                    attendance: Number(form.get("attendance")),
                    amber: Number(form.get("amber")),
                  },
                });
              }}
            >
              <p className={subtitle}>
                These thresholds affect your status labels and priority alerts only.
              </p>
              {(["attendance", "pass", "amber"] as const).map((key) => (
                <label className="block text-sm font-semibold" key={key}>
                  {key === "amber"
                    ? "Watch tolerance (percentage points)"
                    : key === "pass"
                      ? "Exam pass target (%)"
                      : "Attendance target (%)"}
                  <input
                    className={`${select} mt-1.5`}
                    name={key}
                    defaultValue={bounds[key]}
                    required
                    type="number"
                    min={key === "amber" ? 0 : 1}
                    max={100}
                  />
                </label>
              ))}
              <button className={button}>Save benchmarks</button>
            </form>
          )}
          {popup === "search" && (
            <>
              <input
                autoFocus
                className={select}
                aria-label="Search pages, cities or schools"
                placeholder="Page, city, school or ID…"
                value={query}
                onChange={(e) => setQuery(e.target.value)}
              />
              <div className="mt-3 max-h-[52vh] divide-y divide-slate-100 overflow-y-auto">
                {!results.length && <p className={subtitle}>No matches.</p>}
                {results.map((r) => (
                  <button
                    key={r.name}
                    className="block min-h-11 w-full rounded px-2 text-left text-sm hover:bg-slate-50"
                    onClick={r.go}
                  >
                    {r.name}
                  </button>
                ))}
              </div>
            </>
          )}
        </Modal>
      )}
    </div>
  );
}
