import { useCallback, useEffect, useRef, useState } from "react";
import { useNavigate } from "react-router-dom";
import { Briefcase, BriefcaseBusiness, Camera, CircleCheck, CircleX, Info, Link2, Loader2, Plus, Trash2, User } from "lucide-react";

import CreatePanel from "@/components/CreatePanel";
import Leaving from "@/components/Leaving";
import PlatformMark, { platformColor } from "@/components/PlatformMark";
import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { useToast } from "@/hooks/use-toast";
import { finished } from "@/hooks/useInstagramReturn";
import { api } from "@/lib/api";
import { __, _n, sprintf } from "@/lib/i18n";
import { cn } from "@/lib/utils";
import { HELP_LINKS } from "@/edition";

const LINK = "font-medium text-primary underline underline-offset-2";

const POINTS = {
  yes: { Icon: CircleCheck, color: "text-emerald-600 dark:text-emerald-400", label: "" },
  no: { Icon: CircleX, color: "text-muted-foreground", label: __("Not possible:", "bizreview") },
  info: { Icon: Info, color: "text-primary", label: __("Note:", "bizreview") },
};

const TYPES = [
  {
    id: "basic",
    Icon: BriefcaseBusiness,
    title: __("Business Basic", "bizreview"),
    note: __("Connects via Instagram", "bizreview"),
    network: "Instagram",
    color: "instagram",
    button: __("Connect Instagram Account", "bizreview"),
    ButtonIcon: Camera,
    points: [
      ["info", __("Requires an Instagram Creator or Business account", "bizreview")],
      ["yes", __("Displays profile info, avatar and posts", "bizreview")],
      ["yes", __("Does not require a Facebook page", "bizreview")],
      ["no", __("Does not display hashtag feeds", "bizreview")],
    ],
  },
  {
    id: "advanced",
    Icon: Briefcase,
    title: __("Business Advanced", "bizreview"),
    note: __("Connects via Facebook", "bizreview"),
    network: "Facebook",
    color: "facebook",
    button: __("Connect Facebook Account", "bizreview"),
    ButtonIcon: Link2,
    points: [
      ["info", __("Requires an Instagram Creator or Business account", "bizreview")],
      ["info", __("Requires a connected Facebook page", "bizreview")],
      ["yes", __("Displays profile info, avatar and posts", "bizreview")],
      ["yes", __("Connects multiple Instagram accounts", "bizreview")],
      ["yes", __("Displays hashtag feeds (BizReview Pro)", "bizreview")],
    ],
  },
  { id: "manual", Icon: User, title: __("Manual Setup", "bizreview"), note: __("Connect via token", "bizreview") },
];

