import { useCallback, useEffect, useState } from "react";
import { Link, useSearchParams } from "react-router-dom";
import { Check, Download, ExternalLink, Eye, EyeOff, MessageSquareQuote, Pencil, Pin, PinOff, Plus, Star, Undo2 } from "lucide-react";

import { Empty, ListSkeleton, Page, PageHeader, Pager, SearchBox, Tabs, useDebounced } from "@/components/parts";
import SearchSelect from "@/components/fields/SearchSelect";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { useToast } from "@/hooks/use-toast";
import { api, qs } from "@/lib/api";
import { cn, saveFile } from "@/lib/utils";
import { __, sprintf } from "@/lib/i18n";
import { ImportedDialog } from "@/edition";

const VIEWS = [
  { key: "all", label: __("All", "bizreview") },
  { key: "shown", label: __("Shown", "bizreview") },
  { key: "waiting", label: __("Waiting", "bizreview") },
  { key: "hidden", label: __("Hidden", "bizreview") },
];

function Stars({ value }) {
  if (!value) return null;
  return (
    <span role="img" aria-label={sprintf(/* translators: %s: star rating. */ __("%s out of 5 stars", "bizreview"), value)} className="inline-flex gap-0.5">
      {[1, 2, 3, 4, 5].map((n) => (
        <Star key={n} className={cn("size-3.5", n <= Math.round(value) ? "text-amber-500" : "text-muted-foreground/40")} fill="currentColor" aria-hidden="true" />
      ))}
    </span>
  );
}

function Tag({ children }) {
  return <span className="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700 dark:bg-amber-500/15 dark:text-amber-400">{children}</span>;
}

function Review({ item, onAction, onEdit }) {
  const [busy, setBusy] = useState(false);
  const [open, setOpen] = useState(false);
  const long = item.text.length > 260;
  const act = async (action) => {
    setBusy(true);
    await onAction(item, action);
    setBusy(false);
  };
  return (
    <li className={cn("m-0 flex flex-wrap gap-4 border-b border-border px-4 py-4 last:border-b-0 sm:flex-nowrap sm:px-5", item.hidden && "bg-muted/40")}>
      {item.image ? (
        <img src={item.image} alt="" className="size-10 shrink-0 rounded-full object-cover" />
      ) : (
        <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-muted font-semibold text-muted-foreground" aria-hidden="true">
          {item.author.charAt(0).toUpperCase()}
        </span>
      )}
      <div className="min-w-0 flex-1 basis-60">
        <p className="m-0 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-sm">
          <span className="font-semibold text-foreground">{item.author}</span>
          <Stars value={item.rating} />
          {item.waiting && <Tag>{__("Waiting", "bizreview")}</Tag>}
          {item.hidden && <Tag>{__("Hidden", "bizreview")}</Tag>}
          {item.pinned && <Tag>{__("Shown first", "bizreview")}</Tag>}
        </p>
        <p className="m-0 mt-0.5 text-xs text-muted-foreground">{[item.date, item.provider, item.item, item.email].filter(Boolean).join(" · ")}</p>
        {item.text && (
          <p className="m-0 mt-2 text-sm break-words whitespace-pre-line text-foreground">
            {long && !open ? `${item.text.slice(0, 240).trimEnd()}… ` : `${item.text} `}
            {long && (
              <button type="button" className="cursor-pointer border-0 bg-transparent p-0 text-sm font-medium text-primary" aria-expanded={open} onClick={() => setOpen(!open)}>
                {open ? __("Show less", "bizreview") : __("Show more", "bizreview")}
              </button>
            )}
          </p>
        )}
      </div>
      <div className="flex shrink-0 items-start gap-1">
        {item.waiting ? (
          <Button size="sm" disabled={busy} onClick={() => act("approve")}>
            <Check /> {__("Approve", "bizreview")}
          </Button>
        ) : (
          <Button size="sm" variant="outline" disabled={busy} onClick={() => act(item.hidden ? "show" : "hide")}>
            {item.hidden ? <Eye /> : <EyeOff />} {item.hidden ? __("Show", "bizreview") : __("Hide", "bizreview")}
          </Button>
        )}
        {!item.waiting && (
          <Button
            size="icon"
            variant="ghost"
            disabled={busy}
            aria-pressed={item.pinned}
            title={item.pinned ? __("Stop showing first", "bizreview") : __("Show first", "bizreview")}
            aria-label={sprintf(/* translators: %s: reviewer name. */ __("Show the review by %s first", "bizreview"), item.author)}
            onClick={() => act(item.pinned ? "unpin" : "pin")}
          >
            {item.pinned ? <PinOff /> : <Pin />}
          </Button>
        )}
        {!item.waiting && !item.imported && (
          <Button size="icon" variant="ghost" disabled={busy} title={__("Unapprove", "bizreview")} aria-label={sprintf(/* translators: %s: reviewer name. */ __("Unapprove the review by %s", "bizreview"), item.author)} onClick={() => act("unapprove")}>
            <Undo2 />
          </Button>
        )}
        {item.imported && ImportedDialog && (
          <Button size="icon" variant="ghost" title={__("Edit", "bizreview")} aria-label={sprintf(/* translators: %s: reviewer name. */ __("Edit the review by %s", "bizreview"), item.author)} onClick={() => onEdit(item.id)}>
            <Pencil />
          </Button>
        )}
        {(item.edit || item.link) && <Button size="icon" variant="ghost" asChild>
          {item.edit ? (
            <Link to={item.edit} title={__("Edit", "bizreview")} aria-label={sprintf(/* translators: %s: reviewer name. */ __("Edit the review by %s", "bizreview"), item.author)}>
              <Pencil />
            </Link>
          ) : (
            <a href={item.link} title={__("Open in WooCommerce", "bizreview")} aria-label={sprintf(/* translators: %s: reviewer name. */ __("Open the review by %s in WooCommerce", "bizreview"), item.author)}>
              <ExternalLink />
            </a>
          )}
        </Button>}
      </div>
    </li>
  );
}

