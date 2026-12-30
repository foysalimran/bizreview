import { Plus, Star } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Page, PageHeader } from "@/components/parts";
import { UpgradeOverlay } from "@/components/ProGate";
import { __ } from "@/lib/i18n";

/** A picture of the Pro screen, not the screen itself: made-up rows. */
function ListPreview({ title, rows }) {
  return (
    <>
      <PageHeader title={title}>
        <Button tabIndex={-1}>
          <Plus /> {__("Add New", "bizreview")}
        </Button>
      </PageHeader>
      <Card className="gap-0 divide-y divide-border rounded-lg p-0 shadow-sm">
        {rows.map(([name, platform, rating]) => (
          <div key={name} className="flex items-center gap-4 px-5 py-4 text-sm">
            <span className="flex size-9 items-center justify-center rounded-full bg-muted font-semibold">{name.charAt(0)}</span>
            <span className="flex-1 font-medium text-foreground">{name}</span>
            <span className="text-muted-foreground">{platform}</span>
            <span className="inline-flex items-center gap-1 text-amber-500">
              {rating} <Star className="size-4" fill="currentColor" />
            </span>
          </div>
        ))}
      </Card>
    </>
  );
}

export function ReviewsPreview() {
  return (
    <Page>
      <UpgradeOverlay
        title={__("Your own reviews", "bizreview")}
        description={__("Add as many reviews and testimonials as you like, from any source, and group them in categories.", "bizreview")}
      >
        <ListPreview
          title={__("Custom Reviews", "bizreview")}
          rows={[
            ["Anna", "Google", 5],
            ["Ben", "Facebook", 5],
            ["Clara", "Trustpilot", 4],
            ["David", "Yelp", 5],
            ["Elena", "Google", 4],
          ]}
        />
      </UpgradeOverlay>
    </Page>
  );
}

export function BadgesPreview() {
  return (
    <Page>
      <UpgradeOverlay
        title={__("Rating badges", "bizreview")}
        description={__("Link to your review profiles with badges that show your rating and number of reviews.", "bizreview")}
      >
        <ListPreview
          title={__("Review Badges", "bizreview")}
          rows={[
            ["Google", "Google", 4.8],
            ["Facebook", "Facebook", 4.9],
            ["Trustpilot", "Trustpilot", 4.7],
            ["Yelp", "Yelp", 4.5],
          ]}
        />
      </UpgradeOverlay>
    </Page>
  );
}

