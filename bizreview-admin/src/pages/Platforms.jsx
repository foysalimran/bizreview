import { useEffect, useState } from "react";
import { Link, useLocation, useNavigate } from "react-router-dom";
import { FileUp, Pencil, Plus, RefreshCw, Trash2 } from "lucide-react";

import { HOW, PlatformDialog, Rated, findPlatforms, groupTabs, signedInTo, usePlatforms } from "@/components/AddPlatform";
import ConfirmDialog from "@/components/ConfirmDialog";
import CreatePanel from "@/components/CreatePanel";
import PlatformCard, { CARD_GRID } from "@/components/PlatformCard";
import PlatformForm, { cleanValues } from "@/components/PlatformForm";
import PlatformMark from "@/components/PlatformMark";
import SocialNetworks from "@/components/SocialNetworks";
import { Page, PageHeader, SearchBox, Section, Tabs } from "@/components/parts";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Skeleton } from "@/components/ui/skeleton";
import { useSignInReturn } from "@/hooks/useSignInReturn";
import { useToast } from "@/hooks/use-toast";
import { api } from "@/lib/api";
import { __, _n, sprintf } from "@/lib/i18n";
import { ImportDialog } from "@/edition";

function SourceRow({ source, onEdit, onImport, onDelete }) {
  const { toast } = useToast();
  const [busy, setBusy] = useState(false);
  const [place, setPlace] = useState(null);
  const { kind, stats } = source;
  const title = source.name || source.label;

  const check = async () => {
    setBusy(true);
    try {
      setPlace(await api(`/sources/${source.id}/check`, { method: "POST" }));
    } catch (e) {
      setPlace(null);
      toast({ title: __("The connection does not work", "bizreview"), description: e.message, variant: "destructive" });
    }
    setBusy(false);
  };

  let status;
  if (place) status = <Rated {...place} />;
  else if (stats) status = stats.count ? <Rated {...stats} /> : __("No reviews yet", "bizreview");
  else status = source.max ? sprintf(/* translators: %d: number of reviews. */ __("Live, up to %d reviews", "bizreview"), source.max) : __("Live", "bizreview");

  return (
    <li className="m-0 flex flex-wrap items-center gap-3 rounded-lg border border-border p-3">
      <PlatformMark id={source.platform} />
      <div className="min-w-40 flex-1">
        <h3 className="m-0 text-sm font-medium break-words text-foreground">{title}</h3>
        <p className="m-0 mt-0.5 flex flex-wrap gap-x-1 text-xs text-muted-foreground" aria-live="polite">
          {title !== source.label && source.account && !source.name.includes(source.account) && <span className="break-all">{source.account} ·</span>}
          {status}
          {source.widgets > 0 && (
            <span>
              {"· "}
              {/* translators: %d: number of widgets. */ sprintf(_n("%d widget", "%d widgets", source.widgets, "bizreview"), source.widgets)}
            </span>
          )}
        </p>
      </div>
      <div className="flex flex-wrap items-center gap-1">
        {kind === "api" && (
          <Button size="sm" variant="outline" onClick={check} disabled={busy}>
            <RefreshCw className={busy ? "animate-spin" : ""} /> {__("Check", "bizreview")}
          </Button>
        )}
        {kind === "import" && (
          <Button size="sm" variant="outline" onClick={() => onImport(source)}>
            <FileUp /> {__("Add reviews", "bizreview")}
          </Button>
        )}
        {kind !== "api" && (
          <Button size="sm" variant="ghost" asChild>
            <Link to={source.provider === "own" ? "/reviews/own" : kind === "import" ? `/reviews?source=${source.id}` : "/reviews"}>{__("See reviews", "bizreview")}</Link>
          </Button>
        )}
        {kind === "import" && (
          <Button size="icon" variant="ghost" aria-label={sprintf(/* translators: %s: source name. */ __("Edit %s", "bizreview"), title)} onClick={() => onEdit(source)}>
            <Pencil />
          </Button>
        )}
        {kind !== "site" && (
          <Button size="icon" variant="ghost" aria-label={sprintf(/* translators: %s: source name. */ __("Remove %s", "bizreview"), title)} onClick={() => onDelete(source)}>
            <Trash2 />
          </Button>
        )}
      </div>
    </li>
  );
}