/** One CSV value. Spreadsheets run text that starts like a formula, so that gets an apostrophe. */
function csvCell(value) {
  const text = /^[=+\-@\t\r]/.test(value) ? `'${value}` : value;
  return /[",\n\r;]/.test(text) ? `"${text.replace(/"/g, '""')}"` : text;
}

/** Every stored review in one list. */
export default function Reviews() {
  const { toast } = useToast();
  const [params, setParams] = useSearchParams();
  const view = VIEWS.some((v) => v.key === params.get("view")) ? params.get("view") : "all";
  const page = Number(params.get("page")) || 1;
  const source = params.get("source") || "";
  const [editing, setEditing] = useState(0);
  const [exporting, setExporting] = useState(false);
  const [provider, setProvider] = useState("");
  const [rating, setRating] = useState("");
  const [search, setSearch] = useState("");
  const query = useDebounced(search);
  const [data, setData] = useState(null);
  const [error, setError] = useState("");

  const load = useCallback(() => api(`/inbox${qs({ page, view, provider, source, rating, search: query })}`), [page, view, provider, source, rating, query]);

  useEffect(() => {
    let cancelled = false;
    load()
      .then((d) => {
        if (cancelled) return;
        setData(d);
        setError("");
        // The last review of the last page is gone: show the page before.
        if (!d.items.length && d.total > 0) setParams({ ...(source && { source }), view, page: String(d.pages) }, { replace: true });
      })
      .catch((e) => !cancelled && setError(e.message));
    return () => {
      cancelled = true;
    };
  }, [load, view, source, setParams]);

  const act = async (item, action) => {
    try {
      await api(`/inbox/${item.id}`, { method: "POST", body: { action } });
      setData(await load());
    } catch (e) {
      toast({ title: __("Error", "bizreview"), description: e.message, variant: "destructive" });
    }
  };

  const closeEditor = useCallback(
    (changed) => {
      setEditing(0);
      if (changed === true) load().then(setData).catch(() => {});
    },
    [load],
  );

  const download = async () => {
    setExporting(true);
    try {
      const lines = [];
      for (let n = 1, more = true; more; n++) {
        const part = await api(`/inbox/export${qs({ page: n, view, provider, source, rating, search: query })}`);
        if (n === 1) lines.push(part.columns);
        lines.push(...part.rows);
        more = part.more;
      }
      // The mark at the start makes Excel read the file as UTF-8.
      saveFile(new Blob(["\ufeff", lines.map((row) => row.map((v) => csvCell(String(v))).join(",")).join("\r\n")], { type: "text/csv" }), "reviews.csv");
    } catch (e) {
      toast({ title: __("Error", "bizreview"), description: e.message, variant: "destructive" });
    }
    setExporting(false);
  };

  // A changed filter starts at the first page again.
  const filter = (set) => (value) => {
    set(value);
    if (page > 1) setParams({ ...(source && { source }), ...(view !== "all" && { view }) }, { replace: true });
  };

  const items = data?.items || [];
  const filtered = Boolean(query || provider || rating || source) || view !== "all";
  const add = (
    <Button asChild>
      <Link to="/reviews/new">
        <Plus /> {__("Add review", "bizreview")}
      </Link>
    </Button>
  );

  return (
    <Page>
      <PageHeader title={__("Reviews", "bizreview")} subtitle={__("Every review stored on your site. Live platforms do not allow storing theirs, so those only appear in widgets.", "bizreview")}>
        <div className="flex flex-wrap gap-2">
          {data?.total > 0 && (
            <Button variant="outline" onClick={download} disabled={exporting} title={__("Saves the reviews of the current list as a CSV file", "bizreview")}>
              <Download /> {exporting ? __("Exporting…", "bizreview") : __("Export", "bizreview")}
            </Button>
          )}
          {add}
        </div>
      </PageHeader>
      <Card className="gap-0 overflow-hidden rounded-lg p-0 shadow-sm">
        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border px-4 py-3">
          <Tabs label={__("Status", "bizreview")} tabs={VIEWS} value={view} counts={data?.counts} onChange={(v) => setParams({ ...(source && { source }), ...(v !== "all" && { view: v }) })} />
          <div className="flex flex-wrap items-center gap-2">
            {data && Object.keys(data.providers).length > 1 && (
              <div className="w-44">
                <SearchSelect clearable options={Object.entries(data.providers).map(([value, label]) => ({ value, label }))} value={provider} onChange={filter(setProvider)} placeholder={__("All platforms", "bizreview")} />
              </div>
            )}
            <div className="w-36">
              <SearchSelect clearable options={["5", "4", "3", "2", "1"].map((n) => ({ value: n, label: `${n} ★` }))} value={rating} onChange={filter(setRating)} placeholder={__("All ratings", "bizreview")} />
            </div>
            <SearchBox value={search} placeholder={__("Search reviews…", "bizreview")} onChange={filter(setSearch)} />
          </div>
        </div>
        {source && (
          <p className="m-0 flex flex-wrap items-center gap-2 border-b border-border bg-muted/50 px-5 py-2 text-sm text-foreground">
            {data?.source || __("One platform", "bizreview")}
            <button type="button" className="cursor-pointer border-0 bg-transparent p-0 font-medium text-primary underline underline-offset-2" onClick={() => setParams({})}>
              {__("Show all platforms", "bizreview")}
            </button>
          </p>
        )}
        {data?.copying && (
          <p role="status" className="m-0 border-b border-border bg-muted/50 px-5 py-2 text-sm text-muted-foreground">
            {__("Reviews are still being collected. Reload in a moment to see all of them.", "bizreview")}
          </p>
        )}
        {error ? (
          <p className="m-0 p-6 text-sm text-destructive">{error}</p>
        ) : !data ? (
          <ListSkeleton />
        ) : !items.length ? (
          <Empty
            icon={MessageSquareQuote}
            title={filtered ? __("Nothing found", "bizreview") : __("No reviews yet", "bizreview")}
            text={filtered ? __("Try another search or filter.", "bizreview") : __("Add reviews customers sent you by e-mail, on paper or on another site.", "bizreview")}
            action={filtered ? null : add}
          />
        ) : (
          <ul className="m-0 list-none p-0">
            {items.map((item) => (
              <Review key={item.id} item={item} onAction={act} onEdit={setEditing} />
            ))}
          </ul>
        )}
      </Card>
      {data && <Pager page={page} pages={data.pages} total={data.total} perPage={20} count={items.length} onPage={(p) => setParams({ ...(source && { source }), ...(view !== "all" && { view }), page: String(p) })} />}
      {editing > 0 && <ImportedDialog id={editing} onClose={closeEditor} />}
    </Page>
  );
}
