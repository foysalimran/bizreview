import { useCallback, useEffect, useState } from "react";
import { Link, useSearchParams } from "react-router-dom";
import { Plus, RotateCcw, Star, Trash2 } from "lucide-react";

import ConfirmDialog from "@/components/ConfirmDialog";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { StatusPill } from "@/components/RecordChips";
import { Empty, ListSkeleton, Page, PageHeader, Pager, SearchBox, Tabs, useDebounced } from "@/components/parts";
import { useToast } from "@/hooks/use-toast";
import { api, qs } from "@/lib/api";
import { __, _n, sprintf } from "@/lib/i18n";

const config = window.bizreviewAdmin || {};

const PLATFORMS = { google: "Google", facebook: "Facebook", yelp: "Yelp", trustpilot: "Trustpilot" };

/** Platform as text: its own name for "other". */
export function platformName(item) {
  return PLATFORMS[item.platform] || (item.platform ? __("Other", "bizreview") : "—");
}

/**
 * The list of the site’s own reviews or of badges.
 *
 * @param {"reviews"|"badges"} type
 * @param {object}   text     Labels: title, subtitle, add, search, empty, emptyText.
 * @param {object}   [back]   Link above the title: { to, label }.
 * @param {Array}    columns  [{ key, label, render(item), className }].
 * @param {object}   [filter] Extra query parameters.
 * @param {Element}  [filterControl] Control shown next to the search box.
 * @param {Function} [bulk]   (run) => control for the selected entries; run(action, more).
 */
