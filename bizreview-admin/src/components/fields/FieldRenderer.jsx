import { useId, useState } from "react";
import { CalendarIcon, Eye, EyeOff, ImagePlus, Info, KeyRound, X } from "lucide-react";

import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { ButtonGroup, ButtonGroupItem } from "@/components/ui/button-group";
import { Calendar } from "@/components/ui/calendar";
import { Popover, PopoverContent, PopoverTrigger } from "@/components/ui/popover";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import SearchSelect from "@/components/fields/SearchSelect";
import ColorPicker from "@/components/ColorPicker";
import ConnectionTest from "@/components/fields/ConnectionTest";
import { ProTag } from "@/components/ProGate";
import { EDITION_FIELDS } from "@/edition/fields";
import { FieldLabelContext } from "@/lib/fieldLabel";
import { isTruthy, isVisible } from "@/lib/dependency";
import { isFieldLocked, isOptionLocked } from "@/lib/proLock";
import { SCREENS, columnsOf } from "@/lib/screens";
import { cn } from "@/lib/utils";
import { __ } from "@/lib/i18n";

/** Trusted HTML: it comes from the plugin's own PHP configs. */
function Html({ html, className }) {
  return html ? <div className={className} dangerouslySetInnerHTML={{ __html: html }} /> : null;
}

/** Options as [value, label] pairs, in the order PHP sent them. */
function optionEntries(options) {
  // PHP sends [{ value, label }]: a JSON object would put numeric keys first.
  return (options || []).map((o) => [String(o.value), o.label]);
}

/* ── Controls ─────────────────────────────────────────────────────────── */

