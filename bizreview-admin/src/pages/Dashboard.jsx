import { useEffect, useState } from "react";
import { Link } from "react-router-dom";
import { ArrowRight, Check } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Page, PageHeader, Section } from "@/components/parts";
import { ShortcodeChip } from "@/components/RecordChips";
import { useToast } from "@/hooks/use-toast";
import { api, bootstrap } from "@/lib/api";
import { cn } from "@/lib/utils";
import { __ } from "@/lib/i18n";
import { DASHBOARD_NOTES, QUICK_LINKS, SUBTITLE } from "@/edition";

const KEY_GUIDE = "https://developers.google.com/maps/documentation/places/web-service/get-api-key";
const PLACE_ID_FINDER = "https://developers.google.com/maps/documentation/places/web-service/place-id";

const linkClass = "font-medium text-primary underline underline-offset-2";

function Step({ number, done, title, text, children }) {
  return (
    <li className="m-0 flex gap-3 border-b border-border/60 py-4 first:pt-0 last:border-b-0 last:pb-0">
      <span
        className={cn(
          "flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold",
          done ? "bg-emerald-500 text-white" : "bg-muted text-muted-foreground",
        )}
      >
        {done ? <Check className="size-4" strokeWidth={3} aria-label={__("Done", "bizreview")} /> : number}
      </span>
      <div className="min-w-0">
        <h3 className="m-0 text-sm font-semibold text-foreground">{title}</h3>
        <p className="m-0 mt-1 text-sm text-muted-foreground">
          {text} {children}
        </p>
      </div>
    </li>
  );
}

/** Get Started: the setup checklist, a first shortcode and good to know. */
export default function Dashboard() {
  const { toast } = useToast();
  const [values, setValues] = useState(() => bootstrap("/settings")?.values || null);

  useEffect(() => {
    if (!values) {
      api("/settings")
        .then((d) => setValues(d.values))
        .catch(() => setValues({}));
    }
  }, [values]);

  const hasKey = Boolean(values?.gookey);
  const hasPlace = Boolean(values?.gplaceid);

  return (
    <Page>
      <PageHeader title={__("Get Started", "bizreview")} subtitle={SUBTITLE}>
        <Button asChild>
          <Link to="/builder">
            {__("Build a shortcode", "bizreview")} <ArrowRight />
          </Link>
        </Button>
      </PageHeader>

      <div className="grid items-start gap-5 lg:grid-cols-2">
        <Section title={__("Setup checklist", "bizreview")}>
          <ol className="m-0 list-none p-0">
            <Step
              number={1}
              done={hasKey}
              title={__("Create a Google API key", "bizreview")}
              text={__("In Google Cloud, enable “Places API (New)” and create an API key.", "bizreview")}
            >
              <a className={linkClass} href={KEY_GUIDE} target="_blank" rel="noreferrer">
                {__("How to get a key", "bizreview")}
              </a>
            </Step>
            <Step
              number={2}
              done={hasPlace}
              title={__("Find your Place ID", "bizreview")}
              text={__("Search for your business with Google’s Place ID Finder and copy the ID.", "bizreview")}
            >
              <a className={linkClass} href={PLACE_ID_FINDER} target="_blank" rel="noreferrer">
                {__("Open Place ID Finder", "bizreview")}
              </a>
            </Step>
            <Step
              number={3}
              done={hasKey && hasPlace}
              title={__("Save and test", "bizreview")}
              text={__("Enter both in the Google settings and click “Test connection”.", "bizreview")}
            >
              <Link className={linkClass} to="/settings?section=google">
                {__("Go to Google settings", "bizreview")}
              </Link>
            </Step>
            <Step
              number={4}
              title={__("Show your reviews", "bizreview")}
              text={__("Use the “Google Reviews (BizReview)” block, the Elementor widget, the sidebar widget or a shortcode.", "bizreview")}
            >
              <Link className={linkClass} to="/builder">
                {__("Build a shortcode", "bizreview")}
              </Link>
            </Step>
          </ol>
        </Section>

        <div className="flex flex-col gap-5">
          <Section title={__("Quick start", "bizreview")}>
            <p className="m-0 text-sm text-muted-foreground">
              {__("Paste this shortcode into any page or post to show your reviews in a modern grid:", "bizreview")}
            </p>
            <ShortcodeChip code={'[bizr_google_place style="grid"]'} toast={toast} className="self-start" />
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
      </div>

      <div className="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        {QUICK_LINKS.map(({ to, icon: Icon, title, text, locked: Tag }) => (
          <Link
            key={to}
            to={to}
            className="rounded-lg border border-border bg-card p-5 no-underline shadow-sm transition-shadow hover:shadow-md"
          >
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
    </Page>
  );
}
