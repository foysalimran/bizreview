import { useEffect, useMemo, useRef, useState } from "react";
import { Link, useSearchParams } from "react-router-dom";
import { Check, Copy, LoaderCircle, RotateCcw } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import FieldRenderer from "@/components/fields/FieldRenderer";
import { Page, PageHeader, Section, Tabs, useDebounced } from "@/components/parts";
import { useToast } from "@/hooks/use-toast";
import { api, bootstrap } from "@/lib/api";
import { initialValues, shortcodeAtts, shortcodeText } from "@/lib/shortcode";
import { copyText } from "@/lib/utils";
import { __ } from "@/lib/i18n";

/**
 * The shortcode's real output. The server returns a complete page with the
 * same styles and scripts visitors get; the frame keeps them apart from the
 * admin's own.
 */
function Preview({ tag, atts }) {
  const [html, setHtml] = useState("");
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(true);
  const [height, setHeight] = useState(240);
  const frame = useRef(null);
  const body = useDebounced(JSON.stringify({ tag, atts }), 400);

  useEffect(() => {
    let cancelled = false;
    setBusy(true);
    setError("");
    api("/preview", { method: "POST", body: JSON.parse(body) })
      .then((d) => !cancelled && setHtml(d.html))
      .catch((e) => {
        if (cancelled) return;
        setError(e.message);
        setHtml("");
      })
      .finally(() => !cancelled && setBusy(false));
    return () => {
      cancelled = true;
    };
  }, [body]);

  // Sliders and images change the height after the page has loaded.
  const observer = useRef(null);
  const onLoad = () => {
    const doc = frame.current?.contentDocument;
    observer.current?.disconnect();
    if (!doc?.body) return;
    const measure = () => setHeight(Math.max(120, doc.body.offsetHeight));
    observer.current = new ResizeObserver(measure);
    observer.current.observe(doc.body);
    measure();
  };
  useEffect(() => () => observer.current?.disconnect(), []);

  return (
    <div aria-live="polite" aria-busy={busy} className="relative min-h-30">
      {busy && (
        <span className="absolute top-2 right-2 z-10 inline-flex items-center gap-1.5 rounded-md bg-card px-2 py-1 text-xs text-muted-foreground shadow-sm">
          <LoaderCircle className="size-3 animate-spin" /> {__("Loading preview…", "bizreview")}
        </span>
      )}
      {error && <p className="m-0 text-sm text-destructive">{error}</p>}
      {html && (
        <iframe
          ref={frame}
          title={__("Preview", "bizreview")}
          srcDoc={html}
          onLoad={onLoad}
          className="block w-full rounded-lg border border-border bg-white"
          style={{ height }}
        />
      )}
    </div>
  );
}

function ShortcodeBuilder({ builder }) {
  const { toast } = useToast();
  const [values, setValues] = useState(() => initialValues(builder.fields));
  const [copied, setCopied] = useState(false);
  const atts = useMemo(() => shortcodeAtts(builder.fields, values), [builder, values]);
  const code = shortcodeText(builder.tag, atts);

  const copy = async () => {
    try {
      await copyText(code);
      setCopied(true);
      setTimeout(() => setCopied(false), 1500);
    } catch {
      toast({
        title: __("Could not copy the shortcode", "bizreview"),
        description: __("Select it and copy manually.", "bizreview"),
        variant: "destructive",
      });
    }
  };

  return (
    <div className="grid items-start gap-5 lg:grid-cols-[360px_minmax(0,1fr)]">
      <div>
        <FieldRenderer
          fields={builder.fields}
          values={values}
          onChange={(id, value) => setValues((prev) => ({ ...prev, [id]: value }))}
          variant="row-stacked"
        />
        <Button type="button" variant="ghost" className="mt-3" onClick={() => setValues(initialValues(builder.fields))}>
          <RotateCcw /> {__("Reset options", "bizreview")}
        </Button>
      </div>
      <div className="flex min-w-0 flex-col gap-5 lg:sticky lg:top-26">
        <Section title={__("Your shortcode", "bizreview")}>
          <div className="flex flex-wrap items-center gap-3">
            <code className="min-w-0 flex-1 rounded-lg bg-muted px-3 py-2.5 font-mono text-xs break-all text-foreground">{code}</code>
            <Button type="button" onClick={copy}>
              {copied ? <Check /> : <Copy />} {copied ? __("Copied!", "bizreview") : __("Copy", "bizreview")}
            </Button>
          </div>
          {builder.note && <p className="m-0 text-xs text-muted-foreground">{builder.note}</p>}
        </Section>
        <Section title={__("Preview", "bizreview")}>
          {builder.ready ? (
            <Preview tag={builder.tag} atts={atts} />
          ) : (
            <p className="m-0 text-sm text-muted-foreground">
              {builder.setup.text}{" "}
              <Link className="font-medium text-primary underline underline-offset-2" to={builder.setup.to}>
                {builder.setup.link}
              </Link>
            </p>
          )}
        </Section>
      </div>
    </div>
  );
}

/** One tab per shortcode; its fields come from src/Admin/Views/Builder. */
export default function Builder() {
  const [params, setParams] = useSearchParams();
  const [builders, setBuilders] = useState(() => bootstrap("/builders")?.builders || null);
  const [failed, setFailed] = useState(false);

  useEffect(() => {
    if (!builders) {
      api("/builders")
        .then((d) => setBuilders(d.builders))
        .catch(() => setFailed(true));
    }
  }, [builders]);

  const current = builders?.find((b) => b.tag === params.get("type")) || builders?.[0];

  return (
    <Page>
      <PageHeader
        title={__("Shortcode Builder", "bizreview")}
        subtitle={current?.description || __("Choose options, preview the result and copy the shortcode.", "bizreview")}
      />
      {builders?.length > 1 && (
        <Card className="mb-5 rounded-lg p-2 shadow-sm">
          <Tabs
            label={__("Shortcode type", "bizreview")}
            tabs={builders.map((b) => ({ key: b.tag, label: b.title }))}
            value={current.tag}
            onChange={(type) => setParams({ type }, { replace: true })}
          />
        </Card>
      )}
      {failed && <p className="m-0 text-sm text-destructive">{__("Request failed. Please try again.", "bizreview")}</p>}
      {!builders && !failed && <Skeleton className="h-96 w-full rounded-xl" />}
      {current && <ShortcodeBuilder key={current.tag} builder={current} />}
    </Page>
  );
}
