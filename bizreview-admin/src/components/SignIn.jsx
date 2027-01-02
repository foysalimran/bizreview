import { useCallback, useEffect, useRef, useState } from "react";
import { Loader2 } from "lucide-react";

import Leaving from "@/components/Leaving";
import { Button } from "@/components/ui/button";
import { finished } from "@/hooks/useInstagramReturn";
import { api } from "@/lib/api";
import { __, sprintf } from "@/lib/i18n";
import { cn } from "@/lib/utils";

const NAMES = { google: "Google", facebook: "Facebook", tiktok: "TikTok" };

/** Lines of businesses or Pages to choose from. */
function Choices({ data, busy, loading, onChoose, onCancel }) {
  const free = data.items.filter((c) => !c.connected);
  // One left, or all connected already: then this is a repair.
  const [picked, setPicked] = useState(free.length > 1 ? [] : (free.length ? free : data.items).slice(0, data.most).map((c) => c.id));
  const [search, setSearch] = useState("");
  const q = search.trim().toLowerCase();
  const items = data.items.filter((c) => !q || `${c.name} ${c.detail}`.toLowerCase().includes(q));
  const rest = free.slice(0, data.most).map((c) => c.id);
  const all = rest.length > 0 && rest.every((id) => picked.includes(id));
  const toggle = (id) => setPicked((p) => (p.includes(id) ? p.filter((x) => x !== id) : [...p, id]));
  return (
    <form
      className="flex min-w-0 flex-col gap-4"
      onSubmit={(e) => {
        e.preventDefault();
        onChoose(picked);
      }}
    >
      <fieldset className="m-0 min-w-0 border-0 p-0" disabled={busy}>
        <legend className="mb-2 p-0 text-sm font-medium text-foreground">{__("Which one do you want to show?", "bizreview")}</legend>
        {data.items.length > 8 && (
          <input
            type="search"
            className="mb-2 h-9 w-full rounded-md border border-border bg-background px-3 text-sm text-foreground"
            aria-label={__("Search by name or address", "bizreview")}
            placeholder={__("Search by name or address", "bizreview")}
            value={search}
            onChange={(e) => setSearch(e.target.value)}
          />
        )}
        {free.length > 1 && !q && (
          <label className="mb-2 flex cursor-pointer items-center gap-3 px-3 py-1 text-sm font-medium text-foreground">
            <input type="checkbox" className="!m-0" checked={all} onChange={() => setPicked(all ? [] : rest)} />
            {free.length > data.most ? sprintf(/* translators: %d: number. */ __("Select the first %d", "bizreview"), data.most) : __("Select all", "bizreview")}
          </label>
        )}
        <div className="flex max-h-72 flex-col gap-2 overflow-y-auto">
          {items.map((c) => (
            <label key={c.id} className="flex cursor-pointer items-center gap-3 rounded-lg border border-border p-3 hover:border-primary has-checked:border-primary has-checked:bg-primary/5">
              <input type="checkbox" className="!m-0" checked={picked.includes(c.id)} disabled={!picked.includes(c.id) && picked.length >= data.most} onChange={() => toggle(c.id)} />
              {c.avatar && <img src={c.avatar} alt="" className="size-9 shrink-0 rounded-full object-cover" referrerPolicy="no-referrer" onError={(e) => (e.currentTarget.style.visibility = "hidden")} />}
              <span className="min-w-0">
                <span className="block text-sm font-medium break-words text-foreground">{c.name}</span>
                <span className="block text-xs text-muted-foreground">{[c.detail, c.connected && __("already connected", "bizreview")].filter(Boolean).join(" · ")}</span>
              </span>
            </label>
          ))}
        </div>
      </fieldset>
      {data.notice && <p className="m-0 rounded-lg bg-muted p-3 text-sm text-foreground">{data.notice}</p>}
      <p className="m-0 text-xs text-muted-foreground">{__("If you change your password there or stop managing it, you may have to connect again.", "bizreview")}</p>
      <div className="grid grid-cols-2 gap-2">
        <Button type="button" variant="outline" size="lg" disabled={busy} onClick={onCancel}>
          {__("Cancel", "bizreview")}
        </Button>
        <Button type="submit" size="lg" disabled={busy || !picked.length}>
          {busy && <Loader2 className="animate-spin" />}
          {busy ? loading : __("Connect", "bizreview")}
        </Button>
      </div>
    </form>
  );
}

