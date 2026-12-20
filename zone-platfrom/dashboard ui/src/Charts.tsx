import { useId, useMemo, useState } from "react";
import { Head, Icon, card, iconButton, select, subtitle } from "./ui";

type City = { name: string; pass: number | null; gap: number | null };
type Period = { label: string; students: number | null; attendance: number | null };
type Point = [number, number];

const mapOutline =
  "M57 123 73 105 94 105 103 89 126 91 141 70 169 76 184 67 212 81 227 64 245 70 255 55 280 61 297 41 322 51 336 44 349 54 373 46 389 59 414 58 419 70 444 75 453 92 447 108 475 120 471 138 448 145 443 166 414 160 402 181 370 178 359 191 338 178 325 190 309 177 285 186 268 172 245 180 224 165 201 174 186 160 166 167 148 154 123 165 110 153 84 154 86 140 63 138Z";
// Reserve the six labelled positions by name, independent of the server's sort order.
const landmarks = ["Bishoftu", "Adama", "Mojo", "Meki", "Boset", "Fentale"];
const sites: Point[] = [
  [111, 111],
  [232, 120],
  [199, 127],
  [250, 151],
  [352, 111],
  [430, 90],
  [164, 111],
  [208, 152],
  [137, 131],
  [268, 120],
  [282, 152],
  [250, 173],
  [182, 157],
  [138, 89],
  [157, 150],
  [380, 104],
  [325, 120],
  [306, 157],
  [222, 143],
  [339, 158],
  [117, 145],
  [178, 92],
  [201, 96],
  [125, 111],
  [265, 88],
  [239, 84],
  [157, 89],
  [308, 85],
  [351, 74],
  [396, 76],
  [461, 132],
  [434, 146],
  [375, 158],
  [402, 119],
  [292, 125],
  [302, 65],
  [339, 53],
];
const colors = ["#026b52", "#109475", "#54bb9b", "#a7dcca", "#edbc76", "#c5d0d9"];

function region(site: Point, locations: Point[]) {
  let poly: Point[] = [
    [42, 37],
    [483, 37],
    [483, 198],
    [42, 198],
  ];
  for (const other of locations) {
    if (site === other || !poly.length) continue;
    const distance = ([x, y]: Point) =>
      2 * x * (other[0] - site[0]) +
      2 * y * (other[1] - site[1]) +
      site[0] ** 2 +
      site[1] ** 2 -
      other[0] ** 2 -
      other[1] ** 2;
    poly = poly.flatMap((p, i) => {
      const q = poly[(i + 1) % poly.length],
        a = distance(p),
        b = distance(q),
        out: Point[] = [];
      if (a <= 0) out.push(p);
      if (a <= 0 !== b <= 0)
        out.push([p[0] + ((q[0] - p[0]) * a) / (a - b), p[1] + ((q[1] - p[1]) * a) / (a - b)]);
      return out;
    });
  }
  return poly.map((p) => p.join(",")).join(" ");
}

function layout(cities: City[]) {
  const slots = new Map<number, City>();
  const unplaced: City[] = [];
  for (const city of cities) {
    const slot = landmarks.findIndex(
      (name) => name.toLowerCase() === city.name.trim().toLowerCase(),
    );
    if (slot < 0 || slots.has(slot)) unplaced.push(city);
    else slots.set(slot, city);
  }
  // Spread small sets across the schematic before filling in the smaller districts.
  const available = [1, 4, 0, 5, 2, 3, ...sites.slice(6).map((_, i) => i + 6)].filter(
    (i) => !slots.has(i),
  );
  unplaced.forEach((city, i) =>
    slots.set(available[i] ?? sites.length + i - available.length, city),
  );

  const locations = [...sites];
  // Extra sites occupy a grid wholly inside the outline. Avoid coincident anchors.
  const extra = cities.length - sites.length;
  if (extra > 0) {
    const columns = Math.ceil(Math.sqrt((extra + sites.length) * 5));
    const rows = Math.ceil((extra + sites.length) / columns);
    for (let i = 0; locations.length < cities.length; i++) {
      const x = 143 + (((i % columns) + 0.5) * 270) / columns;
      const y = 92 + ((Math.floor(i / columns) + 0.5) * 58) / rows;
      if (sites.every(([sx, sy]) => Math.hypot(x - sx, y - sy) > Math.min(12, 120 / columns)))
        locations.push([x, y]);
    }
  }
  const placed = [...slots].map(([slot, city]) => ({ slot, city, site: locations[slot] }));
  const active = placed.map((row) => row.site);
  return placed.map((row) => ({ ...row, points: region(row.site, active) }));
}

