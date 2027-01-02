import { useEffect, useRef, useState } from "react";
import { useNavigate } from "react-router-dom";
import { CalendarDays, Check, Hash, Info, KeyRound, Link2, LogIn, Plus, RefreshCw, Trash2, X } from "lucide-react";

import CreatePanel from "@/components/CreatePanel";
import PlatformCard, { CARD_GRID } from "@/components/PlatformCard";
import PlatformForm, { cleanValues } from "@/components/PlatformForm";
import PlatformMark, { platformColor } from "@/components/PlatformMark";
import { ProTag, UpgradeText } from "@/components/ProGate";
import SignIn from "@/components/SignIn";
import { SearchBox } from "@/components/parts";
import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Skeleton } from "@/components/ui/skeleton";
import { useToast } from "@/hooks/use-toast";
import { useSignIns } from "@/hooks/useSignIn";
import { api } from "@/lib/api";
import { __, _n, sprintf } from "@/lib/i18n";
import { asLink } from "@/lib/platformLink";
import { cn } from "@/lib/utils";
import { HELP_LINKS } from "@/edition";

const HOSTS = {
  instagram: /(^|\.)instagram\.com$/,
  facebook: /(^|\.)(facebook\.com|fb\.com|fb\.me)$/,
  youtube: /(^|\.)(youtube\.com|youtu\.be)$/,
  tiktok: /(^|\.)tiktok\.com$/,
  x: /(^|\.)(x|twitter)\.com$/,
};

const NOTES = {
  instagram: __("Photos, videos and reels", "bizreview"),
  facebook: __("Posts of your Page", "bizreview"),
  youtube: __("Channel or playlist", "bizreview"),
  tiktok: __("Your videos", "bizreview"),
  x: __("Posts, formerly Twitter", "bizreview"),
};

const ICONS = { signin: LogIn, facebook: Link2, token: KeyRound, key: KeyRound, link: Link2, hashtag: Hash, calendar: CalendarDays };

const POINTS = {
  yes: { Icon: Check, color: "text-emerald-600 dark:text-emerald-400", label: "" },
  no: { Icon: X, color: "text-destructive", label: __("Not possible:", "bizreview") },
  info: { Icon: Info, color: "text-primary", label: __("Note:", "bizreview") },
};

const LINK = "font-medium text-primary underline underline-offset-2";

/**
 * A card for each network. A pasted link opens the right one.
 *
 * @param {Array}    networks From the server.
 * @param {Array}    accounts Connected accounts.
 * @param {string}   [search] Text of a search box outside; then none is shown here.
 * @param {Function} onPick   Gets the network, with "link" when one was pasted.
 */
export function NetworkCards({ networks, accounts, search, onPick }) {
  const [own, setOwn] = useState("");
  const text = search ?? own;
  const link = asLink(text);
  const host = link && new URL(link).hostname.toLowerCase();
  const found = link ? networks.find((n) => HOSTS[n.id]?.test(host)) : null;
  const q = text.trim().toLowerCase();
  const list = link ? [found].filter(Boolean) : networks.filter((n) => n.name.toLowerCase().includes(q));
  const pick = (n) => onPick(link ? { ...n, link } : n);
  return (
    <div className="flex min-w-0 flex-col gap-4">
      {search === undefined && (
        <form
          onSubmit={(e) => {
            e.preventDefault();
            if (found) pick(found);
          }}
        >
          <SearchBox large value={text} onChange={setOwn} placeholder={__("Paste the link to your profile or channel, or choose below", "bizreview")} />
        </form>
      )}
      {search === undefined && !list.length && (
        <p role="status" className="m-0 text-sm text-muted-foreground">
          {__("Posts from this website cannot be shown. Instagram, Facebook, YouTube, TikTok and X work.", "bizreview")}
        </p>
      )}
      <ul className={CARD_GRID}>
        {list.map((n) => {
          const mine = accounts.filter((a) => a.platform === n.id);
          return (
            <li key={n.id} className="m-0">
              <PlatformCard
                id={n.id}
                name={n.name}
                note={mine.length ? sprintf(/* translators: %d: number of accounts. */ _n("%d account", "%d accounts", mine.length, "bizreview"), mine.length) : NOTES[n.id]}
                connected={mine.length > 0}
                broken={mine.some((a) => a.error)}
                onClick={() => pick(n)}
              />
            </li>
          );
        })}
      </ul>
    </div>
  );
}

