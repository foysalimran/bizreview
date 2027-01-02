import { useEffect, useMemo, useState } from "react";
import { Star } from "lucide-react";

import GooglePlaceForm from "@/components/GooglePlaceForm";
import PlatformForm, { cleanValues } from "@/components/PlatformForm";
import PlatformMark from "@/components/PlatformMark";
import { ProTag, UpgradeText } from "@/components/ProGate";
import { SearchBox, Tabs } from "@/components/parts";
import SignIn from "@/components/SignIn";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Skeleton } from "@/components/ui/skeleton";
import { useSignIn } from "@/hooks/useSignIn";
import { api } from "@/lib/api";
import { __, sprintf } from "@/lib/i18n";
import { asLink, mapsName, platformOf } from "@/lib/platformLink";

/** Every platform and how this edition can add it. */
export function usePlatforms() {
  const [data, setData] = useState(null);
  const [error, setError] = useState("");
  useEffect(() => {
    let cancelled = false;
    api("/platforms")
      .then((d) => {
        if (cancelled) return;
        const list = d.platforms.filter((p) => p.mode !== "woocommerce");
        if (d.custom) list.push({ id: "custom", name: __("Other platform", "bizreview"), group: "main", mode: "import", import: "custom", form: d.custom, fields: [] });
        setData({ ...d, platforms: list });
      })
      .catch((e) => !cancelled && setError(e.message));
    return () => {
      cancelled = true;
    };
  }, []);
  return { data, error };
}

const POPULAR = ["airbnb", "booking", "tripadvisor", "facebook"];

export const HOW = {
  google: __("Live connection", "bizreview"),
  api: __("Live connection", "bizreview"),
  import: __("Import", "bizreview"),
};

/**
 * Platforms that fit a search, a pasted link or a group. Live connections first.
 *
 * @param {Object} data  From usePlatforms().
 * @param {string} text  Search or link.
 * @param {string} group Group, or "all". A search looks everywhere.
 */
export function findPlatforms(data, text, group) {
  const q = text.trim().toLowerCase();
  const link = asLink(text);
  const found = link ? platformOf(link, data.platforms) || data.platforms.find((p) => p.id === "custom") : null;
  const rank = (p) => ({ google: 0, api: 1 })[p.mode] ?? (POPULAR.includes(p.id) ? 2 : 3);
  const list = data.platforms
    .filter((p) => (link ? p === found : q ? p.name.toLowerCase().includes(q) : group === "all" || p.group === group))
    .sort((a, b) => rank(a) - rank(b));
  return { link, found, list };
}

/** The platform the browser just signed in to, ready for PlatformDialog. */
export function signedInTo(data, signedIn) {
  const platform = signedIn && data?.platforms.find((p) => p.signIn === signedIn.app);
  return platform ? { ...platform, flow: signedIn.flow } : null;
}

/** Groups as tabs. */
export const groupTabs = (data) => [{ key: "all", label: __("All", "bizreview") }, ...Object.entries(data?.groups || {}).map(([key, label]) => ({ key, label }))];

/** All platforms: searchable, by group. A pasted link finds its platform. */
export function PlatformGrid({ data, onPick }) {
  const [search, setSearch] = useState("");
  const [group, setGroup] = useState("all");
  const tabs = useMemo(() => groupTabs(data), [data]);
  if (!data) return <Skeleton className="h-64 w-full rounded-lg" />;

  const q = search.trim().toLowerCase();
  const { link, found, list } = findPlatforms(data, search, group);
  const pick = (p) => onPick(link ? { ...p, link } : p);

  return (
    <div className="flex min-w-0 flex-col gap-4">
      <form
        onSubmit={(e) => {
          e.preventDefault();
          if (q && list.length) pick(list[0]);
        }}
      >
        <SearchBox large value={search} onChange={setSearch} placeholder={__("Paste the link to your page, or search a platform", "bizreview")} />
      </form>
      {!q && <Tabs label={__("Kind of platform", "bizreview")} tabs={tabs} value={group} onChange={setGroup} />}
      {found && (
        <p role="status" className="m-0 text-sm text-muted-foreground">
          {found.id === "custom"
            ? __("BizReview does not know this website, but you can still add its reviews:", "bizreview")
            : /* translators: %s: platform name. */ sprintf(__("This is a page on %s. Click to add it:", "bizreview"), found.name)}
        </p>
      )}
      {list.length ? (
        <ul className="m-0 grid list-none grid-cols-1 gap-3 p-0 min-[480px]:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
          {list.map((p) => (
            <li key={p.id} className="m-0">
              <button
                type="button"
                onClick={() => pick(p)}
                className="flex w-full cursor-pointer items-center gap-3 rounded-lg border border-border bg-card p-3 text-left transition hover:border-primary hover:shadow-sm focus-visible:ring-2 focus-visible:ring-ring"
              >
                <PlatformMark id={p.id} className="size-9 text-sm" />
                <span className="min-w-0">
                  <span className="block truncate text-sm font-medium text-foreground">{p.name}</span>
                  <span className="block text-xs text-muted-foreground">{p.mode === "locked" ? <ProTag className="ml-0" /> : HOW[p.mode]}</span>
                </span>
              </button>
            </li>
          ))}
        </ul>
      ) : (
        <p className="m-0 py-8 text-center text-sm text-muted-foreground">
          {link ? __("BizReview does not know this website. Add its reviews as your own reviews instead.", "bizreview") : __("No platform has this name. Add its reviews as your own reviews instead.", "bizreview")}
        </p>
      )}
    </div>
  );
}