/** What is connected of one review platform, and the way to a widget. */
function ManageDialog({ platform, sources, latest, errors, onClose, onAdd, ...actions }) {
  const navigate = useNavigate();
  if (!platform || !sources.length) return null;
  const create = async (id) => {
    const source = sources.find((s) => s.id === id);
    const widget = await api("/widgets", { method: "POST", body: { title: source.name || source.label, settings: { source: id } } });
    navigate(`/widgets/${widget.id}`);
  };
  return (
    <Dialog open onOpenChange={onClose}>
      <DialogContent className="gap-5 sm:max-w-2xl">
        <DialogHeader className="text-left">
          <DialogTitle className="flex items-center gap-3 pr-6">
            <PlatformMark id={platform.id} className="size-9 text-base" />
            {platform.name}
          </DialogTitle>
          <DialogDescription>
            {sources[0].kind === "site"
              ? __("These reviews are on your website already.", "bizreview")
              : /* translators: %d: number of connected businesses. */ sprintf(_n("%d connected.", "%d connected.", sources.length, "bizreview"), sources.length)}
          </DialogDescription>
        </DialogHeader>
        {errors?.length > 0 && (
          <p role="alert" className="m-0 text-sm text-destructive">
            {errors.join(" ")}
          </p>
        )}
        <ul className="m-0 flex list-none flex-col gap-2 p-0">
          {sources.map((s) => (
            <SourceRow key={s.id} source={s} {...actions} />
          ))}
        </ul>
        {platform.mode !== "site" && (
          <Button type="button" variant="outline" className="w-full" onClick={onAdd}>
            <Plus /> {__("Connect another one", "bizreview")}
          </Button>
        )}
        <CreatePanel
          title={__("Now show the reviews on your site", "bizreview")}
          text={__("The widget is created with a simple design. You can change everything next.", "bizreview")}
          label={__("Create a widget", "bizreview")}
          items={sources.map((s) => ({ id: s.id, name: s.name || s.label }))}
          latest={latest}
          onCreate={create}
        />
      </DialogContent>
    </Dialog>
  );
}

const TABS = [
  { key: "all", label: __("All platforms", "bizreview") },
  { key: "feeds", label: __("Social feeds", "bizreview") },
  { key: "reviews", label: __("Business reviews", "bizreview") },
];

/** So many cards at first; the rest after a click. */
const FEW = 16;

