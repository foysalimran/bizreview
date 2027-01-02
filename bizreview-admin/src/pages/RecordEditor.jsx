import { useEffect, useState } from "react";
import { Link, useLocation, useNavigate, useParams } from "react-router-dom";
import { ChevronsUpDown, Info, Save } from "lucide-react";

import ConfirmDialog from "@/components/ConfirmDialog";
import FieldRenderer, { FieldCard } from "@/components/fields/FieldRenderer";
import { Button } from "@/components/ui/button";
import { Popover, PopoverContent, PopoverTrigger } from "@/components/ui/popover";
import { Skeleton } from "@/components/ui/skeleton";
import TermPicker from "@/components/TermPicker";
import { ShortcodeChip, StatusPill } from "@/components/RecordChips";
import { Page, PageHeader, Section } from "@/components/parts";
import { useSaveShortcut } from "@/hooks/useSaveShortcut";
import { useToast } from "@/hooks/use-toast";
import { api, dropBootstrap } from "@/lib/api";
import { initialValues } from "@/lib/shortcode";
import { __, sprintf } from "@/lib/i18n";
import { HAS_CATEGORIES } from "@/edition";

const config = window.bizreviewAdmin || {};

/** The title is a part of the post, not one of its fields. */
const TITLE = "record_title";

const TEXT = {
  reviews: {
    list: __("Your own reviews", "bizreview"),
    add: __("Add review", "bizreview"),
    edit: __("Edit review", "bizreview"),
    saved: __("Review saved.", "bizreview"),
    title: __("Only you see the title. Without one the reviewer’s name is used.", "bizreview"),
    status: __("Only published reviews are shown on your site. A draft is only seen here in the admin.", "bizreview"),
    trash: __("Move this review to the trash?", "bizreview"),
  },
  badges: {
    list: __("Review badges", "bizreview"),
    add: __("Add review badge", "bizreview"),
    edit: __("Edit review badge", "bizreview"),
    saved: __("Badge saved.", "bizreview"),
    title: __("Only you see the title. Without one the platform name is used.", "bizreview"),
    status: __("Only a published badge is shown on your site. A draft is only seen here in the admin.", "bizreview"),
    trash: __("Move this badge to the trash?", "bizreview"),
  },
};

const STATUSES = [
  ["draft", __("Draft", "bizreview")],
  ["publish", __("Published", "bizreview")],
];

/** The categories of a review: choose them, or add one. */
function Categories({ value, onChange }) {
  const { toast } = useToast();
  const [items, setItems] = useState(null);

  useEffect(() => {
    api("/categories")
      .then((d) => setItems(d.items))
      .catch(() => setItems([]));
  }, []);

  const create = async (name) => {
    try {
      const d = await api("/categories", { method: "POST", body: { name } });
      setItems(d.items);
      onChange([...value, d.id]);
      return true;
    } catch (e) {
      toast({ title: __("Error", "bizreview"), description: e.message, variant: "destructive" });
      return false;
    }
  };

  return (
    <div className="flex flex-col gap-4 border-t border-border pt-4">
      <div>
        <h3 className="m-0 mb-3 text-sm font-medium text-foreground">
          <label htmlFor="bizreview-categories">{__("Categories", "bizreview")}</label>
        </h3>
        {items ? <TermPicker id="bizreview-categories" terms={items} value={value} onChange={onChange} onCreate={create} /> : <Skeleton className="h-9 w-full" />}
      </div>
      <Link to="/categories" className="self-start text-xs text-muted-foreground">
        {__("Manage categories", "bizreview")}
      </Link>
    </div>
  );
}

