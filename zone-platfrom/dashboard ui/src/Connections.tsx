import { useEffect, useState, type FormEvent, type ReactNode } from "react";
import { api, errorText } from "./Session";
import { Badge, Head, Icon, Modal, button, card, num, select, subtitle } from "./ui";

type City = {
  code: string;
  name: string;
  uuid: string;
  enabled: boolean;
  last_seen: string | null;
  last_report: string | null;
  schools: number;
  pending: number;
  delivered: number;
  oldest_pending: string | null;
};
type Delivery = {
  id: number;
  code: string;
  title: string;
  kind: string;
  school: string | null;
  status: string;
  note: string | null;
  updated_at: string;
};
type Overview = { cities: City[]; deliveries: Delivery[] };
type Request =
  | { action: "register"; code: string; name: string }
  | { action: "rotate" | "revoke"; code: string }
  | { action: "replay"; code: string; id: number };
type Result = { credential?: string; uuid?: string };

const control = `${button} disabled:cursor-not-allowed disabled:opacity-50`;
const primary =
  "inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-[#047653] px-3.5 text-sm font-semibold text-white hover:bg-[#05674b] disabled:cursor-not-allowed disabled:opacity-50";
const time = new Intl.DateTimeFormat("en-GB", {
  dateStyle: "medium",
  timeStyle: "short",
  timeZone: "Africa/Addis_Ababa",
});
const stamp = (value: string | null) =>
  value ? <time dateTime={value}>{time.format(new Date(value))} EAT</time> : "Never";

function Records<T>({
  title,
  hint,
  rows,
  search,
  render,
}: {
  title: string;
  hint: string;
  rows: T[];
  search: (row: T) => string;
  render: (row: T) => ReactNode;
}) {
  const [query, setQuery] = useState("");
  const term = query.trim().toLowerCase();
  const matches = rows.filter((row) => search(row).toLowerCase().includes(term));
  return (
    <div className="border-t border-[#e6edf5]">
      <div className="flex flex-wrap items-center justify-between gap-2 px-4 py-3 sm:px-5">
        <div>
          <h3 className="font-semibold">{title}</h3>
          <p className={subtitle} role="status">
            {num(matches.length)} of {num(rows.length)} · {hint}
          </p>
        </div>
        <input
          type="search"
          className={`${select} max-w-full sm:w-64!`}
          aria-label={`Search ${title.toLowerCase()}`}
          placeholder={`Search ${title.toLowerCase()}…`}
          value={query}
          onChange={(e) => setQuery(e.target.value)}
        />
      </div>
      {matches.length ? (
        <ul
          tabIndex={0}
          aria-label={title}
          className="max-h-[460px] divide-y divide-[#e6edf5] overflow-auto border-t border-[#e6edf5] text-sm [overflow-wrap:anywhere]"
        >
          {matches.map(render)}
        </ul>
      ) : (
        <p className={`${subtitle} px-4 pb-4 sm:px-5`}>
          {rows.length ? "No matches. Try a different search." : `No ${title.toLowerCase()} yet.`}
        </p>
      )}
    </div>
  );
}

