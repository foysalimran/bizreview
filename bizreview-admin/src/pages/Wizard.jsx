import { useEffect, useState } from "react";
import { Link } from "react-router-dom";
import { Check } from "lucide-react";

import { PlatformDialog, PlatformGrid, signedInTo, usePlatforms } from "@/components/AddPlatform";
import PlatformMark from "@/components/PlatformMark";
import PreviewFrame, { usePreview } from "@/components/PreviewFrame";
import { ShortcodeChip } from "@/components/RecordChips";
import { Page, Section } from "@/components/parts";
import { Button } from "@/components/ui/button";
import { Skeleton } from "@/components/ui/skeleton";
import { useSignInReturn } from "@/hooks/useSignInReturn";
import { useToast } from "@/hooks/use-toast";
import { api } from "@/lib/api";
import { cn } from "@/lib/utils";
import { __ } from "@/lib/i18n";
import { ImportDialog } from "@/edition";

const STEPS = [__("Connect", "bizreview"), __("Publish", "bizreview")];

function Steps({ current }) {
  return (
    <ol className="m-0 mb-6 flex list-none flex-wrap items-center justify-center gap-x-6 gap-y-2 p-0">
      {STEPS.map((label, i) => (
        <li key={label} aria-current={i === current ? "step" : undefined} className={cn("m-0 flex items-center gap-2 text-sm font-medium", i === current ? "text-foreground" : "text-muted-foreground")}>
          <span className={cn("flex size-7 items-center justify-center rounded-full text-xs font-semibold", i < current ? "bg-emerald-500 text-white" : i === current ? "bg-primary text-primary-foreground" : "bg-muted")}>
            {i < current ? <Check className="size-4" strokeWidth={3} aria-label={__("Done", "bizreview")} /> : i + 1}
          </span>
          {label}
        </li>
      ))}
    </ol>
  );
}

function SourceOption({ source, text, onClick }) {
  return (
    <button
      type="button"
      onClick={onClick}
      className="flex cursor-pointer items-center gap-3 rounded-lg border border-border bg-card p-4 text-left shadow-sm transition hover:border-primary focus-visible:ring-2 focus-visible:ring-ring"
    >
      <PlatformMark id={source.platform} />
      <span className="min-w-0">
        <span className="block truncate text-sm font-semibold text-foreground">{source.name || source.label}</span>
        <span className="block text-sm text-muted-foreground">{text}</span>
      </span>
    </button>
  );
}

const SOURCE_TEXT = { own: __("Reviews and testimonials you add yourself. No account needed.", "bizreview"), woocommerce: __("What customers wrote about your products.", "bizreview") };

function Published({ widget }) {
  const { toast } = useToast();
  const [page, setPage] = useState(null);
  const [busy, setBusy] = useState(false);
  const makePage = async () => {
    setBusy(true);
    try {
      setPage(await api(`/widgets/${widget.id}/page`, { method: "POST" }));
    } catch (e) {
      toast({ title: __("Error", "bizreview"), description: e.message, variant: "destructive" });
    }
    setBusy(false);
  };
  const preview = usePreview("/widgets/preview", { settings: widget.settings });
  return (
    <div className="flex flex-col gap-5">
      <Section title={__("Your widget is ready", "bizreview")}>
        <div className="flex flex-wrap items-center gap-2">
          {page ? (
            <>
              <Button asChild>
                <a href={page.edit}>{__("Open the page and publish it", "bizreview")}</a>
              </Button>
              <Button variant="outline" asChild>
                <a href={page.view} target="_blank" rel="noreferrer">
                  {__("Look at it first", "bizreview")}
                </a>
              </Button>
            </>
          ) : (
            <Button onClick={makePage} disabled={busy}>
              {busy ? __("Creating the page…", "bizreview") : __("Create a page with it", "bizreview")}
            </Button>
          )}
        </div>
        <p className="m-0 text-sm text-muted-foreground">
          {__("Or put it on a page you already have: add the “BizReview Widget” block or Elementor widget there, or paste this shortcode:", "bizreview")}
        </p>
        <ShortcodeChip code={`[bizreview id="${widget.id}"]`} toast={toast} className="self-start" />
        <div className="flex flex-wrap gap-2">
          <Button variant="outline" asChild>
            <Link to={`/widgets/${widget.id}`}>{__("Customize", "bizreview")}</Link>
          </Button>
          <Button variant="outline" asChild>
            <Link to="/">{__("Go to the dashboard", "bizreview")}</Link>
          </Button>
        </div>
      </Section>
      {preview.note && <p className="m-0 text-sm text-muted-foreground">{preview.note} {__("The preview uses sample reviews.", "bizreview")}</p>}
      <PreviewFrame {...preview} width={1200} />
    </div>
  );
}