/** Accounts of a Facebook sign-in to choose from. */
function PagesDialog({ items, notice, busy, error, onClose, onConnect }) {
  const [picked, setPicked] = useState([]);
  const free = items.filter((p) => !p.connected).map((p) => p.id);
  const all = free.length > 0 && free.every((id) => picked.includes(id));
  return (
    <Dialog open onOpenChange={() => !busy && onClose()}>
      <DialogContent className="gap-5 sm:max-w-md">
        <DialogHeader className="text-left">
          <DialogTitle>{__("Facebook Authorized Pages", "bizreview")}</DialogTitle>
          <DialogDescription>{__("Choose which pages you would like to connect:", "bizreview")}</DialogDescription>
        </DialogHeader>
        <form
          className="flex min-w-0 flex-col gap-4"
          onSubmit={(e) => {
            e.preventDefault();
            onConnect(picked);
          }}
        >
          <fieldset className="m-0 flex min-w-0 flex-col gap-2 border-0 p-0" disabled={busy}>
            <legend className="sr-only">{__("Pages", "bizreview")}</legend>
            {free.length > 1 && (
              <label className="flex cursor-pointer items-center gap-3 px-3 py-1 text-sm font-medium text-foreground">
                <input type="checkbox" className="!m-0" checked={all} onChange={() => setPicked(all ? [] : free)} />
                {__("Select all", "bizreview")}
              </label>
            )}
            <div className="flex max-h-72 flex-col gap-2 overflow-y-auto">
              {items.map((p) => (
                <label key={p.id} className={cn("flex items-center gap-3 rounded-lg border border-border p-3 has-checked:border-primary", !p.connected && "cursor-pointer hover:border-primary")}>
                  <input
                    type="checkbox"
                    className="!m-0"
                    disabled={p.connected}
                    checked={p.connected || picked.includes(p.id)}
                    onChange={() => setPicked((ids) => (ids.includes(p.id) ? ids.filter((id) => id !== p.id) : [...ids, p.id]))}
                  />
                  {p.avatar ? <img src={p.avatar} alt="" className="size-9 shrink-0 rounded-full object-cover" referrerPolicy="no-referrer" /> : <PlatformMark id="instagram" className="size-9 text-base" />}
                  <span className="min-w-0">
                    <span className="block text-sm font-medium break-words text-foreground">{p.name}</span>
                    <span className="block text-xs text-muted-foreground">{[p.detail, p.connected && __("already connected", "bizreview")].filter(Boolean).join(" · ")}</span>
                  </span>
                </label>
              ))}
            </div>
          </fieldset>
          {notice && <p className="m-0 rounded-lg bg-muted p-3 text-sm text-foreground">{notice}</p>}
          <p className="m-0 rounded-lg bg-muted p-3 text-sm text-muted-foreground">
            {__("Changing the password, the privacy settings or the admins of the Facebook page may require connecting the account again.", "bizreview")}
          </p>
          {error && (
            <p role="alert" className="m-0 text-sm text-destructive">
              {error}
            </p>
          )}
          <div className="flex justify-end gap-2">
            <Button type="button" variant="outline" disabled={busy} onClick={onClose}>
              {__("Cancel", "bizreview")}
            </Button>
            <Button type="submit" disabled={busy || !picked.length}>
              {busy && <Loader2 className="animate-spin" />} {__("Connect Accounts", "bizreview")}
            </Button>
          </div>
        </form>
      </DialogContent>
    </Dialog>
  );
}

function Manual({ busy, onSubmit }) {
  const [token, setToken] = useState("");
  const [user, setUser] = useState("");
  return (
    <form
      className="flex flex-col gap-4"
      onSubmit={(e) => {
        e.preventDefault();
        onSubmit({ token: token.trim(), user: user.trim() });
      }}
    >
      <div className="flex flex-col gap-1.5">
        <label htmlFor="bizreview-ig-token" className="text-sm font-medium text-foreground">
          {__("Access Token", "bizreview")}
        </label>
        <p id="bizreview-ig-token-help" className="m-0 text-sm text-muted-foreground">
          {__("Make both in your own Meta app, under “API setup with Instagram login”.", "bizreview")}{" "}
          <a className={LINK} href="https://developers.facebook.com/docs/instagram-platform/instagram-api-with-instagram-login/get-started" target="_blank" rel="noreferrer">
            {__("Step by step", "bizreview")}
          </a>
        </p>
        <Input id="bizreview-ig-token" type="password" autoComplete="off" aria-describedby="bizreview-ig-token-help" placeholder={__("Enter a valid access token", "bizreview")} value={token} onChange={(e) => setToken(e.target.value)} />
      </div>
      <div className="flex flex-col gap-1.5">
        <label htmlFor="bizreview-ig-user" className="text-sm font-medium text-foreground">
          {__("Instagram User ID", "bizreview")}
        </label>
        <Input id="bizreview-ig-user" inputMode="numeric" autoComplete="off" placeholder={__("Enter the user ID of this profile", "bizreview")} value={user} onChange={(e) => setUser(e.target.value)} />
      </div>
      <Button type="submit" className="self-start" disabled={busy || !token.trim() || !user.trim()}>
        {busy && <Loader2 className="animate-spin" />} {busy ? __("Loading the posts…", "bizreview") : __("Connect this Account", "bizreview")}
      </Button>
    </form>
  );
}

