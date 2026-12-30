/**
 * What differs between BizReview and BizReview Pro. Everything outside this
 * folder is the same in both plugins (apart from the text domain).
 */
import { Award, BookOpen, LifeBuoy, MessageSquareQuote, Share2, Sparkles } from "lucide-react";

import { ProTag } from "@/components/ProGate";
import { __ } from "@/lib/i18n";
import { BadgesPreview, ReviewsPreview } from "./ProPreviews";

const config = window.bizreviewAdmin || {};

export const BRAND = __("BizReview", "bizreview");

export const SUBTITLE = __("Google reviews for your website", "bizreview");

export const EDITION_NAV = [
  { to: "/reviews", label: __("Reviews", "bizreview") },
  { to: "/badges", label: __("Badges", "bizreview") },
];

/** `menu` is the route whose WordPress menu entry is highlighted. */
export const EDITION_ROUTES = [
  { path: "/reviews", menu: "/", Component: ReviewsPreview },
  { path: "/badges", menu: "/", Component: BadgesPreview },
];

export const DASHBOARD_NOTES = [
  __("Google’s API returns up to 5 reviews per place, chosen by Google.", "bizreview"),
  __("Reviews are cached, so Google is contacted at most once per cache period for each place.", "bizreview"),
  __("Styles and scripts load only on pages that show reviews.", "bizreview"),
  __("If reviews are missing, administrators see the reason on the page; visitors see nothing.", "bizreview"),
];

export const QUICK_LINKS = [
  {
    to: "/reviews",
    icon: MessageSquareQuote,
    title: __("Your own reviews", "bizreview"),
    text: __("Add as many reviews and testimonials as you like, from any source, and group them in categories.", "bizreview"),
    locked: ProTag,
  },
  {
    to: "/badges",
    icon: Award,
    title: __("Rating badges", "bizreview"),
    text: __("Link to your review profiles with badges that show your rating and number of reviews.", "bizreview"),
    locked: ProTag,
  },
  {
    to: "/settings?section=facebook",
    icon: Share2,
    title: __("Facebook and Yelp", "bizreview"),
    text: __("Show Facebook recommendations with your own Page access token, and Yelp excerpts with your own Yelp API plan.", "bizreview"),
    locked: ProTag,
  },
];

export const HELP_LINKS = [
  {
    icon: BookOpen,
    title: __("Setup guide", "bizreview"),
    text: __("How to get a Google API key and show your first reviews.", "bizreview"),
    href: "https://wordpress.org/plugins/bizreview/#installation",
    button: __("Read the guide", "bizreview"),
  },
  {
    icon: LifeBuoy,
    title: __("Support", "bizreview"),
    text: __("Ask a question in the support forum on WordPress.org.", "bizreview"),
    href: "https://wordpress.org/support/plugin/bizreview/",
    button: __("Open the forum", "bizreview"),
  },
  {
    icon: Sparkles,
    title: __("BizReview Pro", "bizreview"),
    text: __("Show your own reviews, rating badges, Facebook recommendations and Yelp excerpts.", "bizreview"),
    href: config.proUrl,
    button: __("Upgrade to Pro", "bizreview"),
  },
];

export const SHORTCODES = [{ code: "[bizr_google_place]", text: __("Google reviews of your business.", "bizreview") }];