/**
 * Connect by signing in: the browser leaves this page, the owner agrees, and
 * it comes back to "back", where the same window opens again with "flow".
 *
 * @param {string}   app    google|facebook|tiktok.
 * @param {string}   [aim]  reviews|feed.
 * @param {string}   back   Route to come back to.
 * @param {string}   [flow] Sign-in the browser just came back from.
 * @param {string}   [color] Of the button.
 * @param {string}   [again] A sign-in of a moment ago: choose more from it.
 * @param {Function} [beforeLeave] Called right before the page is left.
 * @param {Function} [onChoosing] Told when the list of Pages is open, to clear the screen for it.
 * @param {Function} onDone Gets { id, ids, names, errors, more }.
 */
export default function SignIn({ app, aim = "reviews", back, flow: returned = "", color, again = "", beforeLeave, onChoosing, onDone }) {
  const loading = aim === "feed" ? __("Loading the posts…", "bizreview") : __("Loading the reviews…", "bizreview");
  const [step, setStep] = useState(returned && !finished.has(returned) ? "loading" : "idle");
  const [error, setError] = useState("");
  const [host, setHost] = useState("themeatelier.net");
  const [data, setData] = useState(null);
  const flow = useRef("");
  const name = NAMES[app];

  const choose = useCallback(
    async (ids) => {
      setStep("saving");
      setError("");
      try {
        const done = await api("/connect/choose", { method: "POST", body: { flow: flow.current, ids } });
        await onDone({ ...done, id: done.ids[0] });
      } catch (e) {
        setError(e.message);
        setStep("choose");
      }
    },
    [onDone],
  );

  const show = useCallback(
    async (single) => {
      setStep("loading");
      try {
        const found = await api(`/connect/choices?flow=${flow.current}`);
        setData(found);
        // Nothing to choose: connect it right away, unless a Page may be missing.
        if (single && found.items.length === 1 && !found.notice) choose([found.items[0].id]);
        else setStep("choose");
      } catch (e) {
        setError(e.message);
        setStep("idle");
      }
    },
    [choose],
  );

  useEffect(() => {
    if (!returned || finished.has(returned)) return;
    finished.add(returned);
    flow.current = returned;
    show(true);
    // eslint-disable-next-line react-hooks/exhaustive-deps -- Once for each sign-in; "show" is new on every render.
  }, [returned]);

  useEffect(() => {
    if (!again) return;
    flow.current = again;
    show(false);
    // eslint-disable-next-line react-hooks/exhaustive-deps -- Once for each sign-in; "show" is new on every render.
  }, [again]);

  const choosing = step === "choose" || (step === "saving" && data?.items.length > 1);
  useEffect(() => {
    onChoosing?.(choosing);
    // Closed in the middle: the next window starts complete.
    return () => onChoosing?.(false);
  }, [choosing, onChoosing]);

  // "Back" in the browser can bring this page back as it was left.
  useEffect(() => {
    const shown = (e) => e.persisted && setStep("idle");
    window.addEventListener("pageshow", shown);
    return () => window.removeEventListener("pageshow", shown);
  }, []);

  const start = async () => {
    setError("");
    setStep("starting");
    try {
      const { url } = await api("/connect/start", { method: "POST", body: { app, aim, back } });
      setHost(new URL(url).hostname);
      setStep("leaving");
      beforeLeave?.();
      window.location.assign(url);
    } catch (e) {
      setError(e.message);
      setStep("idle");
    }
  };
  const ready = ["idle", "starting", "leaving"].includes(step);

  return (
    <div className="flex min-w-0 flex-col gap-4" aria-live="polite">
      {ready && (
        <Button type="button" size="lg" disabled={step !== "idle"} className={cn("h-12 w-full text-base", color && "bg-(--brand) text-white hover:bg-(--brand) hover:opacity-90")} style={color && { "--brand": color }} onClick={start}>
          {step !== "idle" && <Loader2 className="animate-spin" />}
          {/* translators: %s: Google, Facebook or TikTok. */ sprintf(__("Connect %s Account", "bizreview"), name)}
        </Button>
      )}
      {(step === "loading" || (step === "saving" && data?.items.length === 1)) && (
        <p className="m-0 flex items-center gap-2 text-sm text-muted-foreground">
          <Loader2 className="size-4 animate-spin" /> {loading}
        </p>
      )}
      {choosing && <Choices data={data} busy={step === "saving"} loading={loading} onChoose={choose} onCancel={() => setStep("idle")} />}
      {error && (
        <p role="alert" className="m-0 text-sm font-medium text-destructive">
          {error}
        </p>
      )}
      {ready && (
        <p className="m-0 text-sm text-muted-foreground">
          {sprintf(/* translators: 1: address of a website, 2: Google, Facebook or TikTok. */ __("You will be redirected to %1$s, then to %2$s to approve access. The access is stored on your own website only.", "bizreview"), host, name)}
        </p>
      )}
      {step === "leaving" && <Leaving host={host} />}
    </div>
  );
}