function ApiKeyField({ field, value, onChange }) {
  const [show, setShow] = useState(false);
  return (
    <div className="relative max-w-xl">
      <KeyRound className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
      <Input
        type={show ? "text" : "password"}
        value={value ?? ""}
        placeholder={field.placeholder || ""}
        onChange={(e) => onChange(e.target.value)}
        className="pr-10 pl-9 font-mono"
        autoComplete="off"
        spellCheck={false}
        data-1p-ignore
      />
      <button
        type="button"
        onClick={() => setShow((s) => !s)}
        aria-pressed={show}
        aria-label={show ? __("Hide key", "bizreview") : __("Show key", "bizreview")}
        className="absolute top-0 right-0 flex h-full w-10 cursor-pointer items-center justify-center text-muted-foreground transition-colors hover:text-foreground focus-visible:text-foreground"
      >
        {show ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
      </button>
    </div>
  );
}

function TextField({ field, value, onChange, type = "text" }) {
  return (
    <div className="flex max-w-xl items-center gap-2">
      <Input
        type={type}
        value={value ?? ""}
        placeholder={field.placeholder || ""}
        min={field.min}
        max={field.max}
        step={field.step}
        spellCheck={field.mono ? false : undefined}
        onChange={(e) => onChange(e.target.value)}
        className={cn(field.unit && "max-w-32", field.mono && "font-mono")}
      />
      {field.unit && <span className="text-sm whitespace-nowrap text-muted-foreground select-none">{field.unit}</span>}
    </div>
  );
}

function SwitcherField({ field, value, onChange }) {
  const onValue = field.on_value ?? "1";
  const offValue = field.off_value ?? "0";
  const on = field.on_value ? value === onValue : isTruthy(value);
  return (
    <button
      type="button"
      role="switch"
      aria-checked={on}
      aria-label={field.title}
      onClick={() => onChange(on ? offValue : onValue)}
      className={cn(
        "relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2",
        on ? "bg-primary" : "bg-muted-foreground/30",
      )}
    >
      <span
        className={cn(
          "inline-block size-5 rounded-full bg-white shadow transition-transform dark:bg-background",
          on ? "translate-x-5.5" : "translate-x-0.5",
        )}
      />
    </button>
  );
}

/** One of the arrows of src/Frontend/Carousel.php. */
function OptionIcon({ icon: [path, width, filled] }) {
  return (
    <svg viewBox="0 0 24 24" className="size-5" aria-hidden="true">
      <path d={path} fill={filled ? "currentColor" : "none"} stroke="currentColor" strokeWidth={width} strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  );
}

function SelectField({ field, value, onChange }) {
  const entries = optionEntries(field.options);
  if (!entries.length) {
    return <p className="m-0 text-sm text-muted-foreground">{field.empty_message || __("Nothing to choose from yet.", "bizreview")}</p>;
  }
  const locked = (field.options || []).filter(isOptionLocked).map((o) => String(o.value));
  if (entries.length > 12) {
    return (
      <SearchSelect
        searchable
        clearable={false}
        options={entries.map(([val, label]) => ({ value: val, label }))}
        value={String(value ?? "")}
        onChange={onChange}
        placeholder={field.placeholder || __("Select…", "bizreview")}
      />
    );
  }
  // Radix has no empty option value, so "" travels as a placeholder value.
  const EMPTY = "__empty";
  const hasEmpty = entries.some(([val]) => val === "");
  const current = String(value ?? "");
  return (
    <Select
      value={current === "" && hasEmpty ? EMPTY : current}
      onValueChange={(v) => onChange(v === EMPTY ? "" : v)}
    >
      <SelectTrigger className="w-full max-w-xs">
        <SelectValue placeholder={field.placeholder || __("Select…", "bizreview")} />
      </SelectTrigger>
      <SelectContent className="max-h-72">
        {entries.map(([val, label]) => (
          <SelectItem key={val || EMPTY} value={val || EMPTY} disabled={locked.includes(val)}>
            {label}
            {locked.includes(val) && <ProTag />}
          </SelectItem>
        ))}
      </SelectContent>
    </Select>
  );
}

function ButtonSetField({ field, value, onChange }) {
  return (
    <ButtonGroup role="radiogroup" aria-label={field.title}>
      {(field.options || []).map((option) => {
        const { value: val, label, icon } = option;
        const on = String(value ?? "") === val;
        const locked = isOptionLocked(option);
        return (
          <ButtonGroupItem
            key={val}
            role="radio"
            aria-checked={on}
            aria-label={icon ? label : undefined}
            title={icon ? label : undefined}
            selected={on}
            disabled={locked}
            className={cn(icon && "px-2.5", locked && "gap-0 opacity-60 hover:text-muted-foreground cursor-default")}
            onClick={() => onChange(val)}
          >
            {icon ? <OptionIcon icon={icon} /> : label}
            {locked && <ProTag className={icon ? "ml-1" : undefined} />}
          </ButtonGroupItem>
        );
      })}
    </ButtonGroup>
  );
}

/** An image from the media library: { id, url }, or "" for none. */
export function MediaField({ value, onChange }) {
  const pick = () => {
    const frame = window.wp.media({
      title: __("Select image", "bizreview"),
      library: { type: "image" },
      multiple: false,
    });
    frame.on("select", () => {
      const a = frame.state().get("selection").first().toJSON();
      onChange({ id: a.id, url: a.sizes?.thumbnail?.url || a.url });
    });
    frame.open();
  };
  return (
    <div className="flex items-center gap-3">
      {value?.url ? (
        <div className="relative">
          <img src={value.url} alt="" className="size-16 rounded-md border border-border object-contain" />
          <button
            type="button"
            onClick={() => onChange("")}
            aria-label={__("Remove image", "bizreview")}
            className="absolute -top-2 -right-2 flex size-5 cursor-pointer items-center justify-center rounded-full bg-destructive text-destructive-foreground"
          >
            <X className="size-3" />
          </button>
        </div>
      ) : (
        <div className="flex size-16 items-center justify-center rounded-md border border-dashed border-border text-muted-foreground">
          <ImagePlus className="size-5" aria-hidden="true" />
        </div>
      )}
      <Button type="button" variant="outline" onClick={pick}>
        {value?.url ? __("Change image", "bizreview") : __("Select image", "bizreview")}
      </Button>
    </div>
  );
}

const pad2 = (n) => String(n).padStart(2, "0");

/** A date stored as YYYY-MM-DD: type it or pick it from the calendar. */
function DateField({ value, onChange }) {
  const [open, setOpen] = useState(false);
  // Built from its parts: new Date("2026-08-20") would be midnight UTC, which
  // is the day before in the Americas.
  const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || "");
  const selected = m ? new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3])) : undefined;
  return (
    <div className="flex max-w-xs items-center gap-2">
      <Input type="date" value={value || ""} onChange={(e) => onChange(e.target.value)} className="[&::-webkit-calendar-picker-indicator]:hidden" />
      <Popover open={open} onOpenChange={setOpen}>
        <PopoverTrigger asChild>
          <Button type="button" variant="outline" size="icon" aria-label={__("Open calendar", "bizreview")}>
            <CalendarIcon />
          </Button>
        </PopoverTrigger>
        <PopoverContent className="w-auto p-0" align="end">
          <Calendar
            mode="single"
            selected={selected}
            defaultMonth={selected}
            onSelect={(d) => {
              if (d) onChange(`${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`);
              setOpen(false);
            }}
          />
        </PopoverContent>
      </Popover>
    </div>
  );
}