export default function RecordList({ type, icon, text, columns, filter = {}, filterControl, bulk, back }) {
  const { toast } = useToast();
  const [params, setParams] = useSearchParams();
  const status = params.get("status") || "all";
  const page = Number(params.get("page")) || 1;
  const [search, setSearch] = useState(params.get("search") || "");
  const query = useDebounced(search);
  const [data, setData] = useState(null);
  const [error, setError] = useState("");
  const [selected, setSelected] = useState([]);
  const [deleting, setDeleting] = useState(null);

  const filterKey = JSON.stringify(filter);
  const load = useCallback(async () => {
    const d = await api(`/records/${type}${qs({ page, status, search: query, ...JSON.parse(filterKey) })}`);
    return d;
  }, [type, page, status, query, filterKey]);

  useEffect(() => {
    let cancelled = false;
    load()
      .then((d) => {
        if (cancelled) return;
        setData(d);
        setError("");
        setSelected([]);
        // The last entry of the last page is gone: show the page before.
        if (!d.items.length && d.total > 0 && page > 1) setParams({ status, page: String(d.pages) }, { replace: true });
      })
      .catch((e) => !cancelled && setError(e.message));
    return () => {
      cancelled = true;
    };
  }, [load, page, status, setParams]);

  const run = async (action, ids, more = {}) => {
    setDeleting(null);
    try {
      const { done } = await api(`/records/${type}/bulk`, { method: "POST", body: { action, ids, ...more } });
      const messages = {
        /* translators: %d: number of entries. */
        trash: _n("%d entry moved to the trash.", "%d entries moved to the trash.", done, "bizreview"),
        /* translators: %d: number of entries. */
        restore: _n("%d entry restored.", "%d entries restored.", done, "bizreview"),
        /* translators: %d: number of entries. */
        delete: _n("%d entry deleted.", "%d entries deleted.", done, "bizreview"),
      };
      /* translators: %d: number of entries. */
      const changed = _n("%d entry updated.", "%d entries updated.", done, "bizreview");
      toast({ title: sprintf(messages[action] || changed, done) });
      setData(await load());
      setSelected([]);
    } catch (e) {
      toast({ title: __("Error", "bizreview"), description: e.message, variant: "destructive" });
    }
  };

  // Without a trash WordPress deletes at once, so ask first.
  const remove = (ids) => (status === "trash" || config.trashOff ? setDeleting(ids) : run("trash", ids));

  const items = data?.items || [];
  const allSelected = items.length > 0 && selected.length === items.length;
  const tabs = [
    { key: "all", label: __("All", "bizreview") },
    { key: "publish", label: __("Published", "bizreview") },
    { key: "draft", label: __("Drafts", "bizreview") },
    { key: "trash", label: __("Trash", "bizreview") },
  ];
  const addButton = (
    <Button asChild>
      <Link to={`/${type}/new`}>
        <Plus /> {text.add}
      </Link>
    </Button>
  );
  const filtered = Boolean(query) || Object.values(filter).some(Boolean) || status !== "all";

  return (
    <Page>
      <PageHeader title={text.title} subtitle={text.subtitle} back={back}>
        {addButton}
      </PageHeader>
      <Card className="gap-0 overflow-hidden rounded-lg p-0 shadow-sm">
        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border px-4 py-3">
          <Tabs
            label={__("Status", "bizreview")}
            tabs={tabs}
            value={status}
            counts={data?.counts}
            onChange={(s) => setParams(s === "all" ? {} : { status: s })}
          />
          <div className="flex flex-wrap items-center gap-2">
            {filterControl}
            <SearchBox
              value={search}
              placeholder={text.search}
              onChange={(v) => {
                setSearch(v);
                if (page > 1) setParams({ status }, { replace: true });
              }}
            />
          </div>
        </div>

        {selected.length > 0 && (
          <div className="flex flex-wrap items-center gap-2 border-b border-border bg-muted/50 px-4 py-2 text-sm">
            <span className="mr-2 font-medium text-foreground">
              {
                /* translators: %d: number of selected entries. */
                sprintf(_n("%d selected", "%d selected", selected.length, "bizreview"), selected.length)
              }
            </span>
            {status === "trash" ? (
              <Button size="sm" variant="outline" onClick={() => run("restore", selected)}>
                <RotateCcw /> {__("Restore", "bizreview")}
              </Button>
            ) : (
              <>
                <Button size="sm" variant="outline" onClick={() => run("publish", selected)}>
                  {__("Publish", "bizreview")}
                </Button>
                <Button size="sm" variant="outline" onClick={() => run("draft", selected)}>
                  {__("Move to drafts", "bizreview")}
                </Button>
                {bulk?.((action, more) => run(action, selected, more))}
              </>
            )}
            <Button size="sm" variant="outline" onClick={() => remove(selected)}>
              <Trash2 /> {status === "trash" || config.trashOff ? __("Delete permanently", "bizreview") : __("Move to trash", "bizreview")}
            </Button>
          </div>
        )}

        {error ? (
          <p className="m-0 p-6 text-sm text-destructive">{error}</p>
        ) : !data ? (
          <ListSkeleton />
        ) : !items.length ? (
          <Empty
            icon={icon}
            title={filtered ? __("Nothing found", "bizreview") : text.empty}
            text={filtered ? __("Try another search or status.", "bizreview") : text.emptyText}
            action={filtered ? null : addButton}
          />
        ) : (
          <div className="relative overflow-x-auto">
            <table className="w-full border-collapse text-sm">
              <thead>
                <tr className="border-b border-border bg-muted/40 text-left text-xs text-muted-foreground">
                  <th scope="col" className="w-10 px-4 py-3">
                    <input
                      type="checkbox"
                      className="m-0"
                      aria-label={__("Select all", "bizreview")}
                      checked={allSelected}
                      onChange={() => setSelected(allSelected ? [] : items.map((i) => i.id))}
                    />
                  </th>
                  {columns.map((c) => (
                    <th key={c.key} scope="col" className="px-4 py-3 font-medium whitespace-nowrap">
                      {c.label}
                    </th>
                  ))}
                  <th scope="col" className="px-4 py-3 font-medium">
                    {__("Status", "bizreview")}
                  </th>
                  <th scope="col" className="px-4 py-3">
                    <span className="sr-only">{__("Actions", "bizreview")}</span>
                  </th>
                </tr>
              </thead>
              <tbody>
                {items.map((item) => (
                  <tr key={item.id} className="border-b border-border last:border-b-0 hover:bg-muted/30">
                    <td className="px-4 py-3">
                      <input
                        type="checkbox"
                        className="m-0"
                        aria-label={sprintf(/* translators: %s: title. */ __("Select %s", "bizreview"), item.title)}
                        checked={selected.includes(item.id)}
                        onChange={() =>
                          setSelected((s) => (s.includes(item.id) ? s.filter((id) => id !== item.id) : [...s, item.id]))
                        }
                      />
                    </td>
                    {columns.map((c) => (
                      <td key={c.key} className="px-4 py-3 align-middle text-foreground">
                        {c.render(item, status === "trash")}
                      </td>
                    ))}
                    <td className="px-4 py-3">
                      <StatusPill status={item.status} />
                    </td>
                    <td className="px-4 py-3 text-right whitespace-nowrap">
                      {status === "trash" && (
                        <Button
                          size="icon"
                          variant="ghost"
                          aria-label={sprintf(/* translators: %s: title. */ __("Restore %s", "bizreview"), item.title)}
                          onClick={() => run("restore", [item.id])}
                        >
                          <RotateCcw />
                        </Button>
                      )}
                      <Button
                        size="icon"
                        variant="ghost"
                        aria-label={sprintf(/* translators: %s: title. */ __("Delete %s", "bizreview"), item.title)}
                        onClick={() => remove([item.id])}
                      >
                        <Trash2 />
                      </Button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Card>
      {data && (
        <Pager
          page={page}
          pages={data.pages}
          total={data.total}
          perPage={20}
          count={items.length}
          onPage={(p) => setParams({ ...(status !== "all" && { status }), page: String(p) })}
        />
      )}
      <ConfirmDialog
        open={Boolean(deleting)}
        onOpenChange={() => setDeleting(null)}
        onConfirm={() => run(status === "trash" ? "delete" : "trash", deleting)}
        title={__("Delete permanently?", "bizreview")}
        description={__("This cannot be undone.", "bizreview")}
      />
    </Page>
  );
}

/** Title cell with picture; a link unless the entry is in the trash. */
export function TitleCell({ item, type, inTrash }) {
  return (
    <span className="flex min-w-40 items-center gap-3">
      {item.image ? (
        <img src={item.image} alt="" className="size-9 shrink-0 rounded-full object-cover" />
      ) : (
        <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-muted font-semibold text-muted-foreground" aria-hidden="true">
          {(item.name || item.title).charAt(0).toUpperCase()}
        </span>
      )}
      <span className="min-w-0">
        {inTrash ? (
          <span className="font-medium">{item.title}</span>
        ) : (
          <Link to={`/${type}/${item.id}`} className="font-medium text-foreground no-underline hover:underline">
            {item.title}
          </Link>
        )}
        {item.name && item.name !== item.title && <span className="block text-xs text-muted-foreground">{item.name}</span>}
      </span>
    </span>
  );
}

export function RatingCell({ value }) {
  if (!value) return "—";
  return (
    <span className="inline-flex items-center gap-1 font-medium">
      {value} <Star className="size-3.5 text-amber-500" fill="currentColor" aria-hidden="true" />
    </span>
  );
}
