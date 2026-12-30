import { useId, useState } from "react";
import { ChevronDown, X } from "lucide-react";

import { cn } from "@/lib/utils";
import { ProTag } from "@/components/ProGate";
import { __ } from "@/lib/i18n";
import { Input } from "@/components/ui/input";
import { Popover, PopoverContent, PopoverTrigger } from "@/components/ui/popover";
import { useFieldLabelledBy } from "@/lib/fieldLabel";

/**
 * Single-select combobox with a search box, for long lists. Accepts flat
 * `[{value,label}]` options or grouped `[{label, options:[…]}]`.
 */
export default function SearchSelect({
  options = [],
  value,
  onChange,
  placeholder,
  clearable = false,
  searchable = false,
}) {
  const comboId = useId();
  const comboLabelledBy = useFieldLabelledBy({}, comboId);
  const groups =
    options.length && options[0] && options[0].options
      ? options
      : [{ label: null, options }];
  const [open, setOpen] = useState(false);
  const [query, setQuery] = useState("");

  const allOpts = groups.flatMap((g) => g.options);
  const cur = String(value ?? "");
  const selected = allOpts.find((o) => String(o.value) === cur);
  // Show a saved value that is no longer in the list instead of dropping it.
  const selectedLabel = selected ? selected.label : value ? String(value) : "";

  const q = query.trim().toLowerCase();
  const filteredGroups = q
    ? groups
        .map((g) => ({
          ...g,
          options: g.options.filter((o) => o.label.toLowerCase().includes(q)),
        }))
        .filter((g) => g.options.length)
    : groups;

  const choose = (val) => {
    onChange(val);
    setOpen(false);
    setQuery("");
  };

  return (
    <Popover
      open={open}
      onOpenChange={(o) => {
        setOpen(o);
        if (!o) setQuery("");
      }}
    >
      <PopoverTrigger asChild>
        <button
          type="button"
          role="combobox"
          id={comboLabelledBy ? comboId : undefined}
          aria-labelledby={comboLabelledBy}
          aria-expanded={open}
          className={cn(
            "border-input flex h-9 w-full items-center justify-between gap-2 !rounded-lg border bg-transparent px-3.5 py-1 text-sm shadow-xs transition-[color,box-shadow] outline-none cursor-pointer",
            "focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] max-w-xl"
          )}
        >
          <span className={cn("flex-1 truncate text-left", !selectedLabel && "text-muted-foreground")}>
            {selectedLabel || placeholder}
          </span>
          {clearable && selectedLabel ? (
            <span
              role="button"
              tabIndex={-1}
              aria-label={__("Clear", "bizreview")}
              onClick={(e) => {
                e.stopPropagation();
                choose("");
              }}
              className="flex size-4 items-center justify-center rounded-sm text-muted-foreground hover:text-foreground"
            >
              <X className="size-3.5" />
            </span>
          ) : null}
          <ChevronDown className="size-4 shrink-0 opacity-50" />
        </button>
      </PopoverTrigger>
      <PopoverContent
        portal={false}
        className="w-[var(--radix-popover-trigger-width)] p-0"
        align="start"
      >
        {searchable && (
          <div className="border-b border-border p-2">
            <Input
              value={query}
              onChange={(e) => setQuery(e.target.value)}
              placeholder={__("Search…", "bizreview")}
              className="h-8"
            />
          </div>
        )}
        <div className="max-h-60 overflow-y-auto p-1">
          {filteredGroups.length === 0 ? (
            <p className="px-2 py-4 text-center text-sm text-muted-foreground">
              {__("No options found", "bizreview")}
            </p>
          ) : (
            filteredGroups.map((g, gi) => (
              <div key={g.label || gi}>
                {g.label && (
                  <div className="px-2 py-1.5 text-xs font-medium text-muted-foreground">
                    {g.label}
                  </div>
                )}
                {g.options.map((o) => {
                  const isSel = String(o.value) === cur;
                  // An option the caller marked unavailable — in this admin, a
                  // Pro-only choice. Listed, so it is still discoverable, but
                  // it cannot be picked.
                  const disabled = Boolean(o.disabled);
                  return (
                    <button
                      key={o.value}
                      type="button"
                      disabled={disabled}
                      aria-disabled={disabled || undefined}
                      onClick={() => !disabled && choose(o.value)}
                      className={cn(
                        "flex w-full items-center rounded-sm px-2 py-1.5 text-left text-sm",
                        disabled
                          ? "cursor-default opacity-50"
                          : "cursor-pointer hover:bg-accent hover:text-accent-foreground",
                        isSel && !disabled && "bg-accent/60",
                      )}
                    >
                      <span className="flex-1 truncate">{o.label}</span>
                      {disabled && <ProTag />}
                    </button>
                  );
                })}
              </div>
            ))
          )}
        </div>
      </PopoverContent>
    </Popover>
  );
}