function cityMetric(city: City, performance: boolean) {
  const value = performance ? city.pass : city.gap;
  if (value === null)
    return { band: 5, text: `${performance ? "Pass rate" : "Teacher vacancies"} not reported` };
  return performance
    ? {
        band: value >= 89 ? 0 : value >= 85 ? 1 : value >= 82 ? 2 : value >= 79 ? 3 : 4,
        text: `${value}% pass rate`,
      }
    : {
        band: value <= 18 ? 0 : value <= 25 ? 1 : value <= 30 ? 2 : value <= 35 ? 3 : 4,
        text: `${value.toLocaleString("en-US")} teacher ${value === 1 ? "vacancy" : "vacancies"}`,
      };
}

export function ZoneMap({
  cities,
  selected,
  onCity,
}: {
  cities: City[];
  selected: string;
  onCity: (name: string) => void;
}) {
  const id = useId();
  const [mode, setMode] = useState("Performance");
  const [level, setLevel] = useState(0);
  const [hover, setHover] = useState<string | null>(null);
  const [focus, setFocus] = useState<string | null>(null);
  const regions = useMemo(() => layout(cities), [cities]);
  const performance = mode === "Performance";
  const legend = performance
    ? ["Excellent", "On track", "Moderate", "Developing", "Priority"]
    : ["Low gap", "Manageable", "Moderate", "High gap", "Critical"];
  if (cities.some((c) => (performance ? c.pass : c.gap) === null)) legend.push("Not reported");
  const highlighted = cities.find((city) => city.name === (hover ?? focus));
  const zoom = 1 + level / 5;
  const [cx, cy] = regions.find((row) => row.city.name === (focus ?? selected))?.site ?? [260, 117];
  const interactions = (city: City) => ({
    onMouseEnter: () => setHover(city.name),
    onMouseLeave: () => setHover(null),
    onClick: () => onCity(city.name),
  });

  return (
    <section className={`${card} min-w-0`}>
      <Head
        icon="map"
        title="East Oromia Zone Map"
        description={`${cities.length} city education ${cities.length === 1 ? "office" : "offices"} · Schematic boundaries`}
        tone="green"
      >
        <select
          aria-label="Map metric"
          className={`${select} w-auto!`}
          value={mode}
          onChange={(e) => setMode(e.target.value)}
          disabled={!cities.length}
        >
          <option>Performance</option>
          <option>Resource gaps</option>
        </select>
      </Head>
      {!cities.length ? (
        <p role="status" className={`${subtitle} grid h-[225px] place-items-center px-5`}>
          No cities match this selection.
        </p>
      ) : (
        <>
          <div className="relative mx-4 mt-3 overflow-hidden rounded-lg border border-[#dee8e4] bg-[#eef3ef] sm:mx-5">
            <svg
              viewBox="0 0 520 235"
              className="block h-[220px] w-full sm:h-[225px]"
              role="group"
              aria-label="Interactive schematic of East Oromia"
            >
              <defs>
                <clipPath id={`${id}-mask`}>
                  <path d={mapOutline} />
                </clipPath>
                <pattern id={`${id}-grid`} width="26" height="26" patternUnits="userSpaceOnUse">
                  <path d="M26 0H0v26" fill="none" stroke="#dce7e0" strokeWidth=".65" />
                </pattern>
              </defs>
              <rect width="520" height="235" fill={`url(#${id}-grid)`} />
              <g transform={`translate(${cx * (1 - zoom)} ${cy * (1 - zoom)}) scale(${zoom})`}>
                <path
                  d="M0 155 39 128 65 130 103 105 147 109 178 95 196 59 247 52 281 24 331 15 372 33 415 26 459 41 520 16M0 188 42 174 85 177 126 198 176 193 217 215 246 200 281 211 337 207 374 220 410 197 448 211 494 189 520 186M85 0l32 34 50 14 44 30M487 0l-16 50 7 42 42 16"
                  fill="none"
                  stroke="#d4e3d8"
                  strokeWidth="1.4"
                />
                <path
                  d="M10 206Q75 157 135 182T251 201Q283 204 325 179T454 176Q485 161 507 119"
                  fill="none"
                  stroke="#c5dfe8"
                  strokeWidth="2"
                />
                <text
                  x="38"
                  y="74"
                  className="fill-[#566c63] text-[12px] font-semibold tracking-[.12em]"
                >
                  OROMIA
                </text>
                <text
                  x="299"
                  y="218"
                  className="fill-[#566c63] text-[12px] font-semibold tracking-[.12em]"
                >
                  RIFT VALLEY
                </text>
                <g clipPath={`url(#${id}-mask)`}>
                  {regions.map(({ slot, city, points }) => {
                    const { band, text } = cityMetric(city, performance);
                    const active = selected === city.name || highlighted === city;
                    return (
                      <polygon
                        key={slot}
                        points={points}
                        fill={colors[band]}
                        stroke={active ? "#10394b" : "#eef8f2"}
                        strokeWidth={active ? 2.8 : 1.2}
                        role="button"
                        tabIndex={0}
                        className="cursor-pointer focus-visible:fill-[#063f32]"
                        aria-label={`${city.name}, ${text}`}
                        aria-pressed={selected === city.name}
                        {...interactions(city)}
                        onFocus={(e) => {
                          if (e.currentTarget.matches(":focus-visible")) setFocus(city.name);
                        }}
                        onBlur={() => setFocus(null)}
                        onKeyDown={(e) => {
                          if (e.key === "Enter" || e.key === " ") {
                            e.preventDefault();
                            if (!e.repeat) onCity(city.name);
                          }
                        }}
                      >
                        <title>
                          {city.name} · {text}
                        </title>
                      </polygon>
                    );
                  })}
                </g>
                <path
                  d={mapOutline}
                  fill="none"
                  stroke="#377f69"
                  strokeWidth="1.4"
                  pointerEvents="none"
                />
                {regions
                  .filter((row) => row.slot < landmarks.length)
                  .map(({ slot, city, site: [x, y] }) => (
                    <g
                      key={slot}
                      aria-hidden="true"
                      className="cursor-pointer"
                      {...interactions(city)}
                    >
                      <circle cx={x} cy={y} r="2.7" fill="#102a43" stroke="white" strokeWidth="1" />
                      <text
                        x={x}
                        y={y + (slot === 1 ? -8 : 14)}
                        textAnchor="middle"
                        paintOrder="stroke"
                        stroke="#f4fff8"
                        strokeWidth="2.5"
                        className="fill-[#163a32] text-[12px] font-bold"
                      >
                        {city.name.length > 11 ? `${city.name.slice(0, 10)}…` : city.name}
                      </text>
                    </g>
                  ))}
              </g>
            </svg>
            <div className="absolute top-2 right-2 flex flex-col gap-1">
              <button
                type="button"
                className={`${iconButton} bg-white shadow-sm disabled:text-slate-300`}
                aria-label="Zoom in"
                disabled={level === 4}
                onClick={() => setLevel(level + 1)}
              >
                <Icon name="plus" size={16} />
              </button>
              <button
                type="button"
                className={`${iconButton} bg-white shadow-sm disabled:text-slate-300`}
                aria-label="Zoom out"
                disabled={level === 0}
                onClick={() => setLevel(level - 1)}
              >
                <Icon name="minus" size={16} />
              </button>
            </div>
            {highlighted && (
              <div className="pointer-events-none absolute bottom-2 left-2 max-w-[95%] rounded-lg bg-[#102a43] px-3 py-1.5 text-sm break-words text-white">
                {highlighted.name} · {cityMetric(highlighted, performance).text}
              </div>
            )}
          </div>
          <div className="flex flex-wrap items-center gap-x-3 gap-y-2 px-5 py-3.5">
            {legend.map((label, i) => (
              <span key={label} className="flex items-center gap-1.5 text-sm text-[#455c72]">
                <i className="size-2.5 rounded-[3px]" style={{ background: colors[i] }} />
                {label}
              </span>
            ))}
          </div>
        </>
      )}
    </section>
  );
}