/**
 * A number for each screen, such as the columns. A box without a number of its own shows the number that
 * applies; emptying a box returns to that.
 */
function ColumnField({ field, values, onChange }) {
  const [draft, setDraft] = useState(null);
  const columns = columnsOf(field, values);
  return (
    <div className="flex items-center gap-2">
      {SCREENS.map(({ icon: Icon, label }, i) => {
        const id = field.ids[i];
        return (
          <div
            key={id}
            title={label}
            className="flex h-9 max-w-25 min-w-0 flex-1 items-center overflow-hidden rounded-md border border-border bg-background focus-within:ring-1 focus-within:ring-ring"
          >
            <span className="flex h-full shrink-0 items-center border-r border-border bg-muted/40 px-1.5 text-muted-foreground @md:px-2">
              <Icon className="size-4" aria-hidden="true" />
            </span>
            <Input
              type="number"
              min={field.min}
              max={field.max}
              aria-label={label}
              value={draft?.id === id ? draft.text : columns[i]}
              onChange={(e) => {
                const number = parseInt(e.target.value, 10);
                const next = number ? String(Math.min(field.max, Math.max(field.min, number))) : "";
                setDraft({ id, text: next });
                onChange(id, next);
              }}
              onBlur={() => setDraft(null)}
              className="h-full w-full min-w-0 [appearance:textfield] rounded-none border-0 bg-transparent px-1 text-center shadow-none focus-visible:ring-0 [&::-webkit-inner-spin-button]:appearance-none"
            />
          </div>
        );
      })}
    </div>
  );
}

function Control({ field, value, values, onChange }) {
  const set = (v) => onChange(field.id, v);
  const Extra = EDITION_FIELDS[field.type];
  if (Extra) return <Extra field={field} value={value} values={values} onChange={onChange} />;

  switch (field.type) {
    case "api_key":
      return <ApiKeyField field={field} value={value} onChange={set} />;
    case "number":
      return <TextField field={field} value={value} onChange={set} type="number" />;
    case "url":
      return <TextField field={field} value={value} onChange={set} type="url" />;
    case "textarea":
      return <Textarea value={value ?? ""} placeholder={field.placeholder || ""} rows={field.rows || 5} onChange={(e) => set(e.target.value)} />;
    case "column":
      return <ColumnField field={field} values={values} onChange={onChange} />;
    case "select":
      return <SelectField field={field} value={value} onChange={set} />;
    case "button_set":
      return <ButtonSetField field={field} value={value} onChange={set} />;
    case "switcher":
      return <SwitcherField field={field} value={value} onChange={set} />;
    case "color":
      return <ColorPicker value={value} onChange={set} defaultValue={field.default} />;
    case "media":
      return <MediaField value={value} onChange={set} />;
    case "date":
      return <DateField value={value} onChange={set} />;
    case "connection_test":
      return <ConnectionTest field={field} values={values} onChange={onChange} />;
    default:
      return <TextField field={field} value={value} onChange={set} />;
  }
}

/* ── Rows ─────────────────────────────────────────────────────────────── */

const LINKS = "[&_a]:font-medium [&_a]:text-primary [&_a]:underline [&_a]:underline-offset-2 [&_p]:m-0";

function Notice({ field }) {
  const warning = field.style === "warning";
  return (
    <div className="px-4 py-4 lg:px-5">
      <div
        className={cn(
          "flex items-start gap-2.5 rounded-md border px-3 py-2.5 text-sm",
          warning
            ? "border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-300"
            : "border-border bg-muted/40 text-muted-foreground",
        )}
      >
        <Info className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <Html
          html={field.content}
          className={cn(LINKS, "min-w-0 [&_li]:mb-1.5 [&_li:last-child]:mb-0 [&_ol]:m-0 [&_ol]:list-decimal [&_ol]:pl-4 [&_ul]:m-0 [&_ul]:list-disc [&_ul]:pl-4")}
        />
      </div>
    </div>
  );
}

