import { useEffect, useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import { Copy, Plug, Plus, Trash2 } from "lucide-react";

import ConfirmDialog from "@/components/ConfirmDialog";
import PlatformMark from "@/components/PlatformMark";
import { ShortcodeChip } from "@/components/RecordChips";
import SocialNetworks from "@/components/SocialNetworks";
import Usage from "@/components/Usage";
import { ListSkeleton, Page, PageHeader, Section } from "@/components/parts";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { useToast } from "@/hooks/use-toast";
import { api } from "@/lib/api";
import { __, sprintf } from "@/lib/i18n";

/** Saved social feeds. Before there is one: the networks to connect. */
export default function Feeds() {
  const { toast } = useToast();
  const navigate = useNavigate();
  const [data, setData] = useState(null);
  const [error, setError] = useState("");
  const [deleting, setDeleting] = useState(null);

  useEffect(() => {
    let cancelled = false;
    api("/feeds")
      .then((d) => !cancelled && setData(d))
      .catch((e) => !cancelled && setError(e.message));
    return () => {
      cancelled = true;
    };
  }, []);

  const fail = (e) => toast({ title: __("Error", "bizreview"), description: e.message, variant: "destructive" });

  const duplicate = async (id) => {
    try {
      const copy = await api(`/feeds/${id}/duplicate`, { method: "POST" });
      navigate(`/feeds/${copy.id}`);
    } catch (e) {
      fail(e);
    }
  };

  const remove = async () => {
    const { path, done } = deleting;
    setDeleting(null);
    try {
      setData(await api(path, { method: "DELETE" }));
      toast({ title: done });
    } catch (e) {
      fail(e);
    }
  };

  const askFeed = (f) =>
    setDeleting({
      path: `/feeds/${f.id}`,
      title: __("Delete this feed?", "bizreview"),
      done: __("Feed deleted.", "bizreview"),
      text: f.usage.length
        ? sprintf(/* translators: %s: list of page titles. */ __("It is used on: %s. The posts disappear from there. This cannot be undone.", "bizreview"), f.usage.map((u) => u.title).join(", "))
        : __("Pages that show it will be left without it. This cannot be undone.", "bizreview"),
    });

  return (
    <Page>
      <PageHeader title={__("Social feeds", "bizreview")} subtitle={__("Show your newest posts from Instagram, Facebook, YouTube, TikTok and X. They update by themselves.", "bizreview")}>
        {data?.items.length > 0 && (
          <>
            <Button variant="outline" asChild>
              <Link to="/platforms" state={{ tab: "feeds" }}>
                <Plug /> {__("Accounts", "bizreview")}
              </Link>
            </Button>
            <Button asChild>
              <Link to="/feeds/new">
                <Plus /> {__("Add feed", "bizreview")}
              </Link>
            </Button>
          </>
        )}
      </PageHeader>
      {data && !data.items.length && (
        <Section title={data.accounts.length ? __("Click your network to create a feed, or connect another one", "bizreview") : __("Where are your posts?", "bizreview")}>
          <SocialNetworks />
        </Section>
      )}
      {error && <p className="m-0 text-sm text-destructive">{error}</p>}
      {!data && !error && <ListSkeleton rows={4} />}
      {data?.items.length > 0 && (
        <Card className="gap-0 overflow-hidden rounded-lg p-0 shadow-sm">
          <div className="relative overflow-x-auto">
            <table className="w-full border-collapse text-sm">
              <thead>
                <tr className="border-b border-border bg-muted/40 text-left text-xs text-muted-foreground">
                  {[__("Name", "bizreview"), __("Account", "bizreview"), __("Layout", "bizreview"), __("Used on", "bizreview"), __("Shortcode", "bizreview")].map((label) => (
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
                {data.items.map((f) => (
                  <tr key={f.id} className="border-b border-border last:border-b-0 hover:bg-muted/30">
                    <td className="min-w-40 px-4 py-3">
                      <Link to={`/feeds/${f.id}`} className="font-medium text-foreground no-underline hover:underline">
                        {f.title}
                      </Link>
                    </td>
                    <td className="px-4 py-3">
                      {f.account ? (
                        <span className="flex items-center gap-2">
                          <PlatformMark id={f.account.platform} className="size-6 text-xs" /> {f.account.name}
                        </span>
                      ) : (
                        <span className="text-destructive">{__("Not connected", "bizreview")}</span>
                      )}
                    </td>
                    <td className="px-4 py-3 whitespace-nowrap">{f.layout}</td>
                    <td className="px-4 py-3">
                      <Usage usage={f.usage} />
                    </td>
                    <td className="px-4 py-3 whitespace-nowrap">
                      <ShortcodeChip code={`[bizreview_feed id="${f.id}"]`} toast={toast} />
                    </td>
                    <td className="px-4 py-3 text-right whitespace-nowrap">
                      <Button size="icon" variant="ghost" aria-label={sprintf(/* translators: %s: feed name. */ __("Duplicate %s", "bizreview"), f.title)} onClick={() => duplicate(f.id)}>
                        <Copy />
                      </Button>
                      <Button size="icon" variant="ghost" aria-label={sprintf(/* translators: %s: feed name. */ __("Delete %s", "bizreview"), f.title)} onClick={() => askFeed(f)}>
                        <Trash2 />
                      </Button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Card>
      )}
      <ConfirmDialog open={Boolean(deleting)} onOpenChange={() => setDeleting(null)} onConfirm={remove} title={deleting?.title} description={deleting?.text} />
    </Page>
  );
}
