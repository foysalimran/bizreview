import { useEffect, useRef, useState } from "react";
import { Check, ChevronsRight, Ellipsis, EllipsisVertical, Eye, EyeOff, List, RotateCcw, Save, Settings2, Sparkles, Trash2 } from "lucide-react";

import LayoutArt from "@/components/LayoutArt";
import PlatformMark from "@/components/PlatformMark";
import PreviewFrame from "@/components/PreviewFrame";
import { ProTag } from "@/components/ProGate";
import FieldRenderer from "@/components/fields/FieldRenderer";
import { ShortcodeChip } from "@/components/RecordChips";
import { PageHeader, Section } from "@/components/parts";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from "@/components/ui/dropdown-menu";
import { Input } from "@/components/ui/input";
import { useToast } from "@/hooks/use-toast";
import { SCREENS } from "@/lib/screens";
import { cn } from "@/lib/utils";
import { __ } from "@/lib/i18n";

/** Radio cards: layouts and sources. */
export function Choices({ label, options, value, onChange, columns = "" }) {
  return (
    <div role="radiogroup" aria-label={label} className={cn("grid gap-2", columns)}>
      {options.map(({ value: key, label: text, note, icon: Icon, mark, locked, onLocked }) => {
        const active = !locked && key === value;
        return (
          <button
            key={key}
            type="button"
            role="radio"
            aria-checked={active}
            onClick={() => (locked ? onLocked(text) : onChange(key))}
            className={cn(
              "flex cursor-pointer items-center gap-2.5 rounded-lg border bg-card px-3 py-2.5 text-left text-sm font-medium text-foreground transition focus-visible:ring-2 focus-visible:ring-ring",
              active ? "border-primary ring-1 ring-primary" : "border-border hover:border-muted-foreground/50",
            )}
          >
            {Icon && <Icon className={cn("size-4 shrink-0", active ? "text-primary" : "text-muted-foreground")} aria-hidden="true" />}
            {mark && <PlatformMark id={mark} className="size-7 text-xs" />}
            <span className="min-w-0 break-words">
              {text}
              {locked && <ProTag />}
              {note && <span className="block text-xs font-normal text-muted-foreground">{note}</span>}
            </span>
          </button>
        );
      })}
    </div>
  );
}

/** Boxes of which several can be on: more sources. */
export function Checks({ options, value, onToggle }) {
  return (
    <ul className="m-0 grid list-none gap-2 p-0 @2xl:grid-cols-2">
      {options.map(({ value: key, label, note, mark }) => {
        const on = value.includes(key);
        return (
          <li key={key} className="m-0">
            <button
              type="button"
              role="checkbox"
              aria-checked={on}
              onClick={() => onToggle(key)}
              className={cn("flex w-full cursor-pointer items-center gap-2.5 rounded-lg border bg-card px-3 py-2 text-left text-sm font-medium text-foreground focus-visible:ring-2 focus-visible:ring-ring", on ? "border-primary ring-1 ring-primary" : "border-border hover:border-muted-foreground/50")}
            >
              <PlatformMark id={mark} className="size-7 text-xs" />
              <span className="min-w-0 flex-1 break-words">
                {label}
                {note && <span className="block text-xs font-normal text-muted-foreground">{note}</span>}
              </span>
              <span className={cn("flex size-5 shrink-0 items-center justify-center rounded border", on ? "border-primary bg-primary text-primary-foreground" : "border-border")}>{on && <Check className="size-3.5" aria-hidden="true" />}</span>
            </button>
          </li>
        );
      })}
    </ul>
  );
}

/** Layouts as boxes with a drawing, the name below. */
export function LayoutBoxes({ label, options, value, onChange, posts }) {
  return (
    <div role="radiogroup" aria-label={label} className="grid grid-cols-[repeat(auto-fill,minmax(96px,1fr))] gap-x-2.5 gap-y-3 @2xl:grid-cols-[repeat(auto-fill,120px)]">
      {options.map(({ value: key, label: text, locked, onLocked }) => {
        const active = !locked && key === value;
        return (
          <button
            key={key}
            type="button"
            role="radio"
            aria-checked={active}
            onClick={() => (locked ? onLocked(text) : onChange(key))}
            className="group relative flex cursor-pointer flex-col items-center gap-1.5 border-0 bg-transparent p-0 text-xs font-medium text-foreground outline-none"
          >
            <span
              className={cn(
                "block w-full overflow-hidden rounded-md border transition group-focus-visible:ring-2 group-focus-visible:ring-ring",
                active ? "border-primary ring-1 ring-primary" : "border-[#8796a1]/60 group-hover:border-[#58707f]",
              )}
            >
              <span className={cn("block", locked && "opacity-50")}>
                <LayoutArt id={key} posts={posts} />
              </span>
            </span>
            {locked && <ProTag className="absolute top-1 right-1 ml-0" />}
            <span>{text}</span>
          </button>
        );
      })}
    </div>
  );
}

