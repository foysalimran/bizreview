import { useEffect, useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import { Copy, LayoutTemplate, Plus, Trash2 } from "lucide-react";

import ConfirmDialog from "@/components/ConfirmDialog";
import { ShortcodeChip } from "@/components/RecordChips";
import Usage from "@/components/Usage";
import { Empty, ListSkeleton, Page, PageHeader } from "@/components/parts";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { useToast } from "@/hooks/use-toast";
import { api } from "@/lib/api";
import { __, sprintf } from "@/lib/i18n";

/** Saved widgets. */
export default function Widgets() {
  const { toast } = useToast();
  const navigate = useNavigate();
  const [items, setItems] = useState(null);
  const [error, setError] = useState("");
  const [deleting, setDeleting] = useState(null);

  useEffect(() => {
    let cancelled = false;
    api("/widgets")
      .then((d) => !cancelled && setItems(d.items))
      .catch((e) => !cancelled && setError(e.message));
    return () => {
      cancelled = true;
    };
  }, []);

  const fail = (e) => toast({ title: __("Error", "bizreview"), description: e.message, variant: "destructive" });

  const duplicate = async (id) => {
    try {
      const copy = await api(`/widgets/${id}/duplicate`, { method: "POST" });
      navigate(`/widgets/${copy.id}`);
    } catch (e) {
      fail(e);
    }
  };

  const remove = async () => {
    const { id } = deleting;
    setDeleting(null);
    try {
      await api(`/widgets/${id}`, { method: "DELETE" });
      setItems((list) => list.filter((w) => w.id !== id));
      toast({ title: __("Widget deleted.", "bizreview") });
    } catch (e) {
      fail(e);
    }
  };

  const add = (
    <Button asChild>
      <Link to="/widgets/new">
        <Plus /> {__("Add widget", "bizreview")}
      </Link>
    </Button>
  );

  return (
    <Page>
      <PageHeader title={__("Widgets", "bizreview")} subtitle={__("Design once, show anywhere. A change here updates every page that uses the widget.", "bizreview")}>
        {items?.length > 0 && add}
      </PageHeader>
      <Card className="gap-0 overflow-hidden rounded-lg p-0 shadow-sm">
        {error ? (
          <p className="m-0 p-6 text-sm text-destructive">{error}</p>
        ) : !items ? (
          <ListSkeleton rows={4} />
        ) : !items.length ? (
          <Empty
            icon={LayoutTemplate}
            title={__("No widgets yet", "bizreview")}
            text={__("Choose where your reviews come from, set the layout and place it on a page. Shortcodes and blocks you already use keep working.", "bizreview")}
            action={
              <Button asChild>
                <Link to="/start">
                  <Plus /> {__("Create your first widget", "bizreview")}
                </Link>
              </Button>
            }
          />
        ) : (
          <div className="relative overflow-x-auto">
            <table className="w-full border-collapse text-sm">
              <thead>
                <tr className="border-b border-border bg-muted/40 text-left text-xs text-muted-foreground">
                  {[__("Name", "bizreview"), __("Layout", "bizreview"), __("Platform", "bizreview"), __("Used on", "bizreview"), __("Shortcode", "bizreview")].map((label) => (
                    <th key={label} scope="col" className="px-4 py-3 font-medium whitespace-nowrap">
                      {label}
                    </th>
                  ))}
                  <th scope="col" className="px-4 py-3">
                    <span className="sr-only">{__("Actions", "bizreview")}</span>
                  </th>
                </tr>
              </thead>
              <tbody>
                {items.map((w) => (
                  <tr key={w.id} className="border-b border-border last:border-b-0 hover:bg-muted/30">
                    <td className="min-w-40 px-4 py-3">
                      <Link to={`/widgets/${w.id}`} className="font-medium text-foreground no-underline hover:underline">
                        {w.title}
                      </Link>
                    </td>
                    <td className="px-4 py-3 whitespace-nowrap">{w.layout}</td>
                    <td className="px-4 py-3">{w.source || <span className="text-destructive">{__("No platform", "bizreview")}</span>}</td>
                    <td className="px-4 py-3">
                      <Usage usage={w.usage} />
                    </td>
                    <td className="px-4 py-3 whitespace-nowrap">
                      <ShortcodeChip code={`[bizreview id="${w.id}"]`} toast={toast} />
                    </td>
                    <td className="px-4 py-3 text-right whitespace-nowrap">
                      <Button size="icon" variant="ghost" aria-label={sprintf(/* translators: %s: widget name. */ __("Duplicate %s", "bizreview"), w.title)} onClick={() => duplicate(w.id)}>
                        <Copy />
                      </Button>
                      <Button size="icon" variant="ghost" aria-label={sprintf(/* translators: %s: widget name. */ __("Delete %s", "bizreview"), w.title)} onClick={() => setDeleting(w)}>
                        <Trash2 />
                      </Button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Card>
      <ConfirmDialog
        open={Boolean(deleting)}
        onOpenChange={() => setDeleting(null)}
        onConfirm={remove}
        title={__("Delete this widget?", "bizreview")}
        description={
          deleting?.usage.length
            ? sprintf(
                /* translators: %s: list of page titles. */
                __("It is used on: %s. The reviews disappear from there. This cannot be undone.", "bizreview"),
                deleting.usage.map((u) => u.title).join(", "),
              )
            : __("Pages that show it will be left without it. This cannot be undone.", "bizreview")
        }
      />
    </Page>
  );
}
