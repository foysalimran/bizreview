/**
 * Building blocks shared by the pages: page header, tabs, paging, empty
 * state, cards and list skeleton.
 */
import { useEffect, useState } from "react";
import { Link } from "react-router-dom";
import { ArrowLeft, ArrowRight, Search } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Skeleton } from "@/components/ui/skeleton";
import { cn } from "@/lib/utils";
import { __, sprintf } from "@/lib/i18n";

/** Page container. */
export function Page({ children }) {
  return (
    <div className="mx-auto w-full max-w-337.5 px-4 pt-4 pb-14 sm:px-6 sm:pt-6 min-[1920px]:max-w-[1680px]">
      {children}
    </div>
  );
}

/** Title row with actions on the right. */
export function PageHeader({ title, back, children, subtitle }) {
  return (
    <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
      <div className="min-w-0">
        {back && (
          <Link
            to={back.to}
            className="mb-1 inline-flex items-center gap-1 text-sm text-muted-foreground no-underline hover:text-foreground"
          >
            <ArrowLeft className="size-3.5" /> {back.label}
          </Link>
        )}
        <h1 className="m-0 text-xl font-semibold text-foreground">{title}</h1>
        {subtitle && <p className="m-0 mt-1 text-sm text-muted-foreground">{subtitle}</p>}
      </div>
      {children && <div className="flex flex-wrap items-center gap-2">{children}</div>}
    </div>
  );
}

/** Tabs with counts (status, upcoming/past). */
export function Tabs({ tabs, value, onChange, counts = {}, label, compact }) {
  return (
    <div role="tablist" aria-label={label} className="inline-flex flex-wrap items-center gap-1">
      {tabs.map((t) => {
        const active = value === t.key;
        return (
          <button
            key={t.key}
            type="button"
            role="tab"
            aria-selected={active}
            onClick={() => onChange(t.key)}
            className={cn(
              "inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-md text-sm font-medium transition",
              compact ? "px-2.5" : "px-3",
              active ? "bg-muted text-foreground" : "text-muted-foreground hover:bg-muted/60 hover:text-foreground",
            )}
          >
            {t.label}
            {counts[t.key] !== undefined && (
              <span className="text-xs text-muted-foreground">({counts[t.key]})</span>
            )}
          </button>
        );
      })}
    </div>
  );
}

/** Search box with the icon inside. */
export function SearchBox({ value, onChange, placeholder, large }) {
  return (
    <div className="relative">
      <Search className="pointer-events-none absolute !left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
      <Input
        type="search"
        aria-label={placeholder}
        placeholder={placeholder}
        className={cn("w-full appearance-none !pl-9 [&::-webkit-search-cancel-button]:appearance-none", large ? "!h-11 text-base" : "sm:w-64")}
        value={value}
        onChange={(e) => onChange(e.target.value)}
      />
    </div>
  );
}

/** Debounce a value (search boxes). */
export function useDebounced(value, ms = 350) {
  const [v, setV] = useState(value);
  useEffect(() => {
    const t = setTimeout(() => setV(value), ms);
    return () => clearTimeout(t);
  }, [value, ms]);
  return v;
}

/** Previous / next under a list. */
export function Pager({ page, pages, total, perPage, count, onPage }) {
  if (!total) return null;
  const from = (page - 1) * perPage + 1;
  const to = (page - 1) * perPage + count;
  return (
    <div className="mt-4 flex flex-wrap items-center justify-end gap-3 text-sm text-muted-foreground">
      <span>
        {sprintf(
          /* translators: 1: first row shown, 2: last row shown, 3: total rows. */
          __("%1$s-%2$s of %3$s", "bizreview"),
          from,
          to,
          total,
        )}
      </span>
      <Button variant="outline" disabled={page <= 1} onClick={() => onPage(page - 1)}>
        <ArrowLeft /> {__("Previous", "bizreview")}
      </Button>
      <span className="flex size-9 items-center justify-center rounded-lg bg-primary/10 font-medium text-primary">
        {page}
      </span>
      <Button variant="outline" disabled={page >= pages} onClick={() => onPage(page + 1)}>
        {__("Next", "bizreview")} <ArrowRight />
      </Button>
    </div>
  );
}

/** Rows of grey bars while a list loads. */
export function ListSkeleton({ rows = 6 }) {
  return (
    <div className="divide-y">
      {Array.from({ length: rows }).map((_, i) => (
        <div key={i} className="flex items-center gap-4 border-border px-5 py-4">
          <Skeleton className="size-4 shrink-0 rounded" />
          <div className="min-w-0 flex-1">
            <Skeleton className="h-4 w-56" />
          </div>
          <Skeleton className="h-4 w-40 shrink-0" />
          <Skeleton className="h-5 w-20 shrink-0 rounded-full" />
          <Skeleton className="h-8 w-20 shrink-0 rounded-md" />
        </div>
      ))}
    </div>
  );
}

/** Empty list. */
export function Empty({ icon: Icon, title, text, action }) {
  return (
    <div className="flex flex-col items-center gap-3 px-4 py-16 text-center">
      {Icon && (
        <span className="flex size-11 items-center justify-center rounded-lg bg-accent text-primary">
          <Icon className="size-5" />
        </span>
      )}
      <p className="m-0 text-sm font-medium text-foreground">{title}</p>
      {text && <p className="m-0 max-w-md text-sm text-muted-foreground">{text}</p>}
      {action}
    </div>
  );
}

/** A labelled form row. */
export function Field({ label, htmlFor, help, children, className }) {
  return (
    <div className={cn("flex flex-col gap-1.5", className)}>
      {label && (
        <label htmlFor={htmlFor} className="text-sm font-medium text-foreground">
          {label}
        </label>
      )}
      {children}
      {help && <p className="m-0 text-xs text-muted-foreground">{help}</p>}
    </div>
  );
}

/** A card section of a form. */
export function Section({ title, children, className, action }) {
  return (
    <Card className={cn("gap-0 rounded-lg p-0 shadow-sm", className)}>
      {title && (
        <div className="flex items-center justify-between gap-2 border-b border-border px-5 py-3">
          <h2 className="m-0 text-sm font-semibold text-foreground">{title}</h2>
          {action}
        </div>
      )}
      <div className="flex flex-col gap-4 p-5">{children}</div>
    </Card>
  );
}