const series = [
  { key: "students", name: "Student enrollment", color: "#2e6ce8" },
  { key: "attendance", name: "Attendance rate", color: "#07966c" },
] as const;
const top = 31,
  bottom = 183,
  left = 62,
  right = 439;

function axis(points: Period[], key: "students" | "attendance") {
  const values = points.map((point) => point[key]).filter((n): n is number => n !== null);
  if (!values.length) return null;
  const min = Math.min(...values),
    max = Math.max(...values);
  const percent = key === "attendance";
  const rough = Math.max(1, (Math.ceil(max) - Math.floor(min)) / 4, percent ? 1 : max / 40);
  const unit = 10 ** Math.floor(Math.log10(rough));
  const step = Math.min(
    percent ? 25 : Infinity,
    ([1, 2, 5, 10].find((n) => n * unit >= rough) ?? 10) * unit,
  );
  const centered = (Math.round((max + min) / (2 * step)) - 2) * step;
  const low = Math.max(
    0,
    Math.ceil(max) - step * 4,
    Math.min(centered, Math.floor(min), percent ? 100 - step * 4 : Infinity),
  );
  return {
    y: (value: number) => bottom - ((value - low) / (step * 4)) * (bottom - top),
    label: (index: number) => {
      const value = low + (4 - index) * step;
      return percent
        ? `${value.toFixed(0)}%`
        : value.toLocaleString("en-US", { notation: "compact", maximumFractionDigits: 2 });
    },
  };
}