/** The status as a row: its name at the left, the one set at the right. */
function StatusRow({ value, hint, onChange }) {
  const [open, setOpen] = useState(false);
  const label = STATUSES.find(([key]) => key === value)?.[1];
  return (
    <div className="flex items-center justify-between gap-2.5">
      <span className="flex items-center gap-1 text-[13px] font-medium text-foreground">
        {__("Status", "bizreview")}
        <span className="group relative inline-flex">
          <button type="button" aria-label={__("More info", "bizreview")} aria-describedby="bizreview-status-hint" className="inline-flex cursor-help border-0 bg-transparent p-0 text-muted-foreground hover:text-foreground">
            <Info className="size-3.5" />
          </button>
          <span
            id="bizreview-status-hint"
            role="tooltip"
            className="invisible absolute bottom-full -left-10 z-20 mb-2 w-56 rounded-md border border-border bg-popover px-3 py-2 text-xs leading-normal font-normal text-popover-foreground shadow-md group-focus-within:visible group-hover:visible"
          >
            {hint}
          </span>
        </span>
      </span>
      {label ? (
        <Popover open={open} onOpenChange={setOpen}>
          <PopoverTrigger asChild>
            <Button
              type="button"
              variant="ghost"
              size="sm"
              className="h-auto min-h-7 gap-1 px-2 py-1 text-[13px]"
              aria-label={sprintf(/* translators: %s: the status shown, e.g. Draft. */ __("Status: %s", "bizreview"), label)}
            >
              {label}
              <ChevronsUpDown className="size-3.5 opacity-50" />
            </Button>
          </PopoverTrigger>
          <PopoverContent align="end" className="w-60 border-border p-5">
            <div role="radiogroup" aria-label={__("Status", "bizreview")} className="grid gap-3">
              {STATUSES.map(([key, name]) => (
                <label key={key} className="flex cursor-pointer items-center gap-2.5 text-sm text-foreground">
                  <input type="radio" name="bizreview-status" className="!m-0" checked={value === key} onChange={() => onChange(key)} onClick={() => setOpen(false)} />
                  {name}
                </label>
              ))}
            </div>
          </PopoverContent>
        </Popover>
      ) : (
        // A status this screen does not offer, e.g. private or scheduled.
        <StatusPill status={value} />
      )}
    </div>
  );
}