/** Colors that follow each other share lines: the columns by the width of the card. */
const COLOR_COLUMNS = "grid-cols-2 @lg:grid-cols-3 @4xl:grid-cols-5";

function Field({ field, value, values, onChange, cell, error }) {
  const labelId = useId();

  if (field.type === "heading") {
    return (
      <h3 className="m-0 bg-muted/40 px-4 py-3 text-xs font-semibold tracking-wider text-muted-foreground uppercase lg:px-5">
        {field.title}
      </h3>
    );
  }
  if (field.type === "notice") return <Notice field={field} />;

  const locked = isFieldLocked(field);

  const label = field.title && (
    <span className="flex flex-col gap-0.5 text-sm font-medium text-foreground">
      <span className="flex items-center gap-1.5">
        <span id={labelId}>{field.title}</span>
        {field.required && (
          <span className="text-destructive" aria-hidden="true">
            *
          </span>
        )}
        {locked && <ProTag />}
      </span>
      {field.subtitle && <span className="text-xs font-normal whitespace-pre-line text-muted-foreground">{field.subtitle}</span>}
    </span>
  );
  const control = (
    <div
      className={cn(
        error && "rounded-lg ring-2 ring-destructive/60 ring-offset-2 ring-offset-background",
        locked && "pointer-events-none opacity-50 select-none",
      )}
      inert={locked || undefined}
    >
      <FieldLabelContext.Provider value={field.title ? labelId : null}>
        <Control field={field} value={value} values={values} onChange={onChange} />
      </FieldLabelContext.Provider>
    </div>
  );
  const message = error && (
    <p role="alert" className="m-0 mt-2 text-sm font-medium text-destructive">
      {error}
    </p>
  );

  return (
    <div
      className={cn(
        "grid min-w-0 gap-2",
        cell
          ? // Alone on its line a cell looks like a row.
            "content-start only:col-span-full @2xl:only:grid-cols-[250px_minmax(0,1fr)] @2xl:only:gap-6"
          : "px-4 py-4 lg:px-5 lg:py-5",
        !cell && field.title && "@2xl:grid-cols-[250px_minmax(0,1fr)] @2xl:gap-6",
        field.type === "switcher" && "grid-cols-[minmax(0,1fr)_auto] items-center",
      )}
    >
      {label}
      <div className="min-w-0">
        {control}
        {message}
        <Html html={field.desc} className={cn("mt-2 text-xs text-muted-foreground", LINKS)} />
      </div>
    </div>
  );
}

/**
 * Renders a list of fields from a PHP schema (src/Admin/Views) inside a card
 * that is a container (`@container`, see FieldCard): label left and control
 * right when there is room, else stacked. A `heading` is a band between the
 * rows and is left out when nothing follows it.
 */
export default function FieldRenderer({ fields = [], values = {}, onChange, errors = {} }) {
  const visible = fields.filter((f) => isVisible(f.dependency, values));
  const kept = visible.filter((f, i) => f.type !== "heading" || (visible[i + 1] && visible[i + 1].type !== "heading"));

  const render = (field, key, cell) => (
    <Field
      key={field.id || key}
      field={field}
      value={field.id ? values[field.id] : undefined}
      values={values}
      onChange={onChange}
      cell={cell}
      error={field.id ? errors[field.id] : undefined}
    />
  );

  const out = [];
  for (let i = 0; i < kept.length; i++) {
    if (kept[i].type !== "color") {
      out.push(render(kept[i], `row-${i}`));
      continue;
    }
    const run = [kept[i]];
    while (kept[i + 1]?.type === "color") run.push(kept[++i]);
    out.push(
      <div key={run[0].id} className={cn("grid gap-x-5 gap-y-4 px-4 py-4 lg:px-5 lg:py-5", COLOR_COLUMNS)}>
        {run.map((f) => render(f, undefined, true))}
      </div>,
    );
  }
  return <div className="flex flex-col divide-y divide-border">{out}</div>;
}

/** The card around the fields of a screen. */
export function FieldCard({ className, children, ...props }) {
  return <Card className={cn("@container min-w-0 gap-0 overflow-hidden rounded-lg p-0 shadow-sm", className)}>{children || <FieldRenderer {...props} />}</Card>;
}
