import { createPortal } from "react-dom";
import { Loader2 } from "lucide-react";

import { __, sprintf } from "@/lib/i18n";

/** Covers the page until the browser has left it for a sign-in. */
export default function Leaving({ host }) {
  return createPortal(
    <div role="status" className="fixed inset-0 z-[100001] flex items-center justify-center bg-black/60 p-4">
      <div className="flex max-w-sm flex-col items-center gap-3 rounded-lg bg-background p-8 text-center text-foreground shadow-lg">
        <Loader2 className="size-8 animate-spin text-primary" aria-hidden="true" />
        <p className="m-0 text-lg font-semibold">{sprintf(/* translators: %s: address of a website. */ __("Redirecting to %s", "bizreview"), host)}</p>
        <p className="m-0 text-sm text-muted-foreground">{__("This may take up to 5 seconds.", "bizreview")}</p>
      </div>
    </div>,
    document.body,
  );
}
