import { ExternalLink } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Page, PageHeader, Section } from "@/components/parts";
import { __ } from "@/lib/i18n";
import { HELP_LINKS, SHORTCODES } from "@/edition";

/** Get Help: documentation, support and the list of shortcodes. */
export default function Help() {
  return (
    <Page>
      <PageHeader title={__("Get help", "bizreview")} subtitle={__("Guides, support and a list of the shortcodes.", "bizreview")} />
      <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        {HELP_LINKS.map(({ icon: Icon, title, text, href, button }) => (
          <Section key={href}>
            <span className="flex size-10 items-center justify-center rounded-lg bg-accent text-foreground">
              <Icon className="size-5" aria-hidden="true" />
            </span>
            <div>
              <h2 className="m-0 text-sm font-semibold text-foreground">{title}</h2>
              <p className="m-0 mt-1 text-sm text-muted-foreground">{text}</p>
            </div>
            <Button asChild variant="outline" className="mt-auto self-start">
              <a href={href} target="_blank" rel="noreferrer">
                {button} <ExternalLink />
              </a>
            </Button>
          </Section>
        ))}
      </div>
      <div className="mt-5">
        <Section title={__("Shortcodes", "bizreview")}>
          <dl className="m-0 flex flex-col gap-3">
            {SHORTCODES.map(({ code, text }) => (
              <div key={code} className="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:gap-4">
                <dt className="shrink-0 sm:w-64">
                  <code className="rounded bg-muted px-2 py-1 font-mono text-xs text-foreground">{code}</code>
                </dt>
                <dd className="m-0 text-sm text-muted-foreground">{text}</dd>
              </div>
            ))}
          </dl>
        </Section>
      </div>
    </Page>
  );
}