function Editor({ type, id }) {
  const { toast } = useToast();
  const navigate = useNavigate();
  const text = TEXT[type];
  const fields = config.records?.[type] || [];
  const isNew = id === "new";
  const list = type === "reviews" ? "/reviews/own" : `/${type}`;
  const [record, setRecord] = useState(() =>
    isNew ? { title: "", status: "publish", values: initialValues(fields), categories: [] } : null,
  );
  // As last loaded or saved, for "Reset".
  const [stored, setStored] = useState(null);
  const [error, setError] = useState("");
  const [dirty, setDirty] = useState(false);
  const [saving, setSaving] = useState(false);
  const [confirm, setConfirm] = useState(false);

  useEffect(() => {
    if (isNew) return undefined;
    let cancelled = false;
    api(`/records/${type}/${id}`)
      .then((d) => {
        if (cancelled) return;
        setRecord(d);
        setStored(d);
      })
      .catch((e) => !cancelled && setError(e.message));
    return () => {
      cancelled = true;
    };
  }, [type, id, isNew]);

  useEffect(() => {
    if (!dirty) return undefined;
    const warn = (e) => e.preventDefault();
    window.addEventListener("beforeunload", warn);
    return () => window.removeEventListener("beforeunload", warn);
  }, [dirty]);

  const change = (part) => {
    setRecord((prev) => ({ ...prev, ...part }));
    setDirty(true);
  };

  const save = async (status = record.status) => {
    setSaving(true);
    try {
      const body = { title: record.title, values: record.values };
      // Leave a status this screen does not offer (private, scheduled) alone.
      if (["publish", "draft"].includes(status)) body.status = status;
      if (type === "reviews" && HAS_CATEGORIES) body.categories = record.categories;
      const saved = await api(`/records/${type}${isNew ? "" : `/${id}`}`, { method: "POST", body });
      dropBootstrap("/builders");
      setDirty(false);
      toast({ title: __("Success", "bizreview"), description: text.saved });
      if (isNew) navigate(`/${type}/${saved.id}`, { replace: true });
      else {
        setRecord(saved);
        setStored(saved);
      }
    } catch (e) {
      toast({ title: __("Not saved", "bizreview"), description: e.message, variant: "destructive" });
    }
    setSaving(false);
  };

  const trash = async () => {
    setConfirm(false);
    try {
      await api(`/records/${type}/bulk`, { method: "POST", body: { action: "trash", ids: [record.id] } });
      dropBootstrap("/builders");
      setDirty(false);
      navigate(list);
    } catch (e) {
      toast({ title: __("Error", "bizreview"), description: e.message, variant: "destructive" });
    }
  };

  useSaveShortcut(() => save(), saving || !record);

  return (
    <Page>
      <PageHeader title={isNew ? text.add : text.edit} back={{ to: list, label: text.list }}>
        <Button type="button" onClick={() => save()} disabled={saving || !record || (!dirty && !isNew)}>
          <Save /> {saving ? __("Saving…", "bizreview") : __("Save", "bizreview")}
        </Button>
      </PageHeader>
      {error && <p className="m-0 text-sm text-destructive">{error}</p>}
      {!record && !error && <Skeleton className="h-96 w-full rounded-xl" />}
      {record && (
        <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
          <FieldCard>
            <FieldRenderer
              fields={[{ id: TITLE, type: "text", title: __("Title", "bizreview"), subtitle: text.title }, ...fields]}
              values={{ ...record.values, [TITLE]: record.title }}
              onChange={(key, value) => {
                setRecord((prev) => (key === TITLE ? { ...prev, title: value } : { ...prev, values: { ...prev.values, [key]: value } }));
                setDirty(true);
              }}
            />
          </FieldCard>
          <div className="flex flex-col gap-5 lg:sticky lg:top-26">
            <Section title={__("Publishing", "bizreview")}>
              <StatusRow value={record.status} hint={text.status} onChange={(status) => change({ status })} />
              {type === "reviews" && HAS_CATEGORIES && <Categories value={record.categories} onChange={(categories) => change({ categories })} />}
              <div className="-mx-5 -mb-5 flex flex-wrap items-center justify-between gap-3 border-t border-border p-5">
                {!isNew && record.status !== "trash" && (
                  <button type="button" onClick={() => setConfirm(true)} className="cursor-pointer border-0 bg-transparent p-0 text-sm font-medium text-destructive hover:underline">
                    {config.trashOff ? __("Delete permanently", "bizreview") : __("Move to trash", "bizreview")}
                  </button>
                )}
                <div className="ml-auto flex items-center gap-2">
                  {isNew ? (
                    <Button type="button" variant="outline" size="sm" onClick={() => save("draft")} disabled={saving}>
                      {__("Save draft", "bizreview")}
                    </Button>
                  ) : (
                    <Button
                      type="button"
                      variant="outline"
                      size="sm"
                      disabled={saving || !dirty}
                      title={__("Discard unsaved changes", "bizreview")}
                      onClick={() => {
                        setRecord(stored);
                        setDirty(false);
                      }}
                    >
                      {__("Reset", "bizreview")}
                    </Button>
                  )}
                  <Button type="button" size="sm" onClick={() => save(isNew ? "publish" : undefined)} disabled={saving || (!isNew && !dirty)}>
                    {saving ? __("Saving…", "bizreview") : isNew ? __("Publish", "bizreview") : __("Update", "bizreview")}
                  </Button>
                </div>
              </div>
            </Section>
            {type === "badges" && !isNew && (
              <Section title={__("Shortcode", "bizreview")}>
                <ShortcodeChip code={`[biz_badges id="${record.id}"]`} toast={toast} className="self-start" />
              </Section>
            )}
          </div>
        </div>
      )}
      <ConfirmDialog
        open={confirm}
        onOpenChange={setConfirm}
        onConfirm={trash}
        title={config.trashOff ? __("Delete permanently?", "bizreview") : text.trash}
        description={config.trashOff ? __("This cannot be undone.", "bizreview") : __("It is no longer shown on your site. You can restore it from the trash.", "bizreview")}
        confirmLabel={config.trashOff ? __("Delete permanently", "bizreview") : __("Move to trash", "bizreview")}
      />
    </Page>
  );
}

/** Add or edit one of the site’s own reviews, or a badge. */
export default function RecordEditor() {
  const { id } = useParams();
  const { pathname } = useLocation();
  const type = pathname.startsWith("/badges") ? "badges" : "reviews";
  // Keyed, so another record starts with a fresh form.
  return <Editor key={`${type}-${id}`} type={type} id={id} />;
}