/** The ways to connect, as tabs. */
function Ways({ ways, value, onChange, on }) {
  const list = useRef(null);
  const move = (e) => {
    const step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
    if (!step) return;
    e.preventDefault();
    const at = (ways.findIndex((w) => w.id === value) + step + ways.length) % ways.length;
    onChange(ways[at].id);
    list.current.children[at].focus();
  };
  return (
    <div ref={list} role="tablist" aria-label={__("How to connect", "bizreview")} className="grid gap-2 min-[420px]:grid-cols-2 sm:auto-cols-fr sm:grid-flow-col sm:grid-cols-none" onKeyDown={move}>
      {ways.map((w) => {
        const Icon = ICONS[w.icon] || LogIn;
        const active = w.id === value;
        return (
          <button
            key={w.id}
            type="button"
            role="tab"
            id={`bizreview-way-${w.id}`}
            aria-controls="bizreview-way"
            aria-selected={active}
            tabIndex={active ? 0 : -1}
            onClick={() => onChange(w.id)}
            className={cn(
              "flex min-w-0 cursor-pointer items-center gap-2.5 rounded-lg border bg-card p-3 text-left transition focus-visible:ring-2 focus-visible:ring-ring",
              active ? "border-primary ring-1 ring-primary" : "border-border hover:border-muted-foreground/50",
            )}
          >
            <Icon className={cn("size-5 shrink-0", active ? "text-primary" : "text-muted-foreground")} aria-hidden="true" />
            <span className="min-w-0">
              <span className="block text-sm font-medium text-foreground">
                {w.title}
                {w.locked && <ProTag />}
              </span>
              <span className="block text-xs text-muted-foreground">{w.app && !on[w.app] ? __("Not available yet", "bizreview") : w.note}</span>
            </span>
          </button>
        );
      })}
    </div>
  );
}

/** A sign-in that does not work yet: say so, and lead to a way that does. */
function NotYet({ name, other, onWay, onCheck }) {
  const [state, setState] = useState("");
  const check = async () => {
    setState("busy");
    try {
      await onCheck();
      setState("same");
    } catch (e) {
      setState(e.message);
    }
  };
  return (
    <div className="flex flex-col items-start gap-4 rounded-lg bg-muted p-4">
      <div className="flex flex-col gap-1 text-sm">
        <p className="m-0 font-medium text-foreground">{/* translators: %s: name of a network. */ sprintf(__("Signing in with %s is not available yet", "bizreview"), name)}</p>
        <p className="m-0 text-muted-foreground">
          {other ? /* translators: %s: name of another way to connect. */ sprintf(__("You can connect now with: %s.", "bizreview"), other.title) : __("There is no other way to connect it at the moment.", "bizreview")}
        </p>
      </div>
      <div className="flex flex-wrap gap-2">
        {other && (
          <Button type="button" onClick={() => onWay(other.id)}>
            {other.title}
          </Button>
        )}
        <Button type="button" variant="outline" disabled={state === "busy"} onClick={check}>
          <RefreshCw className={state === "busy" ? "animate-spin" : ""} /> {__("Check again", "bizreview")}
        </Button>
      </div>
      <p role="status" className="m-0 text-sm text-muted-foreground empty:hidden">
        {state === "same" ? __("Checked just now: still not available.", "bizreview") : state !== "busy" && state}
      </p>
    </div>
  );
}

