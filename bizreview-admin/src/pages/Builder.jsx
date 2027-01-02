import { useEffect, useMemo, useState } from "react";
import { Link, useNavigate, useSearchParams } from "react-router-dom";
import { Check, Copy, LayoutTemplate, RotateCcw } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { FieldCard } from "@/components/fields/FieldRenderer";
import PreviewFrame, { usePreview } from "@/components/PreviewFrame";
import { Page, PageHeader, Section, Tabs } from "@/components/parts";
import { useToast } from "@/hooks/use-toast";
import { api, bootstrap } from "@/lib/api";
import { initialValues, shortcodeAtts, shortcodeText } from "@/lib/shortcode";
import { copyText } from "@/lib/utils";
import { __ } from "@/lib/i18n";

/** The shortcode's real output. */
function Preview({ tag, atts }) {
  const preview = usePreview("/preview", { tag, atts });
  return <PreviewFrame {...preview} />;
}

/** Shortcodes with a source that widgets can use too. */
const WIDGET_TAGS = ["bizr_google_place", "bizr_custom_reviews"];

/** Copy the options into a new widget. Pages with the shortcode do not change. */
function MakeWidget({ tag, atts }) {
  const { toast } = useToast();
  const navigate = useNavigate();
  const [busy, setBusy] = useState(false);

  const make = async () => {
    setBusy(true);
    try {
      const widget = await api("/widgets/from-shortcode", { method: "POST", body: { tag, atts } });
      navigate(`/widgets/${widget.id}`);
    } catch (e) {
      toast({ title: __("Error", "bizreview"), description: e.message, variant: "destructive" });
      setBusy(false);
    }
  };

  return (
    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-4">
      <p className="m-0 min-w-0 flex-1 text-sm text-muted-foreground">
        {__("Save these options as a widget to change the design later without editing your pages. This shortcode keeps working.", "bizreview")}
      </p>
      <Button type="button" variant="outline" onClick={make} disabled={busy}>
        <LayoutTemplate /> {__("Make this a widget", "bizreview")}
      </Button>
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
    <div className="grid items-start gap-5 lg:grid-cols-[minmax(360px,2fr)_minmax(0,3fr)]">
      <div>
        <FieldCard
          fields={builder.fields}
          values={values}
          onChange={(id, value) => setValues((prev) => ({ ...prev, [id]: value }))}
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
          {WIDGET_TAGS.includes(builder.tag) && <MakeWidget tag={builder.tag} atts={atts} />}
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
        title={__("Classic shortcodes", "bizreview")}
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
