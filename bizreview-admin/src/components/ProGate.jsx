/**
 * How Pro features are shown: a "Pro" tag, and an upgrade card over a
 * preview that can't be used. What is locked is decided in src/Admin/Views
 * and src/edition.
 */
import { Crown } from "lucide-react";

import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";
import { __ } from "@/lib/i18n";

const config = window.bizreviewAdmin || {};

export function ProTag({ className = "" }) {
  return (
    <span
      className={cn(
        "ml-1.5 inline-flex items-center rounded-[3px] bg-slate-200 px-1 align-middle text-[10px] font-semibold uppercase leading-[16px] tracking-wide text-slate-600 dark:bg-slate-700 dark:text-slate-300",
        className,
      )}
    >
      {__("Pro", "bizreview")}
    </span>
  );
}

/** The preview stays visible but blurred and `inert` (no clicks, no focus). */
export function UpgradeOverlay({ title, description, children }) {
  return (
    <div className="relative min-h-96">
      <div className="pointer-events-none opacity-60 blur-[3px] select-none" aria-hidden="true" inert>
        {children}
      </div>
      <div className="absolute inset-0 flex items-start justify-center px-4 pt-16">
        <div className="w-full max-w-md rounded-xl border border-border bg-card px-8 py-10 text-center shadow-lg">
          <Crown
            className="mx-auto size-11 text-orange-500 dark:text-orange-400"
            style={{ fill: "currentColor", stroke: "none" }}
            aria-hidden="true"
          />
          <h2 className="m-0 mt-4 mb-2.5 text-xl font-bold text-foreground">
            {title || __("Upgrade to Pro", "bizreview")}
          </h2>
          <p className="m-0 mb-6 text-sm leading-relaxed text-muted-foreground">{description}</p>
          <Button asChild size="lg" className="gap-2">
            <a href={config.proUrl} target="_blank" rel="noreferrer">
              <Crown className="size-4" aria-hidden="true" />
              {__("Upgrade to Pro", "bizreview")}
            </a>
          </Button>
        </div>
      </div>
    </div>
  );
}