/** What the chosen way offers, and its button or form. */
function Way({ network, way, on, onCheck, again, alone, back, beforeLeave, onAlone, onWay, onDone }) {
  // A sign-in that does not work yet.
  const off = !way.locked && way.app && !on[way.app];
  let action;
  if (way.locked) {
    action = <UpgradeText>{way.locked}</UpgradeText>;
  } else if (off) {
    action = <NotYet name={network.name} other={network.ways.find((w) => !w.locked && (!w.app || on[w.app]))} onWay={onWay} onCheck={onCheck} />;
  } else if (way.app) {
    action = <SignIn app={way.app} aim="feed" back={back} flow={network.flow} beforeLeave={beforeLeave} color={platformColor(way.app)} again={again} onChoosing={onAlone} onDone={(done) => onDone({ id: String(done.id), names: done.names, errors: done.errors, more: done.more && { flow: done.more, way: way.id } })} />;
  } else {
    // A channel is found by its link, an account of X by its name.
    const first = way.fields[0].id;
    const usable = network.link && ["link", "username"].includes(first);
    action = (
      <PlatformForm
        bare
        fields={way.fields}
        values={usable ? { [first]: network.link } : {}}
        now={Boolean(usable) && way.fields.length === 1}
        onSubmit={async (sent) => {
          const done = await api("/feeds/connect", { method: "POST", body: { network: network.id, way: way.id, values: cleanValues(sent.values) } });
          onDone({ id: done.id, names: [done.name] });
        }}
        submitLabel={__("Connect", "bizreview")}
        busyLabel={__("Loading the posts…", "bizreview")}
      />
    );
  }
  return (
    <>
      {!alone && !off && way.points?.length > 0 && (
        <ul className="m-0 flex list-none flex-col gap-2 p-0 text-sm text-foreground">
          {way.points.map(([kind, text]) => {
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
      )}
      {action}
      {!alone && !off && way.info && <p className="m-0 rounded-lg bg-muted p-3 text-sm text-muted-foreground">{way.info}</p>}
    </>
  );
}

/** Connected accounts of a network. */
function Accounts({ network, accounts, checking, onCheck, onRemove, onRepair }) {
  return (
    <ul className="m-0 flex list-none flex-col gap-2 p-0">
      {accounts.map((a) => (
        <li key={a.id} className="m-0 rounded-lg border border-border p-3">
          <div className="flex flex-wrap items-center gap-3">
            {a.avatar ? <img src={a.avatar} alt="" className="size-10 shrink-0 rounded-full object-cover" referrerPolicy="no-referrer" /> : <PlatformMark id={a.platform} />}
            <span className="min-w-32 flex-1">
              <span className="block text-sm font-medium break-words text-foreground">{a.name}</span>
              <span className="block text-xs text-muted-foreground">
                {[
                  network.ways.find((w) => w.id === a.way)?.title || a.label,
                  a.followers && sprintf(/* translators: %s: number of followers. */ __("%s followers", "bizreview"), a.followers),
                ]
                  .filter(Boolean)
                  .join(" · ")}
              </span>
            </span>
            <span className="flex gap-1">
              <Button size="sm" variant="outline" disabled={checking === a.id} onClick={() => onCheck(a)}>
                <RefreshCw className={checking === a.id ? "animate-spin" : ""} /> {__("Load now", "bizreview")}
              </Button>
              <Button size="icon" variant="ghost" aria-label={sprintf(/* translators: %s: name of an account. */ __("Disconnect %s", "bizreview"), a.name)} onClick={() => onRemove(a)}>
                <Trash2 />
              </Button>
            </span>
          </div>
          {a.error && (
            <div className="mt-3 flex flex-wrap items-center gap-x-3 gap-y-2 border-t border-border pt-3 text-sm">
              <span className="min-w-48 flex-1 text-destructive">{a.error}</span>
              <Button size="sm" onClick={() => onRepair(a)}>
                {__("Connect again", "bizreview")}
              </Button>
            </div>
          )}
        </li>
      ))}
    </ul>
  );
}

/**
 * Everything about one network other than Instagram: its accounts, and every way to connect one.
 *
 * @param {Object}   network  From the server, with "link" when one was pasted, or "flow" after a sign-in. Null while closed.
 * @param {Array}    accounts Connected accounts. Without onRemove they are not listed.
 * @param {string}   back     Route to come back to after a sign-in.
 * @param {Function} [beforeLeave] Called right before the page is left for a sign-in.
 * @param {Function} onDone   Gets the id of the new account.
 */
export function NetworkDialog({ network, accounts = [], checking, back, beforeLeave, onClose, onDone, onCheck, onRemove }) {
  const [picked, setPicked] = useState("");
  const [adding, setAdding] = useState(false);
  const [done, setDone] = useState(null);
  // Sign-in of a moment ago that has more Pages to offer.
  const [again, setAgain] = useState(false);
  // The list of Pages is open.
  const [alone, setAlone] = useState(false);
  const { toast } = useToast();
  const navigate = useNavigate();
  const id = network?.id;
  const flow = network?.flow || "";
  useEffect(() => {
    setPicked(flow ? "signin" : "");
    setAdding(Boolean(flow));
    setDone(null);
    setAgain(false);
  }, [id, flow]);
  const signIns = useSignIns(Boolean(network?.ways.some((w) => w.app)));
  if (!network) return null;

  const { name, ways } = network;
  const mine = onRemove ? accounts.filter((a) => a.platform === id) : [];
  const choosing = adding || !mine.length || Boolean(network.link);
  // The first way that works is open; the others stay in sight.
  const way = ways.find((w) => w.id === picked) || ways.find((w) => !w.locked && (!w.app || signIns.on[w.app])) || ways[0];

  const finish = async (result) => {
    // The list with the new account has to be there before it is shown.
    await onDone(result.id);
    if (!onRemove) return;
    toast({
      title: sprintf(/* translators: %s: name of a network. */ __("%s is connected", "bizreview"), name),
      description: (result.names || []).filter(Boolean).join(", "),
    });
    setDone(result);
    setPicked("");
    setAdding(false);
    setAgain(false);
  };

  const create = async (source) => {
    const feed = await api("/feeds/start", { method: "POST", body: { source: Number(source) } });
    navigate(`/feeds/${feed.id}`);
  };

  const intro = mine.length
    ? sprintf(/* translators: %d: number of accounts. */ _n("%d account connected.", "%d accounts connected.", mine.length, "bizreview"), mine.length)
    : __("Choose how to connect. The connection is checked before it is saved.", "bizreview");

  return (
    <Dialog open onOpenChange={onClose}>
      <DialogContent className={cn("gap-5", ways.length > 2 ? "sm:max-w-3xl" : "sm:max-w-xl")}>
        <DialogHeader className="text-left">
          <DialogTitle className="flex items-center gap-3 pr-6">
            <PlatformMark id={id} className="size-9 text-base" />
            {/* translators: %s: name of a network. */ sprintf(__("%s Configuration", "bizreview"), name)}
          </DialogTitle>
          <DialogDescription>{intro}</DialogDescription>
        </DialogHeader>
        {!choosing && (
          <>
            {done?.errors?.length > 0 && (
              <p role="alert" className="m-0 text-sm text-destructive">
                {done.errors.join(" ")}
              </p>
            )}
            {done?.more && (
              <button
                type="button"
                className={cn(LINK, "-mb-3 cursor-pointer justify-self-end border-0 bg-transparent p-0 text-sm")}
                onClick={() => {
                  setPicked(done.more.way);
                  setAgain(true);
                  setAdding(true);
                }}
              >
                {__("Add more from this sign-in", "bizreview")}
              </button>
            )}
            <Accounts
              network={network}
              accounts={mine}
              checking={checking}
              onCheck={onCheck}
              onRemove={onRemove}
              onRepair={(a) => {
                setPicked(a.way);
                setAdding(true);
              }}
            />
            <Button type="button" variant="outline" className="w-full" onClick={() => setAdding(true)}>
              <Plus /> {__("Connect another account", "bizreview")}
            </Button>
            <CreatePanel
              title={__("Now show the posts on your site", "bizreview")}
              text={__("The feed is created with a design that suits the network. You can change everything next.", "bizreview")}
              label={__("Create a feed", "bizreview")}
              items={mine}
              latest={done?.id}
              onCreate={create}
            />
          </>
        )}
        {choosing && (
          <>
            {signIns.loading ? (
              <Skeleton className="h-64 w-full rounded-lg" />
            ) : (
              <>
                {ways.length > 1 && !alone && <Ways ways={ways} value={way.id} onChange={setPicked} on={signIns.on} />}
                <div key={way.id} id="bizreview-way" role={ways.length > 1 && !alone ? "tabpanel" : undefined} aria-labelledby={ways.length > 1 && !alone ? `bizreview-way-${way.id}` : undefined} className="flex min-w-0 flex-col gap-5">
                  <Way network={network} way={way} on={signIns.on} onCheck={signIns.check} again={again && way.id === done?.more?.way ? done.more.flow : ""} alone={alone} back={back} beforeLeave={beforeLeave} onAlone={setAlone} onWay={setPicked} onDone={finish} />
                </div>
              </>
            )}
            {adding && mine.length > 0 && (
              <button type="button" className={cn(LINK, "cursor-pointer justify-self-start border-0 bg-transparent p-0 text-sm")}
                onClick={() => {
                  setAdding(false);
                  setAgain(false);
                }}
              >
                {__("Back to the accounts", "bizreview")}
              </button>
            )}
          </>
        )}
        <p className="m-0 flex flex-wrap gap-x-4 gap-y-1 border-t border-border pt-4 text-sm text-muted-foreground">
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
  );
}
