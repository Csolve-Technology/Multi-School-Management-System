import { useEffect, useRef, useState, type ReactNode } from "react";
import type { Session, User } from "./types";
import { Icon, button, card, select, subtitle } from "./ui";

let token = "";
export const errorText = (error: unknown) =>
  error instanceof Error ? error.message : "Request failed.";
export async function api<T>(path: string, input?: unknown, signal?: AbortSignal): Promise<T> {
  const response = await fetch("/api/" + path, {
    signal,
    method: input === undefined ? "GET" : "POST",
    headers: { "Content-Type": "application/json", "X-CSRF-Token": token },
    body: JSON.stringify(input),
  });
  if (response.status === 419 || (response.status === 401 && path !== "login"))
    window.location.reload();
  if (!response.headers.get("content-type")?.includes("application/json"))
    throw Error("Zone API unavailable. Check the server and reload.");
  const result = await response.json();
  if (!response.ok) throw Error(result.message || "Request failed.");
  if (result.csrf) token = result.csrf;
  return result;
}

export type Account = {
  demo: boolean;
  user: User;
  updateUser: (user: User) => void;
  logout: () => Promise<void>;
};
export function SessionGate({ children }: { children: (account: Account) => ReactNode }) {
  const [session, setSession] = useState<Session>();
  const [error, setError] = useState("");
  const [pending, setPending] = useState(false);
  const startup = useRef<Promise<Session> | null>(null);
  useEffect(() => {
    let active = true;
    // React's development double mount must not create competing session cookies.
    startup.current ??= api<Session>("session");
    startup.current
      .then((s) => {
        if (active) setSession(s);
      })
      .catch((e) => {
        if (active) setError(errorText(e));
      });
    return () => {
      active = false;
    };
  }, []);
  if (session?.user)
    return children({
      demo: session.demo,
      user: session.user,
      updateUser: (user) => setSession({ ...session, user }),
      logout: async () => setSession(await api<Session>("logout", {})),
    });
  return (
    <main className="grid min-h-dvh place-items-center bg-[#102a43] p-5">
      <section className={`${card} w-full max-w-md p-7 sm:p-10`}>
        <div className="mb-7 flex items-center gap-3 font-semibold">
          <span className="grid size-11 place-items-center rounded-xl bg-[#047653] text-white">
            <Icon name="logo" size={26} />
          </span>
          East Oromia Zone
          <br />
          Education Office
        </div>
        {error && (
          <p role="alert" className="mb-4 text-sm text-red-800">
            {error}
          </p>
        )}
        {!session ? (
          error ? (
            <button className={button} onClick={() => window.location.reload()}>
              Retry
            </button>
          ) : (
            <p role="status">Connecting to the Zone office…</p>
          )
        ) : (
          <form
            className="space-y-4"
            onSubmit={async (e) => {
              e.preventDefault();
              setPending(true);
              setError("");
              try {
                setSession(
                  await api<Session>("login", Object.fromEntries(new FormData(e.currentTarget))),
                );
              } catch (error) {
                setError(errorText(error));
              } finally {
                setPending(false);
              }
            }}
          >
            <h1 className="text-2xl font-bold">
              {session.demo ? "Dashboard preview" : "Sign in to your office"}
            </h1>
            {session.demo ? (
              <p className={subtitle}>
                This local workspace contains fictional schools and reports. Changes stay in the
                separate sample database.
              </p>
            ) : (
              <>
                <label className="block text-sm font-semibold">
                  Zone email
                  <input
                    type="email"
                    required
                    name="email"
                    autoComplete="username"
                    className={`${select} mt-2`}
                  />
                </label>
                <label className="block text-sm font-semibold">
                  Password
                  <input
                    type="password"
                    required
                    name="password"
                    autoComplete="current-password"
                    className={`${select} mt-2`}
                  />
                </label>
              </>
            )}
            <button
              disabled={pending}
              className="flex min-h-12 w-full items-center justify-center gap-2 rounded-lg bg-[#047653] text-sm font-semibold text-white hover:bg-[#05674b]"
            >
              {pending ? "Opening…" : session.demo ? "Open sample dashboard" : "Sign in"}{" "}
              <Icon name="arrow" />
            </button>
          </form>
        )}
      </section>
    </main>
  );
}