/** The three ways to connect. */
function Connect({ type, onType, busy, host, onSignIn, onManual }) {
  const list = useRef(null);
  const current = TYPES.find((t) => t.id === type);
  const move = (e) => {
    const step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
    if (!step) return;
    e.preventDefault();
    const at = (TYPES.indexOf(current) + step + TYPES.length) % TYPES.length;
    onType(TYPES[at].id);
    list.current.children[at].focus();
  };
  return (
    <div className="flex min-w-0 flex-col gap-5">
      <div ref={list} role="tablist" aria-label={__("Type of account", "bizreview")} className="grid gap-2 sm:grid-cols-3" onKeyDown={move}>
        {TYPES.map(({ id, Icon, title, note }) => {
          const active = id === type;
          return (
            <button
              key={id}
              type="button"
              role="tab"
              id={`bizreview-ig-${id}`}
              aria-controls="bizreview-ig-panel"
              aria-selected={active}
              tabIndex={active ? 0 : -1}
              onClick={() => onType(id)}
              className={cn(
                "flex min-w-0 cursor-pointer items-center gap-2.5 rounded-lg border bg-card p-3 text-left transition focus-visible:ring-2 focus-visible:ring-ring",
                active ? "border-primary ring-1 ring-primary" : "border-border hover:border-muted-foreground/50",
              )}
            >
              <Icon className={cn("size-5 shrink-0", active ? "text-primary" : "text-muted-foreground")} aria-hidden="true" />
              <span className="min-w-0">
                <span className="block text-sm font-medium text-foreground">{title}</span>
                <span className="block text-xs text-muted-foreground">{note}</span>
              </span>
            </button>
          );
        })}
      </div>
      <div id="bizreview-ig-panel" role="tabpanel" aria-labelledby={`bizreview-ig-${type}`} className="flex min-w-0 flex-col gap-5">
        {type === "manual" ? (
          <Manual busy={busy} onSubmit={onManual} />
        ) : (
          <>
            <ul className="m-0 flex list-none flex-col gap-2 p-0 text-sm text-foreground">
              {current.points.map(([kind, text]) => {
                const { Icon, color, label } = POINTS[kind];
                return (
                  <li key={text} className="m-0 flex items-start gap-2.5">
                    <Icon className={cn("mt-0.5 size-4 shrink-0", color)} aria-hidden="true" />
                    <span>
                      {label && <span className="sr-only">{label} </span>}
                      {text}
                    </span>
                  </li>
                );
              })}
            </ul>
            <div className="flex flex-col items-start gap-2">
              <Button type="button" size="lg" className="bg-(--brand) text-white hover:bg-(--brand) hover:opacity-90" style={{ "--brand": platformColor(current.color) }} disabled={busy} onClick={() => onSignIn(type)}>
                {busy ? <Loader2 className="animate-spin" /> : <current.ButtonIcon />} {current.button}
              </Button>
              <p className="m-0 text-sm text-muted-foreground">
                {sprintf(/* translators: 1: address of a website, 2: Instagram or Facebook. */ __("You will be redirected to %1$s, then to %2$s to approve access.", "bizreview"), host, current.network)}
              </p>
            </div>
          </>
        )}
      </div>
    </div>
  );
}

function Accounts({ accounts, busy, onReconnect, onRemove }) {
  return (
    <ul className="m-0 flex max-h-80 list-none flex-col gap-2 overflow-y-auto p-0">
      {accounts.map((a) => (
        <li key={a.id} className="m-0 rounded-lg border border-border p-3">
          <div className="flex items-center gap-3">
            {a.avatar ? <img src={a.avatar} alt="" className="size-10 shrink-0 rounded-full object-cover" referrerPolicy="no-referrer" /> : <PlatformMark id="instagram" />}
            <span className="min-w-0 flex-1">
              <span className="block text-sm font-medium break-words text-foreground">{a.name}</span>
              <span className="block text-xs text-muted-foreground">{a.kind}</span>
            </span>
            {onRemove && (
              <Button size="icon" variant="ghost" aria-label={sprintf(/* translators: %s: name of an account. */ __("Disconnect %s", "bizreview"), a.name)} onClick={() => onRemove(a)}>
                <Trash2 />
              </Button>
            )}
          </div>
          {a.error && (
            <div className="mt-3 flex flex-wrap items-center gap-x-3 gap-y-2 border-t border-border pt-3 text-sm">
              <span className="min-w-48 flex-1 text-destructive">{a.error}</span>
              <Button size="sm" disabled={busy} onClick={() => onReconnect(a)}>
                {__("Reconnect", "bizreview")}
              </Button>
            </div>
          )}
        </li>
      ))}
    </ul>
  );
}