function segments(
  points: Period[],
  key: "students" | "attendance",
  x: (i: number) => number,
  y: (n: number) => number,
) {
  const runs: Point[][] = [];
  points.forEach((point, i) => {
    const value = point[key];
    if (value === null) return;
    if (!i || points[i - 1][key] === null) runs.push([]);
    runs[runs.length - 1].push([x(i), y(value)]);
  });
  return runs;
}

function curve(run: Point[]) {
  return run
    .map(([x, y], i) => {
      if (!i) return `M${x},${y}`;
      const [px, py] = run[i - 1],
        mid = (x + px) / 2;
      return `C${mid},${py} ${mid},${y} ${x},${y}`;
    })
    .join(" ");
}

export function Trend({ points }: { points: Period[] }) {
  const id = useId();
  const [metric, setMetric] = useState("both");
  const [focused, setFocused] = useState<number | null>(null);
  const axes = { students: axis(points, "students"), attendance: axis(points, "attendance") };
  const visible = series.filter(({ key }) => metric === "both" || metric === key);
  const x = (i: number) =>
    points.length < 2 ? (left + right) / 2 : left + (i * (right - left)) / (points.length - 1);
  const labelWidth = Math.max(38, ...points.map((p) => Math.min(13, p.label.length) * 7 + 10));
  const count = Math.min(points.length, Math.floor((right - left) / labelWidth) + 1);
  const ticks = new Set(
    Array.from({ length: count }, (_, i) =>
      Math.round((i * (points.length - 1)) / Math.max(1, count - 1)),
    ),
  );
  const detail = (point: Period) =>
    visible.map(({ key, name }) => {
      const value = point[key];
      return `${name}: ${value === null ? "Not reported" : key === "students" ? value.toLocaleString("en-US") : `${value}%`}`;
    });
  const active = focused === null ? undefined : points[focused];
  const hasData = visible.some(({ key }) => axes[key]);

  return (
    <section className={`${card} min-w-0`}>
      <Head
        icon="chart"
        title="Enrollment & Attendance"
        description="Enrollment and attendance by reporting period"
      >
        <select
          aria-label="Trend metric"
          className={`${select} w-auto!`}
          value={metric}
          disabled={!points.length}
          onChange={(e) => {
            setMetric(e.target.value);
            setFocused(null);
          }}
        >
          <option value="both">Both metrics</option>
          <option value="students">Enrollment</option>
          <option value="attendance">Attendance</option>
        </select>
      </Head>
      <div className="relative mt-2 px-3 sm:px-4">
        {!hasData ? (
          <p role="status" className={`${subtitle} grid h-[225px] place-items-center text-center`}>
            No results reported for this selection.
          </p>
        ) : (
          <>
            <svg
              viewBox="0 0 500 225"
              className="block h-[225px] w-full"
              role="group"
              aria-label="Enrollment and attendance trend by period"
            >
              <defs>
                <linearGradient id={id} x1="0" x2="0" y1="0" y2="1">
                  <stop stopColor="#3d7df6" stopOpacity=".17" />
                  <stop offset="1" stopColor="#3d7df6" stopOpacity="0" />
                </linearGradient>
              </defs>
              {[0, 1, 2, 3, 4].map((i) => {
                const y = top + ((bottom - top) * i) / 4;
                return (
                  <g key={i} className="fill-[#51677c] text-[12px]">
                    <line
                      x1={left}
                      x2={right}
                      y1={y}
                      y2={y}
                      stroke="#e4ebf3"
                      strokeDasharray="4 4"
                    />
                    {metric !== "attendance" && (
                      <text x={left - 8} y={y + 4} textAnchor="end">
                        {axes.students?.label(i)}
                      </text>
                    )}
                    {metric !== "students" && (
                      <text x={right + 10} y={y + 4}>
                        {axes.attendance?.label(i)}
                      </text>
                    )}
                  </g>
                );
              })}
              {visible.map(({ key, color }) => {
                const scale = axes[key];
                if (!scale) return null;
                return segments(points, key, x, scale.y).map((run) => {
                  const d = curve(run);
                  return (
                    <g key={`${key}-${run[0][0]}`}>
                      {key === "students" && run.length > 1 && (
                        <path
                          d={`${d} L${run[run.length - 1][0]} ${bottom}H${run[0][0]}Z`}
                          fill={`url(#${id})`}
                        />
                      )}
                      <path d={d} stroke={color} strokeWidth="2.7" fill="none" />
                      {run.map(([cx, cy]) => (
                        <circle
                          key={cx}
                          cx={cx}
                          cy={cy}
                          r={key === "students" ? 4 : 2.8}
                          fill="white"
                          stroke={color}
                          strokeWidth="1.8"
                        />
                      ))}
                    </g>
                  );
                });
              })}
              {points.map((point, i) => {
                const start = i ? (x(i - 1) + x(i)) / 2 : left - 12;
                const end = i + 1 < points.length ? (x(i + 1) + x(i)) / 2 : right + 12;
                return (
                  <g key={i}>
                    {ticks.has(i) && (
                      <text
                        x={x(i)}
                        y="208"
                        textAnchor="middle"
                        className="fill-[#51677c] text-[12px]"
                      >
                        {point.label.length > 13
                          ? `${point.label.slice(0, 6)}…${point.label.slice(-6)}`
                          : point.label}
                      </text>
                    )}
                    <rect
                      x={start}
                      y={top - 5}
                      width={end - start}
                      height={bottom - top + 10}
                      fill="transparent"
                      role="img"
                      tabIndex={0}
                      aria-label={`${point.label}. ${detail(point).join(". ")}`}
                      className="cursor-crosshair focus-visible:outline-2 focus-visible:outline-blue-600"
                      onMouseEnter={() => setFocused(i)}
                      onMouseLeave={() => setFocused(null)}
                      onFocus={() => setFocused(i)}
                      onBlur={() => setFocused(null)}
                      onClick={() => setFocused(i)}
                      onKeyDown={(e) => {
                        if (e.key === "Escape") setFocused(null);
                      }}
                    />
                  </g>
                );
              })}
            </svg>
            {active && focused !== null && (
              <div
                aria-hidden="true"
                className={`pointer-events-none absolute top-1 max-w-[90%] rounded-lg bg-[#102a43] px-3 py-2 text-xs leading-5 break-words text-white ${focused < points.length / 2 ? "right-4" : "left-4"}`}
              >
                <strong>{active.label}</strong>
                {detail(active).map((text) => (
                  <div key={text}>{text}</div>
                ))}
              </div>
            )}
          </>
        )}
      </div>
      {hasData && (
        <div className="flex flex-wrap justify-center gap-x-5 gap-y-2 px-4 pt-1.5 pb-4">
          {visible.map(({ key, name, color }) => (
            <span key={key} className="flex items-center gap-2 text-sm text-[#455c72]">
              <i className="h-0.5 w-5 rounded" style={{ background: color }} />
              {name}
              {!axes[key] && " · Not reported"}
            </span>
          ))}
        </div>
      )}
    </section>
  );
}
