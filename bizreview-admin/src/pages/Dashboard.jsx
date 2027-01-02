import { useEffect, useState } from "react";
import { Link } from "react-router-dom";
import { ArrowRight, LayoutTemplate, MessageSquareQuote, Plug, Plus } from "lucide-react";

import { Page, PageHeader, Section } from "@/components/parts";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { api } from "@/lib/api";
import { __ } from "@/lib/i18n";
import { DASHBOARD_NOTES, QUICK_LINKS, SUBTITLE } from "@/edition";

function Stat({ to, icon: Icon, value, label }) {
  return (
    <Link to={to} className="flex items-center gap-4 rounded-lg border border-border bg-card p-5 no-underline shadow-sm transition-shadow hover:shadow-md">
      <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-accent text-foreground">
        <Icon className="size-5" aria-hidden="true" />
      </span>
      <span>
        <span className="block text-2xl leading-tight font-semibold text-foreground">{value ?? "–"}</span>
        <span className="block text-sm text-muted-foreground">{label}</span>
      </span>
    </Link>
  );
}

/** Start page: the first widget, then an overview. */
export default function Dashboard() {
  const [widgets, setWidgets] = useState(null);
  const [counts, setCounts] = useState(null);
  const [sources, setSources] = useState(null);

  useEffect(() => {
    let cancelled = false;
    const load = (path, done) =>
      api(path)
        .then((d) => !cancelled && done(d))
        .catch(() => {});
    load("/widgets", (d) => setWidgets(d.items));
    load("/inbox", (d) => setCounts(d.counts));
    load("/sources", (d) => setSources(d.items));
    return () => {
      cancelled = true;
    };
  }, []);

  return (
    <Page>
      <PageHeader title={__("Dashboard", "bizreview")} subtitle={SUBTITLE}>
        {widgets?.length > 0 && (
          <Button asChild>
            <Link to="/widgets/new">
              <Plus /> {__("Add widget", "bizreview")}
            </Link>
          </Button>
        )}
      </PageHeader>

      {widgets?.length === 0 && (
        <Card className="mb-5 flex-row flex-wrap items-center justify-between gap-4 rounded-lg p-6 shadow-sm">
          <div className="min-w-0 flex-1 basis-80">
            <h2 className="m-0 text-lg font-semibold text-foreground">{__("Create your first review widget", "bizreview")}</h2>
            <p className="m-0 mt-1 text-sm text-muted-foreground">
              {__("Connect a platform, set the layout and place it on a page. Shortcodes, blocks and widgets you already use keep working as they are.", "bizreview")}
            </p>
          </div>
          <Button asChild>
            <Link to="/start">
              {__("Get started", "bizreview")} <ArrowRight />
            </Link>
          </Button>
        </Card>
      )}

      <div className="grid gap-5 sm:grid-cols-3">
        <Stat to="/widgets" icon={LayoutTemplate} value={widgets?.length} label={__("Widgets", "bizreview")} />
        <Stat to="/reviews" icon={MessageSquareQuote} value={counts?.shown} label={__("Stored reviews shown", "bizreview")} />
        <Stat to="/platforms" icon={Plug} value={sources?.length} label={__("Platforms", "bizreview")} />
      </div>

      <div className="mt-5 grid items-start gap-5 lg:grid-cols-2">
        <Section title={__("Your widgets", "bizreview")}>
          {widgets?.length > 0 ? (
            <ul className="m-0 flex list-none flex-col gap-3 p-0">
              {widgets.slice(0, 5).map((w) => (
                <li key={w.id} className="m-0 flex items-center justify-between gap-3 text-sm">
                  <Link to={`/widgets/${w.id}`} className="min-w-0 truncate font-medium text-foreground no-underline hover:underline">
                    {w.title}
                  </Link>
                  <span className="shrink-0 text-muted-foreground">{w.layout}</span>
                </li>
              ))}
            </ul>
          ) : (
            <p className="m-0 text-sm text-muted-foreground">{__("Widgets you create appear here.", "bizreview")}</p>
          )}
          <p className="m-0 border-t border-border pt-4 text-sm text-muted-foreground">
            {__("Looking for the shortcode builder?", "bizreview")}{" "}
            <Link className="font-medium text-primary underline underline-offset-2" to="/builder">
              {__("Classic shortcodes", "bizreview")}
            </Link>
          </p>
        </Section>
        <Section title={__("Good to know", "bizreview")}>
          <ul className="m-0 flex list-disc flex-col gap-2 pl-4 text-sm text-muted-foreground">
            {DASHBOARD_NOTES.map((note) => (
              <li key={note} className="m-0">
                {note}
              </li>
            ))}
          </ul>
        </Section>
      </div>

      {QUICK_LINKS.length > 0 && (
        <div className="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
          {QUICK_LINKS.map(({ to, icon: Icon, title, text, locked: Tag }) => (
            <Link key={to} to={to} className="rounded-lg border border-border bg-card p-5 no-underline shadow-sm transition-shadow hover:shadow-md">
              <span className="mb-3 flex size-9 items-center justify-center rounded-lg bg-accent text-foreground">
                <Icon className="size-4.5" aria-hidden="true" />
              </span>
              <h3 className="m-0 text-sm font-semibold text-foreground">
                {title}
                {Tag && <Tag />}
              </h3>
              <p className="m-0 mt-1 text-sm text-muted-foreground">{text}</p>
            </Link>
          ))}
        </div>
      )}
    </Page>
  );
}
