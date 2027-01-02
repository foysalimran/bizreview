import { useState } from "react";
import { Loader2, Plus } from "lucide-react";

import { Button } from "@/components/ui/button";
import { useToast } from "@/hooks/use-toast";
import { __ } from "@/lib/i18n";

/**
 * The next step after connecting: make a feed or widget. It exists at once,
 * so its shortcode can be copied in the editor that opens.
 *
 * @param {string}   title    Heading.
 * @param {string}   text     Below it.
 * @param {string}   label    Of the button.
 * @param {Array}    items    { id, name } to choose from when there are several.
 * @param {string}   latest   Id that was connected just now.
 * @param {Function} onCreate Gets the id. Opens the editor when it is done.
 */
export default function CreatePanel({ title, text, label, items, latest, onCreate }) {
  const { toast } = useToast();
  const [picked, setPicked] = useState("");
  const [busy, setBusy] = useState(false);
  const id = [picked, latest].find((x) => x && items.some((i) => i.id === x)) || items[0].id;
  const create = async () => {
    setBusy(true);
    try {
      await onCreate(id);
    } catch (e) {
      toast({ title: __("Error", "bizreview"), description: e.message, variant: "destructive" });
      setBusy(false);
    }
  };
  return (
    <div className="flex min-w-0 flex-col gap-3 rounded-lg bg-muted p-4">
      <div>
        <h3 className="m-0 text-sm font-semibold text-foreground">{title}</h3>
        <p className="m-0 mt-1 text-sm text-muted-foreground">{text}</p>
      </div>
      {items.length > 1 && (
        <select className="!m-0 !h-10 w-full !max-w-none rounded-md border border-border !bg-background text-sm !text-foreground" aria-label={__("Account", "bizreview")} value={id} onChange={(e) => setPicked(e.target.value)}>
          {items.map((i) => (
            <option key={i.id} value={i.id}>
              {i.name}
            </option>
          ))}
        </select>
      )}
      <Button type="button" size="lg" className="w-full" disabled={busy} onClick={create}>
        {busy ? <Loader2 className="animate-spin" /> : <Plus />} {busy ? __("Creating…", "bizreview") : label}
      </Button>
    </div>
  );
}
