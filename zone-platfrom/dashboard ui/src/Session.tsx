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

type PasswordLogin = Credential & { id: string; password?: string };
type PasswordLoginConstructor = new (form: HTMLFormElement) => PasswordLogin;

function passwordLoginApi() {
  return (
    window as Window & { PasswordCredential?: PasswordLoginConstructor }
  ).PasswordCredential;
}

async function rememberLogin(form: HTMLFormElement) {
  const PasswordLogin = passwordLoginApi();
  if (!PasswordLogin || !navigator.credentials?.store) return;
  try {
    await navigator.credentials.store(new PasswordLogin(form));
  } catch {
    // Sign-in already succeeded. Edge can still keep working if the save prompt is dismissed.
  }
}

async function offerSavedLogin(form: HTMLFormElement) {
  if (!passwordLoginApi() || !navigator.credentials?.get) return;
  try {
    const saved = (await navigator.credentials.get({
      password: true,
      mediation: "optional",
    } as CredentialRequestOptions)) as PasswordLogin | null;
    if (!saved?.id || !saved.password) return;
    const email = form.elements.namedItem("email");
    const password = form.elements.namedItem("password");
    if (email instanceof HTMLInputElement && !email.value) email.value = saved.id;
    if (password instanceof HTMLInputElement && !password.value) {
      password.value = saved.password;
    }
  } catch {
    // The user can still type the office details.
  }
}
export function SessionGate({ children }: { children: (account: Account) => ReactNode }) {
  const [session, setSession] = useState<Session>();
  const [error, setError] = useState("");
  const [pending, setPending] = useState(false);
  const startup = useRef<Promise<Session> | null>(null);
  const loginForm = useRef<HTMLFormElement>(null);
  const offeredLogin = useRef(false);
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
  useEffect(() => {
    if (!session || session.user || session.demo) {
      offeredLogin.current = false;
      return;
    }
    if (offeredLogin.current || !loginForm.current) return;
    offeredLogin.current = true;
    void offerSavedLogin(loginForm.current);
  }, [session]);
  if (session?.user)
    return children({
      demo: session.demo,
      user: session.user,
      updateUser: (user) => setSession({ ...session, user }),
      logout: async () => {
        const next = await api<Session>("logout", {});
        try {
          await navigator.credentials?.preventSilentAccess?.();
        } catch {
          // Signing out of the office still completed.
        }
        setSession(next);
      },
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
            method="post"
            action="/"
            autoComplete="on"
            ref={loginForm}
            onSubmit={async (e) => {
              e.preventDefault();
              const form = e.currentTarget;
              setPending(true);
              setError("");
              try {
                const next = await api<Session>(
                  "login",
                  Object.fromEntries(new FormData(form)),
                );
                if (!session.demo) await rememberLogin(form);
                setSession(next);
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
                    id="zone-email"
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
                    id="zone-password"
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