/** Every network and review platform: what is connected, and everything that can be. */
export default function Platforms() {
  const { toast } = useToast();
  const platforms = usePlatforms();
  const [data, setData] = useState(null);
  const [error, setError] = useState("");
  const [adding, setAdding] = useState(null);
  // Id of the platform whose window is open, and what was connected in it just now.
  const [open, setOpen] = useState("");
  const [fresh, setFresh] = useState(null);
  const wanted = useLocation().state?.tab;
  const [tab, setTab] = useState(TABS.some((t) => t.key === wanted) ? wanted : "all");
  const [group, setGroup] = useState("all");
  const [search, setSearch] = useState("");
  const [all, setAll] = useState(false);
  const [editing, setEditing] = useState(null);
  const [importing, setImporting] = useState(null);
  const [deleting, setDeleting] = useState(null);

  useEffect(() => {
    let cancelled = false;
    api("/sources")
      .then((d) => !cancelled && setData(d))
      .catch((e) => !cancelled && setError(e.message));
    return () => {
      cancelled = true;
    };
  }, []);

  // Back from a sign-in, the window opens by itself.
  const signedIn = useSignInReturn("reviews");
  const returned = signedInTo(platforms.data, signedIn);
  const returnedFlow = returned?.flow;
  useEffect(() => {
    if (returnedFlow) setAdding(returned);
    // eslint-disable-next-line react-hooks/exhaustive-deps -- Once for each sign-in.
  }, [returnedFlow]);

  const run = async (path, method) => {
    try {
      const next = await api(path, { method });
      setData(next);
      return next;
    } catch (e) {
      toast({ title: __("Error", "bizreview"), description: e.message, variant: "destructive" });
      return null;
    }
  };

  const added = async (done) => {
    const next = await run("/sources", "GET");
    setAdding(null);
    setSearch("");
    if (done.imported) {
      if (next) setImporting(next.items.find((s) => s.id === done.id));
      return;
    }
    toast({
      title: /* translators: %s: platform name. */ sprintf(__("%s is connected", "bizreview"), done.platform.name),
      description: (done.names || [done.place?.name]).filter(Boolean).join(", "),
    });
    setFresh(done);
    setOpen(done.platform.id);
  };

  const failed = error || platforms.error;
  const ready = data && platforms.data;
  const mine = (p) => (data ? data.items.filter((s) => s.platform === p.id) : []);
  let cards = [];
  let link = "";
  let own = [];
  if (ready) {
    const known = platforms.data.platforms;
    const match = findPlatforms(platforms.data, search, group);
    link = match.link;
    // Reviews of the site itself are always there and need no connection.
    own = data.items.filter((s) => !known.some((p) => p.id === s.platform)).map((s) => ({ id: s.platform, name: s.label, mode: "site" }));
    const q = search.trim().toLowerCase();
    const site = link || (!q && group !== "all") ? [] : own.filter((p) => p.name.toLowerCase().includes(q));
    const used = (p) => (mine(p).length ? 0 : 1);
    cards = [...site, ...[...match.list].sort((a, b) => used(a) - used(b))];
  }
  const shown = all || search.trim() || group !== "all" ? cards : cards.slice(0, FEW);
  const current = open && ready ? [...own, ...platforms.data.platforms].find((p) => p.id === open) : null;

  const pick = (p) => {
    setFresh(null);
    if (link) setAdding({ ...p, link });
    else if (mine(p).length) setOpen(p.id);
    else setAdding(p);
  };

  return (
    <Page>
      <PageHeader title={__("Platforms", "bizreview")} subtitle={__("Connect where your posts and reviews are. A click on a card is enough to start.", "bizreview")} />
      <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
        <Card className="rounded-lg p-1.5 shadow-sm">
          <Tabs label={__("Kind of platform", "bizreview")} tabs={TABS} value={tab} onChange={setTab} />
        </Card>
        <div className="w-full md:w-96">
          <SearchBox large value={search} onChange={setSearch} placeholder={__("Search, or paste the link to your page", "bizreview")} />
        </div>
      </div>
      {failed && <p className="m-0 mb-4 text-sm text-destructive">{failed}</p>}
      <div className="flex flex-col gap-5">
        {tab !== "reviews" && (
          <Section title={__("Social feeds", "bizreview")}>
            <SocialNetworks search={search} />
          </Section>
        )}
        {tab !== "feeds" && (
          <Section title={__("Business reviews", "bizreview")}>
            {!ready && !failed && <Skeleton className="h-64 w-full rounded-lg" />}
            {ready && (
              <>
                {!search.trim() && <Tabs label={__("Kind of business", "bizreview")} tabs={groupTabs(platforms.data)} value={group} onChange={setGroup} />}
                {shown.length > 0 ? (
                  <ul className={CARD_GRID}>
                    {shown.map((p) => {
                      const sources = mine(p);
                      return (
                        <li key={p.id} className="m-0">
                          <PlatformCard
                            id={p.id}
                            name={p.name}
                            note={
                              p.mode === "site"
                                ? __("On your website", "bizreview")
                                : sources.length
                                  ? /* translators: %d: number of connected businesses. */ sprintf(_n("%d connected", "%d connected", sources.length, "bizreview"), sources.length)
                                  : p.mode === "locked"
                                    ? __("Reviews", "bizreview")
                                    : HOW[p.mode]
                            }
                            locked={p.mode === "locked"}
                            connected={sources.length > 0}
                            onClick={() => pick(p)}
                          />
                        </li>
                      );
                    })}
                  </ul>
                ) : (
                  <p className="m-0 py-4 text-sm text-muted-foreground">
                    {link ? __("BizReview does not know this website. Add its reviews as your own reviews instead.", "bizreview") : __("No review platform has this name. Add its reviews as your own reviews instead.", "bizreview")}
                  </p>
                )}
                <div className="flex flex-wrap items-center justify-between gap-3">
                  {shown.length < cards.length ? (
                    <Button type="button" variant="outline" onClick={() => setAll(true)}>
                      {/* translators: %d: number of platforms. */ sprintf(__("Show all %d", "bizreview"), cards.length)}
                    </Button>
                  ) : (
                    <span />
                  )}
                  <p className="m-0 text-sm text-muted-foreground">
                    {__("Reviews missing?", "bizreview")}{" "}
                    <button
                      type="button"
                      className="cursor-pointer border-0 bg-transparent p-0 font-medium text-primary underline underline-offset-2"
                      onClick={async () => (await run("/sources/rebuild", "POST")) && toast({ title: __("The review list is being refreshed.", "bizreview") })}
                    >
                      {__("Refresh the list", "bizreview")}
                    </button>
                  </p>
                </div>
              </>
            )}
          </Section>
        )}
      </div>

      <ManageDialog
        platform={current}
        sources={current ? mine(current) : []}
        latest={fresh?.id}
        errors={fresh?.errors}
        onClose={() => setOpen("")}
        onAdd={() => {
          setOpen("");
          setAdding(current);
        }}
        onEdit={setEditing}
        onImport={(source) => {
          setOpen("");
          setImporting(source);
        }}
        onDelete={setDeleting}
      />
      <PlatformDialog platform={adding} hasKey={Boolean(data?.hasKey)} back="/platforms" onClose={() => setAdding(null)} onDone={added} />
      {editing && (
        <Dialog open onOpenChange={() => setEditing(null)}>
          <DialogContent className="gap-5 sm:max-w-lg">
            <DialogHeader>
              <DialogTitle>{sprintf(/* translators: %s: source name. */ __("Edit %s", "bizreview"), editing.name || editing.label)}</DialogTitle>
              <DialogDescription>{__("Shown in the header of your widgets.", "bizreview")}</DialogDescription>
            </DialogHeader>
            <PlatformForm
              open
              fields={editing.fields}
              values={editing.settings}
              name={editing.name}
              onSubmit={async (form) => {
                setData(await api(`/sources/${editing.id}`, { method: "POST", body: { name: form.name, values: cleanValues(form.values) } }));
                setEditing(null);
              }}
            />
          </DialogContent>
        </Dialog>
      )}
      {importing && ImportDialog && (
        <ImportDialog
          source={importing}
          onClose={() => {
            setOpen(importing.platform);
            setImporting(null);
            run("/sources", "GET");
          }}
        />
      )}
      <ConfirmDialog
        open={Boolean(deleting)}
        onOpenChange={() => setDeleting(null)}
        onConfirm={() => {
          run(`/sources/${deleting.id}`, "DELETE");
          setDeleting(null);
        }}
        confirmLabel={__("Remove", "bizreview")}
        title={__("Remove this platform?", "bizreview")}
        description={[
          deleting?.kind === "import" && deleting.stats?.count
            ? /* translators: %d: number of reviews. */
              sprintf(_n("Its %d imported review is deleted too.", "Its %d imported reviews are deleted too.", deleting.stats.count, "bizreview"), deleting.stats.count)
            : "",
          deleting?.widgets
            ? /* translators: %d: number of widgets. */
              sprintf(_n("%d widget uses it and will show nothing from it any more.", "%d widgets use it and will show nothing from it any more.", deleting.widgets, "bizreview"), deleting.widgets)
            : __("Your settings and classic shortcodes are not changed.", "bizreview"),
          deleting?.provider === "google_business" ? __("To end the access as well, remove BizReview under “Third-party connections” in your Google account.", "bizreview") : "",
        ]
          .filter(Boolean)
          .join(" ")}
      />
    </Page>
  );
}