/** A choice the browser remembers: the open tab, the preview. */
export function useRemembered(key, initial) {
  const [value, setValue] = useState(() => {
    try {
      return localStorage.getItem(key) ?? initial;
    } catch {
      return initial;
    }
  });
  const set = (next) => {
    setValue(next);
    try {
      localStorage.setItem(key, next);
    } catch {
      // Storage is off: the choice lasts until the page is left.
    }
  };
  return [value, set];
}

/** A group of choices above the rows of a tab. */
export function Group({ title, children }) {
  return (
    <div className="flex flex-col gap-3 border-b border-border px-4 py-4 last:border-b-0 lg:px-5 lg:py-5">
      <h3 className="m-0 text-sm font-medium text-foreground">{title}</h3>
      {children}
    </div>
  );
}

/** A long list scrolls in its own box, which opens at the chosen entry. */
export function ScrollBox({ children }) {
  const box = useRef(null);
  useEffect(() => {
    const el = box.current;
    const chosen = el.querySelector('[aria-checked="true"]');
    if (chosen) el.scrollTop += chosen.getBoundingClientRect().top - el.getBoundingClientRect().top - 4;
  }, []);
  return (
    <div ref={box} className="-mx-1 max-h-61 overflow-y-auto p-1">
      {children}
    </div>
  );
}

/** Title and actions of an editor. Save stays in reach however long the options are. */
export function EditorBar({ title, back, shortcode, onDesigns, preview, onPreview, onSave, saving, dirty, isNew, onDiscard, deleteLabel, onDelete }) {
  const { toast } = useToast();
  return (
    <div className="-mt-3 bg-background pt-3 lg:sticky lg:top-22 lg:z-20 [&>div]:mb-0 [&>div]:pb-4">
      <PageHeader title={title} back={back}>
        {shortcode && <ShortcodeChip code={shortcode} toast={toast} className="h-9 text-foreground" />}
        {onDesigns && (
          <Button type="button" variant="outline" onClick={onDesigns}>
            <Sparkles /> {__("Designs", "bizreview")}
          </Button>
        )}
        <Button type="button" variant="outline" onClick={() => onPreview(!preview)}>
          {preview ? <EyeOff /> : <Eye />} {preview ? __("Hide preview", "bizreview") : __("Show preview", "bizreview")}
        </Button>
        <Button type="button" onClick={onSave} disabled={saving || (!dirty && !isNew)}>
          <Save /> {saving ? __("Saving…", "bizreview") : __("Save", "bizreview")}
        </Button>
        <DropdownMenu>
          <DropdownMenuTrigger asChild>
            <Button type="button" variant="outline" size="icon" aria-label={__("More actions", "bizreview")}>
              <EllipsisVertical />
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end" className="w-52">
            <DropdownMenuItem onSelect={onDiscard} disabled={saving || !dirty}>
              <RotateCcw /> {__("Discard changes", "bizreview")}
            </DropdownMenuItem>
            {!isNew && (
              <DropdownMenuItem variant="destructive" onSelect={onDelete}>
                <Trash2 /> {deleteLabel}
              </DropdownMenuItem>
            )}
          </DropdownMenuContent>
        </DropdownMenu>
      </PageHeader>
    </div>
  );
}

/** Options on the left, preview on the right. 889px holds the 1210px desktop view at 70% of its size. */
export function EditorColumns({ side, children, aside }) {
  return (
    <div className={cn("grid items-start gap-5", side && "lg:grid-cols-[minmax(360px,1fr)_minmax(0,889px)]")}>
      <div className="flex min-w-0 flex-col gap-5">{children}</div>
      <div className="flex min-w-0 flex-col gap-5 lg:sticky lg:top-42">{aside}</div>
    </div>
  );
}

/** First card of an editor: name and layout. */
export function NameAndLayout({ id, label, placeholder, value, onChange, children }) {
  return (
    <Card className="@container gap-0 overflow-hidden rounded-lg p-0 shadow-sm">
      <div className="border-b border-border px-4 py-4 lg:px-5">
        <label htmlFor={id} className="mb-2 block text-sm font-medium text-foreground">
          {label}
        </label>
        <Input id={id} placeholder={placeholder} value={value} onChange={(e) => onChange(e.target.value)} />
      </div>
      <div className="flex flex-col gap-3 px-4 py-4 lg:px-5 lg:py-5">
        <h2 className="m-0 text-base font-semibold text-foreground">{__("Layout", "bizreview")}</h2>
        {children}
      </div>
    </Card>
  );
}