/** These need an ID or a domain, not the link to the page. */
const NO_LINK = ["facebook", "judgeme"];

const textButton = "cursor-pointer self-start border-0 bg-transparent p-0 text-left text-sm font-medium text-primary underline underline-offset-2";

/**
 * Connect the chosen platform.
 *
 * @param {Object}   platform From /platforms, with "link" when one was pasted, or "flow" after a sign-in. Null while closed.
 * @param {string}   back     Route to come back to after a sign-in.
 * @param {Function} [beforeLeave] Called right before the page is left for a sign-in.
 * @param {Function} onDone   Gets { id, ids, names, place, imported, platform }.
 */
export function PlatformDialog({ platform, hasKey, back, beforeLeave, onClose, onDone }) {
  const [way, setWay] = useState("");
  useEffect(() => setWay(""), [platform]);
  const locked = !platform || platform.mode === "locked";
  const signIn = useSignIn(locked || platform.mode === "import" ? "" : platform.signIn);
  if (!platform) return null;

  const { mode, name, link = "" } = platform;
  const file = mode === "import" || way === "file";
  const signing = signIn.on && !way;
  const title = locked ? name : sprintf(file ? /* translators: %s: platform name. */ __("Add reviews from %s", "bizreview") : /* translators: %s: platform name. */ __("Connect %s", "bizreview"), name);
  let intro = __("The connection is checked before it is saved. Reviews are loaded live.", "bizreview");
  if (locked) intro = __("Part of BizReview Pro", "bizreview");
  else if (file) intro = __("Paste the link to your page. Next you add its reviews from a file or one by one.", "bizreview");
  else if (signing && mode === "google") intro = __("Shows up to 300 of your newest reviews. For the owner or a manager of the business.", "bizreview");
  else if (signing) intro = __("Sign in and pick your Page. Nothing to copy.", "bizreview");
  else if (mode === "google") intro = __("Find your business and click it. Google gives up to 5 reviews this way.", "bizreview");

  const submit = async (form) => {
    const done = await api("/sources/connect", { method: "POST", body: { provider: file ? platform.import : platform.id, name: form.name, values: cleanValues(form.values) } });
    onDone({ ...done, imported: file, platform });
  };

  const fields = file ? platform.form : platform.fields;
  const usable = link && (file || !NO_LINK.includes(platform.id));

  let body;
  if (locked) {
    body = <UpgradeText>{sprintf(/* translators: %s: platform name. */ __("With Pro you can show your %s reviews, and combine them with your other platforms in one widget.", "bizreview"), name)}</UpgradeText>;
  } else if (signIn.loading && !file) {
    body = <Skeleton className="h-12 w-full rounded-lg" />;
  } else if (signing) {
    body = <SignIn app={platform.signIn} back={back} flow={platform.flow} beforeLeave={beforeLeave} onDone={(done) => onDone({ ...done, platform })} />;
  } else if (mode === "google") {
    body = <GooglePlaceForm hasKey={hasKey} name={mapsName(link)} onDone={(done) => onDone({ ...done, platform })} />;
  } else {
    body = (
      <PlatformForm
        key={String(file)}
        fields={fields}
        values={usable ? { [fields[0].id]: link } : {}}
        now={Boolean(usable)}
        onSubmit={submit}
        submitLabel={file ? __("Continue", "bizreview") : __("Connect", "bizreview")}
        busyLabel={file ? "" : __("Checking the connection…", "bizreview")}
      />
    );
  }

  return (
    <Dialog open onOpenChange={onClose}>
      <DialogContent className="gap-5 sm:max-w-lg">
        <DialogHeader>
          <DialogTitle className="flex items-center gap-3">
            <PlatformMark id={platform.id} className="size-8 text-sm" />
            {title}
          </DialogTitle>
          <DialogDescription>{intro}</DialogDescription>
        </DialogHeader>
        {body}
        {!locked && !signIn.loading && (
          <div className="flex flex-col gap-2 empty:hidden">
            {signIn.on && (
              <button type="button" onClick={() => setWay(way ? "" : "key")} className={textButton}>
                {way ? __("Sign in instead", "bizreview") : mode === "google" ? __("Not the owner? Use your own Google API key", "bizreview") : __("Use an access token instead", "bizreview")}
              </button>
            )}
            {mode === "api" && platform.import && way !== "file" && (
              <button type="button" onClick={() => setWay("file")} className={textButton}>
                {signing ? __("Import the reviews from a file instead", "bizreview") : __("No key? Import the reviews from a file instead", "bizreview")}
              </button>
            )}
            {way === "file" && !signIn.on && (
              <button type="button" onClick={() => setWay("")} className={textButton}>
                {__("Use a live connection instead", "bizreview")}
              </button>
            )}
          </div>
        )}
      </DialogContent>
    </Dialog>
  );
}

/** "4.8 ★ (126)", or nothing when the platform gave no rating. */
export function Rated({ rating, count }) {
  if (!rating) return null;
  return (
    <span className="inline-flex items-center gap-1">
      {rating}
      <Star className="size-3.5 text-amber-500" fill="currentColor" aria-label={__("stars", "bizreview")} />
      {count > 0 && `(${Number(count).toLocaleString()})`}
    </span>
  );
}