/** First widget in two steps: connect, publish. */
export default function Wizard() {
  const { toast } = useToast();
  const [setup, setSetup] = useState(null);
  const [sources, setSources] = useState(null);
  const [error, setError] = useState("");
  const [adding, setAdding] = useState(null);
  const [importing, setImporting] = useState(null);
  const platforms = usePlatforms();
  const signedIn = useSignInReturn("reviews");
  const returned = signedInTo(platforms.data, signedIn);
  const returnedFlow = returned?.flow;
  useEffect(() => {
    if (returnedFlow) setAdding(returned);
    // eslint-disable-next-line react-hooks/exhaustive-deps -- Once for each sign-in.
  }, [returnedFlow]);
  const [widget, setWidget] = useState(null);
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    let cancelled = false;
    Promise.all([api("/widgets/editor"), api("/sources")])
      .then(([editor, list]) => {
        if (cancelled) return;
        setSetup(editor);
        setSources(list);
      })
      .catch((e) => !cancelled && setError(e.message));
    return () => {
      cancelled = true;
    };
  }, []);

  const create = async (source, more = []) => {
    if (busy) return;
    setBusy(true);
    try {
      const saved = await api("/widgets", {
        method: "POST",
        body: { title: __("My reviews", "bizreview"), settings: { ...setup.defaults, source, ...(more.length ? { more_sources: more.join(",") } : {}) } },
      });
      setWidget(saved);
    } catch (e) {
      toast({ title: __("Error", "bizreview"), description: e.message, variant: "destructive" });
    }
    setBusy(false);
  };

  return (
    <Page>
      <h1 className="m-0 mb-5 text-center text-xl font-semibold text-foreground">{__("Show your reviews in two steps", "bizreview")}</h1>
      <Steps current={widget ? 1 : 0} />
      {error && <p className="m-0 text-sm text-destructive">{error}</p>}
      {!setup && !error && <Skeleton className="mx-auto h-72 w-full max-w-2xl rounded-xl" />}
      {setup && !widget && (
        <div inert={busy || undefined} className={cn("mx-auto flex max-w-5xl flex-col gap-6", busy && "opacity-60")}>
          <Section title={__("Where are your reviews?", "bizreview")}>
            <PlatformGrid data={platforms.data} onPick={setAdding} />
          </Section>
          <div>
            <h2 className="m-0 mb-3 text-base font-semibold text-foreground">{__("Or use what is already here", "bizreview")}</h2>
            <div className="grid gap-3 sm:grid-cols-2">
              {sources.items.map((s) => (
                <SourceOption key={s.id} source={s} text={SOURCE_TEXT[s.provider] || s.label} onClick={() => create(s.id)} />
              ))}
            </div>
          </div>
          <PlatformDialog
            platform={adding}
            hasKey={sources.hasKey}
            back="/start"
            onClose={() => setAdding(null)}
            onDone={async (done) => {
              setAdding(null);
              if (!done.imported) {
                create(done.id, (done.ids || []).slice(1));
                return;
              }
              // Reviews of these platforms come from a file or by hand first.
              try {
                const next = await api("/sources");
                setSources(next);
                setImporting(next.items.find((s) => s.id === done.id));
              } catch (e) {
                setError(e.message);
              }
            }}
          />
          {importing && ImportDialog && (
            <ImportDialog
              source={importing}
              onClose={() => {
                const { id } = importing;
                setImporting(null);
                create(id);
              }}
            />
          )}
        </div>
      )}
      {widget && <Published widget={widget} />}
    </Page>
  );
}