/** Tabs with icons on top of the card with the options. */
export function PanelTabs({ tabs, value, onChange }) {
  return (
    <div className="border-b border-border px-4 pt-3 lg:px-5">
      <div role="tablist" aria-label={__("Options", "bizreview")} className="-mb-px flex gap-1">
        {tabs.map(({ key, label, icon: Icon }) => (
          <button
            key={key}
            type="button"
            role="tab"
            aria-selected={key === value}
            onClick={() => onChange(key)}
            className={cn(
              "flex min-w-0 flex-1 cursor-pointer flex-col items-center gap-1 border-b-2 px-1 py-2 text-xs font-medium whitespace-nowrap @2xl:flex-none @2xl:flex-row @2xl:gap-2 @2xl:px-3 @2xl:py-2.5 @2xl:text-sm transition-colors focus-visible:ring-2 focus-visible:ring-ring",
              key === value ? "border-primary text-foreground" : "border-transparent text-muted-foreground hover:text-foreground",
            )}
          >
            <Icon className="size-4 shrink-0" aria-hidden="true" />
            {label}
          </button>
        ))}
      </div>
    </div>
  );
}

/** `group` of the fields in src/Frontend/Carousel.php. */
const CAROUSEL_GROUPS = [
  { key: "control", label: __("Control", "bizreview"), icon: Settings2 },
  { key: "navigation", label: __("Navigation", "bizreview"), icon: ChevronsRight },
  { key: "pagination", label: __("Pagination", "bizreview"), icon: Ellipsis },
  { key: "misc", label: __("Miscellaneous", "bizreview"), icon: List },
];

/** The options of the carousel in tabs of their own. */
export function CarouselOptions({ fields, values, onChange }) {
  const [group, setGroup] = useRemembered("bizreview_carousel_tab", "control");
  const open = CAROUSEL_GROUPS.some((g) => g.key === group) ? group : "control";
  return (
    <>
      <div className="overflow-x-auto border-b border-border bg-muted/30 p-3">
        <div role="tablist" aria-label={__("Carousel", "bizreview")} className="inline-flex min-w-full gap-1 rounded-md bg-muted p-1 @2xl:min-w-0">
          {CAROUSEL_GROUPS.map(({ key, label, icon: Icon }) => (
            <button
              key={key}
              type="button"
              role="tab"
              aria-selected={key === open}
              onClick={() => setGroup(key)}
              className={cn(
                "inline-flex flex-auto cursor-pointer items-center justify-center gap-2 rounded-md px-2 py-1.5 text-xs font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-ring @2xl:px-3.5 @2xl:text-sm",
                key === open ? "bg-background text-foreground shadow-sm" : "text-muted-foreground hover:text-foreground",
              )}
            >
              <Icon className="hidden size-4 shrink-0 @2xl:block" aria-hidden="true" />
              {label}
            </button>
          ))}
        </div>
      </div>
      <FieldRenderer key={open} fields={fields.filter((f) => f.group === open)} values={values} onChange={onChange} />
    </>
  );
}

/** Highest preview that still fits on the screen beside the options. */
export const PREVIEW_SCROLL = "lg:max-h-[max(240px,calc(100vh-340px))]";

/**
 * Preview with a switch between screens.
 *
 * @param {Object}  preview What usePreview() returned.
 * @param {string}  screen  Id of the screen, see SCREENS.
 * @param {Function} onScreen Hears the chosen screen.
 * @param {string}  sample  Added to a note about what is missing.
 * @param {number}  max     Largest scale of the desktop view.
 * @param {string}  scroll  Classes that limit the height; a longer preview scrolls.
 */
export function PreviewPanel({ preview, screen, onScreen, sample, max = 1, scroll }) {
  const [scale, setScale] = useState(0);
  const { width } = SCREENS.find((s) => s.id === screen);
  return (
    <Section
      title={
        <>
          {__("Preview", "bizreview")}
          {scale > 0 && (
            <span className="ml-2 text-xs font-normal whitespace-nowrap text-muted-foreground">
              {width}px · {Math.round(scale * 100)}%
            </span>
          )}
        </>
      }
      action={
        <span role="radiogroup" aria-label={__("Screen", "bizreview")} className="-mr-2 flex sm:mr-0 sm:gap-1">
          {SCREENS.map(({ id, icon: Icon, label }) => (
            <Button key={id} type="button" size="icon" variant={screen === id ? "secondary" : "ghost"} role="radio" aria-checked={screen === id} aria-label={label} title={label} onClick={() => onScreen(id)}>
              <Icon />
            </Button>
          ))}
        </span>
      }
    >
      {preview.note && (
        <p role="status" className="m-0 rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-800 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-300">
          {preview.note} {preview.sample && sample}
        </p>
      )}
      <PreviewFrame bare {...preview} width={width} max={width > 1000 ? max : 1} onScale={setScale} scroll={scroll} />
    </Section>
  );
}
