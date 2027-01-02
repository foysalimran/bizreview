import { CircleAlert, CircleCheck, Plus, Settings2 } from "lucide-react";

import PlatformMark from "@/components/PlatformMark";
import { ProTag } from "@/components/ProGate";
import { __ } from "@/lib/i18n";

function Status({ locked, connected, broken }) {
  if (locked) return <ProTag className="ml-0" />;
  if (broken) {
    return (
      <span className="flex items-center gap-1 text-xs font-medium text-destructive">
        <CircleAlert className="size-4" aria-hidden="true" /> {__("Needs attention", "bizreview")}
      </span>
    );
  }
  if (connected) {
    return (
      <span className="flex items-center gap-1 text-xs font-medium text-emerald-700 dark:text-emerald-400">
        <CircleCheck className="size-4" aria-hidden="true" /> {__("Connected", "bizreview")}
      </span>
    );
  }
  return <span className="text-xs text-muted-foreground">{__("Not connected", "bizreview")}</span>;
}

/** Card of a network or review platform with its state. A click opens it. */
export default function PlatformCard({ id, name, note, locked, connected, broken, onClick }) {
  return (
    <button
      type="button"
      onClick={onClick}
      className="flex h-full w-full cursor-pointer flex-col justify-between gap-4 rounded-lg border border-border bg-card p-4 text-left transition hover:border-primary hover:shadow-sm focus-visible:ring-2 focus-visible:ring-ring"
    >
      <span className="flex w-full items-start justify-between gap-2">
        <PlatformMark id={id} />
        <Status locked={locked} connected={connected} broken={broken} />
      </span>
      <span className="flex w-full items-end justify-between gap-2">
        <span className="min-w-0">
          <span className="block text-sm font-semibold break-words text-foreground">{name}</span>
          <span className="block text-xs text-muted-foreground">{note}</span>
        </span>
        <span className="flex size-8 shrink-0 items-center justify-center rounded-md bg-muted text-foreground" aria-hidden="true">
          {connected ? <Settings2 className="size-4" /> : <Plus className="size-4" />}
        </span>
      </span>
    </button>
  );
}

export const CARD_GRID = "m-0 grid list-none grid-cols-1 gap-3 p-0 min-[520px]:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4";