export default function Connections({ demo }: { demo: boolean }) {
  const [data, setData] = useState<Overview>();
  const [revision, setRevision] = useState(0);
  const [loading, setLoading] = useState(true);
  const [problem, setProblem] = useState("");
  const [message, setMessage] = useState("");
  const [request, setRequest] = useState<Request>();
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");
  const [issued, setIssued] = useState<{ code: string; uuid?: string; credential: string }>();

  useEffect(() => {
    const controller = new AbortController();
    const { signal } = controller;
    api<Overview>("connections", undefined, signal)
      .then((result) => {
        if (!signal.aborted) setData(result);
      })
      .catch((e) => {
        if (!signal.aborted) setProblem(errorText(e));
      })
      .finally(() => {
        if (!signal.aborted) setLoading(false);
      });
    return () => controller.abort();
  }, [revision]);

  function refresh() {
    setProblem("");
    setLoading(true);
    setRevision((value) => value + 1);
  }

  const cities = new Map(data?.cities.map((city) => [city.code, city]));
  const enabled = data?.cities.filter((city) => city.enabled) ?? [];
  const disabled = demo || loading || saving || !!problem || !data;
  const target = request && cities.get(request.code);
  const delivery =
    request?.action === "replay"
      ? data?.deliveries.find((item) => item.id === request.id && item.code === request.code)
      : undefined;

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!request || disabled) return;
    let input = request;
    if (request.action === "register") {
      const form = new FormData(event.currentTarget);
      const code = String(form.get("code") ?? "").trim();
      const name = String(form.get("name") ?? "").trim();
      if (!/^[A-Z][A-Z0-9_-]{0,31}$/.test(code))
        return setError("Start the code with A–Z and use only uppercase letters, digits, _ or -.");
      if (
        !/^[\p{L}\p{N}][\p{L}\p{M}\p{N} .,'’&()/-]{0,119}$/u.test(name) ||
        /^all cities$/i.test(name)
      )
        return setError(
          "Enter an official city name starting with a letter or number, not “All cities”.",
        );
      if (
        cities.has(code) ||
        data?.cities.some((city) => city.name.toLowerCase() === name.toLowerCase())
      )
        return setError(
          "That city is already registered. Rotate its credential to issue a new one.",
        );
      input = { action: "register", code, name };
    }
    setSaving(true);
    setError("");
    setMessage("");
    try {
      const result = await api<Result>("connections", input);
      setRequest(undefined);
      if (input.action === "register" || input.action === "rotate") {
        if (result.credential) {
          setIssued({
            code: input.code,
            uuid: result.uuid ?? target?.uuid,
            credential: result.credential,
          });
        } else {
          setMessage(
            "No credential was returned. Check the registration and rotate the credential if needed.",
          );
        }
      } else {
        setMessage(
          input.action === "replay"
            ? `Delivery #${input.id} queued again for ${input.code}.`
            : `Access revoked for ${input.code}.`,
        );
      }
      refresh();
    } catch (e) {
      setError(errorText(e));
    } finally {
      setSaving(false);
    }
  }

  return (
    <section className={`${card} min-w-0`}>
      <Head
        icon="city"
        tone="green"
        title="City connections"
        description="All cities and academic years · Dashboard filters do not apply"
      >
        <div className="flex flex-wrap gap-2">
          <button className={control} disabled={loading || saving} onClick={refresh}>
            {loading ? "Refreshing…" : "Refresh"}
          </button>
          <button
            className={primary}
            disabled={disabled}
            onClick={() => setRequest({ action: "register", code: "", name: "" })}
          >
            <Icon name="plus" /> Register city
          </button>
        </div>
      </Head>
      <div className="space-y-3 p-4 text-sm sm:p-5">
        {demo && (
          <p className="rounded-lg bg-amber-50 p-3 text-amber-950">
            Sample workspace · Registration, credential changes and replay are disabled.
          </p>
        )}
        {(demo || data?.cities.length === 0) && (
          <p className={subtitle}>
            In the live Zone office, register the city’s official code and name. Store the one-time
            credential in the city server’s secret store and configure its connection to the Zone.
            After the first sync, refresh here to verify contact and report receipt.
          </p>
        )}
        {problem && (
          <p role="alert" className="text-red-800">
            Could not refresh connections. {problem} Use Refresh to retry.
          </p>
        )}
        {message && <p role="status">{message}</p>}
        {loading && (
          <p role="status" className={subtitle}>
            Loading connection status…
          </p>
        )}
        {data && (
          <div className="flex flex-wrap gap-x-5 gap-y-2 rounded-lg bg-[#f4f7fb] p-3">
            <span>
              <strong>
                {num(enabled.length)} of {num(cities.size)}
              </strong>{" "}
              enabled
            </span>
            <span>
              <strong>{num(enabled.filter((city) => !city.last_seen).length)}</strong> awaiting
              first contact
            </span>
            <span>
              <strong>{num(data.cities.reduce((n, city) => n + city.pending, 0))}</strong> queued
            </span>
            <span>
              <strong>{num(data.cities.reduce((n, city) => n + city.delivered, 0))}</strong>{" "}
              delivered
            </span>
          </div>
        )}
      </div>
      {data && (
        <>
          <Records
            title="Registered cities"
            hint="Search by name, code or UUID"
            rows={data.cities}
            search={(city) => `${city.name} ${city.code} ${city.uuid}`}
            render={(city) => (
              <li
                key={city.uuid}
                className="grid items-center gap-3 px-4 py-3 sm:px-5 xl:grid-cols-[1fr_1fr_auto]"
              >
                <div className="space-y-1">
                  <div className="flex flex-wrap items-center gap-2">
                    <strong>
                      {city.name} · {city.code}
                    </strong>
                    <Badge
                      label={city.enabled ? "Enabled" : "Revoked"}
                      tone={city.enabled ? "green" : "red"}
                    />
                  </div>
                  <p className={subtitle}>UUID: {city.uuid}</p>
                  <p>
                    {num(city.schools)} schools · {num(city.pending)} queued · {num(city.delivered)}{" "}
                    delivered
                  </p>
                </div>
                <div className={subtitle}>
                  <p>Last contact: {stamp(city.last_seen)}</p>
                  <p>Last report: {stamp(city.last_report)}</p>
                  {city.oldest_pending && (
                    <p className="text-amber-800">Oldest queued: {stamp(city.oldest_pending)}</p>
                  )}
                </div>
                <div className="flex flex-wrap gap-2">
                  <button
                    className={control}
                    disabled={disabled}
                    aria-label={`Rotate credential for ${city.name}`}
                    onClick={() => setRequest({ action: "rotate", code: city.code })}
                  >
                    Rotate credential
                  </button>
                  <button
                    className={`${control} text-red-800!`}
                    disabled={disabled || !city.enabled}
                    aria-label={`Revoke access for ${city.name}`}
                    onClick={() => setRequest({ action: "revoke", code: city.code })}
                  >
                    Revoke
                  </button>
                </div>
              </li>
            )}
          />
          <Records
            title="Recent deliveries"
            hint="Latest 100 instructions · School IDs are local to each city"
            rows={data.deliveries}
            search={(item) =>
              [
                item.id,
                item.title,
                item.kind,
                item.code,
                cities.get(item.code)?.name,
                item.school,
                item.status,
                item.note,
              ].join(" ")
            }
            render={(item) => (
              <li key={item.id} className="flex flex-wrap items-center gap-3 px-4 py-3 sm:px-5">
                <div className="min-w-0 flex-1 basis-64 space-y-1">
                  <strong>
                    #{item.id} · {item.title}
                  </strong>
                  <p className={subtitle}>
                    {item.kind} · {item.code} ·{" "}
                    {item.school ? `School ID ${item.school}` : "City office"} · Updated{" "}
                    {stamp(item.updated_at)}
                  </p>
                  {item.note && <p className="whitespace-pre-wrap">{item.note}</p>}
                </div>
                <Badge
                  label={item.status}
                  tone={
                    item.status === "Queued"
                      ? "amber"
                      : item.status === "Completed"
                        ? "green"
                        : "neutral"
                  }
                />
                <button
                  className={control}
                  disabled={disabled || !cities.get(item.code)?.enabled}
                  aria-label={`Replay delivery ${item.id} for ${item.code}`}
                  onClick={() => setRequest({ action: "replay", code: item.code, id: item.id })}
                >
                  Replay
                </button>
              </li>
            )}
          />
        </>
      )}
      {request && (
        <Modal
          title={
            {
              register: "Register city",
              rotate: "Rotate credential",
              revoke: "Revoke access",
              replay: "Replay delivery",
            }[request.action]
          }
          onClose={() => {
            if (!saving) {
              setRequest(undefined);
              setError("");
            }
          }}
        >
          <form onSubmit={submit} className="space-y-4 text-sm [overflow-wrap:anywhere]">
            {request.action === "register" ? (
              <>
                <p className={subtitle}>
                  Use the exact code and name from any previous reports. Registration disables
                  manual imports for this city. The credential will be shown only once.
                </p>
                <label className="block font-semibold">
                  City code
                  <input
                    className={`${select} mt-1.5`}
                    name="code"
                    required
                    maxLength={32}
                    disabled={saving}
                  />
                  <span className={`block pt-1 font-normal ${subtitle}`}>
                    Start with A–Z. Use uppercase letters, digits, _ or -.
                  </span>
                </label>
                <label className="block font-semibold">
                  Official city name
                  <input
                    className={`${select} mt-1.5`}
                    name="name"
                    required
                    maxLength={120}
                    disabled={saving}
                  />
                </label>
                <label className="flex items-center gap-2">
                  <input type="checkbox" required disabled={saving} />
                  I have verified this city’s code and name.
                </label>
              </>
            ) : (
              <>
                <strong>
                  {target?.name} · {request.code}
                </strong>
                {request.action === "rotate" && (
                  <p>
                    The current credential will stop working. Store the new credential on the city
                    server immediately. It will be shown only once.
                  </p>
                )}
                {request.action === "revoke" && (
                  <p>
                    This city will lose access to report submission and instruction delivery. Its
                    current credential will stop working.
                  </p>
                )}
                {request.action === "replay" && (
                  <p>
                    Queue the same stored message again? Delivery #{request.id} · {delivery?.title}{" "}
                    ({delivery?.status}){delivery?.school && ` · School ID ${delivery.school}`}
                  </p>
                )}
              </>
            )}
            {error && (
              <p role="alert" className="text-red-800">
                {error}
              </p>
            )}
            <div className="flex flex-wrap gap-2">
              <button
                type="button"
                className={control}
                disabled={saving}
                onClick={() => {
                  setRequest(undefined);
                  setError("");
                }}
              >
                Cancel
              </button>
              <button
                className={
                  request.action === "revoke" ? `${primary} bg-red-800! hover:bg-red-900!` : primary
                }
                disabled={disabled}
              >
                {saving
                  ? "Saving…"
                  : `Confirm ${request.action === "register" ? "registration" : request.action}`}
              </button>
            </div>
          </form>
        </Modal>
      )}
      {issued && (
        <Modal
          title="One-time city credential"
          onClose={() => {
            if (window.confirm("Close without showing this credential again?"))
              setIssued(undefined);
          }}
        >
          <div className="space-y-4 text-sm [overflow-wrap:anywhere]">
            <p>
              City code: <strong>{issued.code}</strong>
              {issued.uuid && ` · UUID: ${issued.uuid}`}
            </p>
            <p>
              Save this credential in the city server’s secret store now. Do not send it by email or
              put it in source code. Once closed, it cannot be viewed again. If lost, rotate it.
            </p>
            <code className="block select-all rounded-lg bg-[#f4f7fb] p-3">
              {issued.credential}
            </code>
            <button className={primary} onClick={() => setIssued(undefined)}>
              I’ve stored the credential
            </button>
          </div>
        </Modal>
      )}
    </section>
  );
}
