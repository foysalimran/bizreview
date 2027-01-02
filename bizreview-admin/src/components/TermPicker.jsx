import { useState } from "react";
import { ChevronDown, Plus, X } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Popover, PopoverContent, PopoverTrigger } from "@/components/ui/popover";
import { __, sprintf } from "@/lib/i18n";

/**
 * Category picker, the same control Eventful's event editor uses.
 *
 * A dropdown ticks categories that exist, the chosen ones are chips on its
 * button, and a link opens a field to add a new one.
 *
 * @param {object}   props
 * @param {string}   props.id       Id of the button, for its label.
 * @param {Array}    props.terms    [{ id, name, depth }], children after their parent.
 * @param {number[]} props.value    Chosen ids.
 * @param {Function} props.onChange (ids) => void.
 * @param {Function} props.onCreate async (name) => true when it was added.
 */
export default function TermPicker({ id, terms, value, onChange, onCreate }) {
  const [open, setOpen] = useState(false);
  const [query, setQuery] = useState("");
  const [adding, setAdding] = useState(false);
  const [draft, setDraft] = useState("");
  const [busy, setBusy] = useState(false);

  const chosen = terms.filter((t) => value.includes(t.id));
  const search = query.trim().toLowerCase();
  const listed = search ? terms.filter((t) => t.name.toLowerCase().includes(search)).map((t) => ({ ...t, depth: 0 })) : terms;
  const empty = __("No categories yet", "bizreview");

  const remove = (term) => onChange(value.filter((v) => v !== term));
  const close = () => {
    setAdding(false);
    setDraft("");
  };

  // A name that exists is chosen instead of added twice.
  const submit = async () => {
    const name = draft.trim();
    if (!name || busy) return;
    const known = terms.find((t) => t.name.toLowerCase() === name.toLowerCase());
    if (known) {
      if (!value.includes(known.id)) onChange([...value, known.id]);
    } else {
      setBusy(true);
      const added = await onCreate(name);
      setBusy(false);
      // Keep the name on screen when it could not be added.
      if (!added) return;
    }
    close();
  };

  return (
    <div className="grid gap-1.5">
      <Popover
        open={open}
        onOpenChange={(next) => {
          setOpen(next);
          setQuery("");
        }}
      >
        <PopoverTrigger asChild>
          <button
            id={id}
            type="button"
            className="flex min-h-9 w-full cursor-pointer items-center justify-between gap-2 rounded-md border border-input bg-transparent px-2 py-1.5 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
          >
            <span className="flex min-w-0 flex-1 flex-wrap items-center gap-1 text-left">
              {chosen.length === 0 && <span className="px-1 text-muted-foreground">{terms.length ? __("Select categories", "bizreview") : empty}</span>}
              {chosen.map((t) => (
                <span key={t.id} className="inline-flex max-w-full items-center gap-1 rounded-md bg-secondary py-0.5 pr-1 pl-2 text-xs text-secondary-foreground">
                  <span className="truncate">{t.name}</span>
                  {/* For the mouse; with the keyboard it is unticked in the list. */}
                  <span
                    aria-hidden="true"
                    title={sprintf(/* translators: %s: category name. */ __("Remove %s", "bizreview"), t.name)}
                    onClick={(e) => {
                      e.stopPropagation();
                      remove(t.id);
                    }}
                    className="flex size-3.5 shrink-0 items-center justify-center rounded-sm hover:bg-background/60"
                  >
                    <X className="size-3" />
                  </span>
                </span>
              ))}
            </span>
            <ChevronDown className="size-4 shrink-0 opacity-50" aria-hidden="true" />
          </button>
        </PopoverTrigger>
        <PopoverContent className="w-[var(--radix-popover-trigger-width)] border-border p-0" align="start" aria-label={__("Categories", "bizreview")}>
          {terms.length > 8 && (
            <div className="border-b border-border p-2">
              <Input value={query} onChange={(e) => setQuery(e.target.value)} placeholder={__("Search…", "bizreview")} aria-label={__("Search", "bizreview")} className="h-8" />
            </div>
          )}
          <div className="max-h-60 overflow-y-auto p-1">
            {listed.length === 0 && <p className="m-0 px-2 py-4 text-center text-sm text-muted-foreground">{terms.length ? __("No categories found", "bizreview") : empty}</p>}
            {listed.map((t) => (
              <label
                key={t.id}
                className="flex cursor-pointer items-center gap-2 rounded-sm py-1.5 pr-2 text-sm hover:bg-accent hover:text-accent-foreground"
                style={{ paddingLeft: 8 + t.depth * 16 }}
              >
                <input type="checkbox" className="!m-0" checked={value.includes(t.id)} onChange={() => (value.includes(t.id) ? remove(t.id) : onChange([...value, t.id]))} />
                <span className="min-w-0 flex-1 break-words">{t.name}</span>
              </label>
            ))}
          </div>
        </PopoverContent>
      </Popover>

      <div className="pt-1.5 text-right">
        <button
          type="button"
          onClick={() => (adding ? close() : setAdding(true))}
          aria-expanded={adding}
          className="inline-flex cursor-pointer items-center gap-1 border-0 bg-transparent p-0 text-xs font-medium text-muted-foreground transition-colors hover:text-foreground"
        >
          {adding ? <X className="size-3" /> : <Plus className="size-3" />}
          {__("Add Category", "bizreview")}
        </button>
      </div>
      {adding && (
        <div className="relative">
          <Input
            autoFocus
            value={draft}
            aria-label={__("Category name", "bizreview")}
            placeholder={__("Category name", "bizreview")}
            className="pr-16"
            onChange={(e) => setDraft(e.target.value)}
            onKeyDown={(e) => {
              if (e.key === "Enter") {
                e.preventDefault();
                submit();
              } else if (e.key === "Escape") {
                close();
              }
            }}
          />
          <Button type="button" variant="secondary" size="sm" onClick={submit} disabled={!draft.trim() || busy} className="absolute top-1/2 right-1 h-7 -translate-y-1/2">
            {__("Add", "bizreview")}
          </Button>
        </div>
      )}
    </div>
  );
}