/**
 * "Instagram Configuration": the connected accounts, and the three ways to
 * connect one. A sign-in leaves this page; the browser comes back to "back"
 * and the window finishes it by itself.
 *
 * @param {Array}    accounts      Every connected account.
 * @param {string}   back          Route to come back to.
 * @param {string}   [flow]        Sign-in the browser just came back from.
 * @param {string}   [type]        basic|advanced|manual, to open the form with it.
 * @param {string}   [note]        Why the form is open.
 * @param {Function} [beforeLeave] Called right before the page is left.
 * @param {Function} onDone        Gets the id of the new account.
 * @param {Function} [onRemove]    Gets an account. With it, the window also makes feeds.
 */
export default function InstagramDialog({ accounts, back, flow = "", type: wanted, note, beforeLeave, onClose, onDone, onRemove }) {
  const { toast } = useToast();
  const navigate = useNavigate();
  const mine = accounts.filter((a) => a.platform === "instagram");
  const [type, setType] = useState(wanted || "basic");
  const [adding, setAdding] = useState(Boolean(wanted));
  const [step, setStep] = useState(flow ? "finishing" : "");
  const [error, setError] = useState("");
  const [host, setHost] = useState("themeatelier.net");
  // Accounts of the last Facebook sign-in, and the list that is open: { items, notice, flow }.
  const [pages, setPages] = useState([]);
  const [list, setList] = useState(null);
  const [latest, setLatest] = useState("");
  const busy = Boolean(step);

  const load = useCallback(
    () =>
      api("/instagram")
        .then((d) => {
          setHost(d.host);
          setPages(d.pages);
        })
        .catch(() => {}),
    [],
  );
  useEffect(() => {
    load();
  }, [load]);

  const connected = async ({ ids, names, errors }) => {
    toast({ title: __("Your Instagram account is connected.", "bizreview"), description: names.join(", ") });
    setList(null);
    setAdding(false);
    setLatest(ids[0]);
    setError(errors.join(" "));
    await onDone(ids[0]);
    load();
  };

  /** Run a request; what goes wrong is shown in the window. */
  const run = async (name, work) => {
    setStep(name);
    setError("");
    try {
      await work();
    } catch (e) {
      setError(e.message);
    }
    setStep("");
  };

  useEffect(() => {
    if (!flow || finished.has(flow)) return;
    finished.add(flow);
    run("finishing", async () => {
      const done = await api("/instagram/finish", { method: "POST", body: { flow } });
      if (done.pages.some((p) => !p.connected)) {
        setType("advanced");
        setList({ items: done.pages, notice: done.notice, flow });
        setError(done.errors.join(" "));
      } else if (done.ids.length) {
        await connected({ ...done, errors: [...done.errors, done.notice].filter(Boolean) });
      } else {
        throw new Error(done.errors.join(" "));
      }
    });
    // eslint-disable-next-line react-hooks/exhaustive-deps -- Once for each sign-in.
  }, [flow]);

  // "Back" in the browser can bring this page back as it was left.
  useEffect(() => {
    const shown = (e) => e.persisted && setStep("");
    window.addEventListener("pageshow", shown);
    return () => window.removeEventListener("pageshow", shown);
  }, []);

  const signIn = async (which) => {
    setStep("leaving");
    setError("");
    try {
      const { url } = await api("/instagram/start", { method: "POST", body: { type: which, back } });
      beforeLeave?.();
      window.location.assign(url);
    } catch (e) {
      setError(e.message);
      setStep("");
    }
  };

  const reconnect = (a) => {
    if (a.way !== "token") return signIn(a.way === "instagram" ? "basic" : "advanced");
    setType("manual");
    return setAdding(true);
  };

  const create = async (source) => {
    const feed = await api("/feeds/start", { method: "POST", body: { source: Number(source) } });
    navigate(`/feeds/${feed.id}`);
  };

  const problem = error && (
    <p role="alert" className="m-0 rounded-lg border border-destructive/40 p-3 text-sm text-destructive">
      {error}
    </p>
  );

  return (
    <>
      <Dialog open onOpenChange={() => !busy && onClose()}>
        <DialogContent className="gap-5 sm:max-w-3xl">
          <DialogHeader className="text-left">
            <DialogTitle className="flex items-center gap-3 pr-6">
              <PlatformMark id="instagram" className="size-9 text-base" />
              {__("Instagram Configuration", "bizreview")}
            </DialogTitle>
            <DialogDescription>
              {mine.length
                ? sprintf(/* translators: %d: number of accounts. */ _n("%d account connected.", "%d accounts connected.", mine.length, "bizreview"), mine.length)
                : __("Choose the type of account to connect", "bizreview")}
            </DialogDescription>
          </DialogHeader>
          {step === "finishing" ? (
            <p role="status" className="m-0 flex items-center justify-center gap-2 py-16 text-sm text-muted-foreground">
              <Loader2 className="size-5 animate-spin" aria-hidden="true" /> {__("Connecting your account…", "bizreview")}
            </p>
          ) : (
            <>
              {!list && problem}
              {note && <p className="m-0 rounded-lg bg-muted p-3 text-sm text-foreground">{note}</p>}
              {mine.length > 0 && (
                <>
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <h3 className="m-0 text-sm font-semibold text-foreground">{__("Manage Instagram Accounts", "bizreview")}</h3>
                    {pages.some((p) => !p.connected) && (
                      <Button type="button" size="sm" variant="ghost" disabled={busy} onClick={() => setList({ items: pages, flow: "" })}>
                        <Plus /> {__("Add More Pages", "bizreview")}
                      </Button>
                    )}
                  </div>
                  <Accounts accounts={mine} busy={busy} onReconnect={reconnect} onRemove={onRemove} />
                  <Button type="button" variant="outline" className="w-full" aria-expanded={adding} disabled={busy} onClick={() => setAdding(!adding)}>
                    <Link2 /> {__("Connect More Accounts", "bizreview")}
                  </Button>
                </>
              )}
              {(adding || !mine.length) && (
                <Connect
                  type={type}
                  onType={(id) => {
                    setType(id);
                    setError("");
                  }}
                  busy={busy}
                  host={host}
                  onSignIn={signIn}
                  onManual={(body) => run("manual", async () => connected(await api("/instagram/manual", { method: "POST", body })))}
                />
              )}
              {mine.length > 0 && onRemove && (
                <CreatePanel
                  title={__("Let’s create an awesome feed to be added to your site!", "bizreview")}
                  text={__("It starts with a design that suits Instagram. You can change everything next.", "bizreview")}
                  label={__("Add New Feed", "bizreview")}
                  items={mine}
                  latest={latest}
                  onCreate={create}
                />
              )}
            </>
          )}
          <p className="m-0 flex flex-wrap gap-x-4 gap-y-1 border-t border-border pt-4 text-sm text-muted-foreground">
            {__("Need help?", "bizreview")}
            <a className={LINK} href="https://themeatelier.net/documentation/" target="_blank" rel="noreferrer">
              {__("Documentation", "bizreview")}
            </a>
            <a className={LINK} href={HELP_LINKS[1].href} target="_blank" rel="noreferrer">
              {HELP_LINKS[1].title}
            </a>
            <a className={LINK} href="https://themeatelier.net/terms-conditions/" target="_blank" rel="noreferrer">
              {__("Terms", "bizreview")}
            </a>
            <a className={LINK} href="https://themeatelier.net/privacy-policy/" target="_blank" rel="noreferrer">
              {__("Privacy policy", "bizreview")}
            </a>
          </p>
        </DialogContent>
      </Dialog>
      {list && (
        <PagesDialog
          items={list.items}
          notice={list.notice}
          busy={busy}
          error={error}
          onClose={() => {
            setList(null);
            setError("");
          }}
          onConnect={(ids) => run("pages", async () => connected(await api("/instagram/pages", { method: "POST", body: { flow: list.flow, ids } })))}
        />
      )}
      {step === "leaving" && <Leaving host={host} />}
    </>
  );
}
