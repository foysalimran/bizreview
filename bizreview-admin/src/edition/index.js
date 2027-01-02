/**
 * What differs between BizReview and BizReview Pro. Everything outside this
 * folder is the same in both plugins (apart from the text domain).
 */
import { Award, BookOpen, Images, LifeBuoy, Send, Share2, Sparkles } from "lucide-react";

import { ProTag } from "@/components/ProGate";
import { __ } from "@/lib/i18n";
import { BadgesPreview } from "./ProPreviews";

const config = window.bizreviewAdmin || {};

export const BRAND = __("BizReview", "bizreview");

export const SUBTITLE = __("Show the reviews of your business on your website", "bizreview");

/** Own reviews can be sorted into categories. */
export const HAS_CATEGORIES = false;

/** More entries in the "Reviews" menu. */
export const EDITION_REVIEW_NAV = [];

/** More entries in the "Widgets" menu. */
export const EDITION_NAV = [{ to: "/badges", label: __("Review badges", "bizreview"), locked: true }];

/** Pro screens the shared pages open. */
export const ImportDialog = null;
export const ImportedDialog = null;

/** What Pro adds to the widget editor and the Collect screens. */
export const LOCKED = {
  layouts: [
    { value: "spotlight", label: __("Spotlight", "bizreview") },
    { value: "marquee", label: __("Moving band", "bizreview") },
  ],
  feedLayouts: [{ value: "highlight", label: __("Highlight", "bizreview") }],
  placements: [
    { value: "popup", label: __("Review popups", "bizreview") },
    { value: "bar", label: __("Bar across the page", "bizreview") },
  ],
  options: {
    reviews: [__("Several platforms in one widget", "bizreview"), __("Filter by words", "bizreview"), __("Categories for your own reviews", "bizreview")],
    layout: [__("“Load more” button", "bizreview")],
    content: [__("Your replies and customer photos", "bizreview")],
    style: [__("Speech bubbles, centered cards, hearts and other symbols", "bizreview")],
    feedPosts: [__("Instagram hashtags and Facebook events", "bizreview"), __("Several accounts in one feed", "bizreview"), __("Only posts with a word or hashtag", "bizreview"), __("Hide single posts, most popular first", "bizreview")],
    feedLayout: [__("“Load more” button", "bizreview")],
    feedContent: [__("Open posts in a popup", "bizreview"), __("Link posts to your products", "bizreview")],
    placement: [__("Choose pages for each widget", "bizreview"), __("Open all reviews from the badge", "bizreview")],
    form: [__("Photo uploads", "bizreview"), __("Cloudflare Turnstile spam protection", "bizreview")],
  },
};

/** `menu` is the route whose WordPress menu entry is highlighted. */
export const EDITION_ROUTES = [
  { path: "/badges", menu: "/widgets", Component: BadgesPreview },
];

export const DASHBOARD_NOTES = [
  __("Google’s API returns up to 5 reviews per place, chosen by Google.", "bizreview"),
  __("Reviews are cached, so Google is contacted at most once per cache period for each place.", "bizreview"),
  __("Styles and scripts load only on pages that show reviews.", "bizreview"),
  __("If reviews are missing, administrators see the reason on the page; visitors see nothing.", "bizreview"),
];

export const QUICK_LINKS = [
  {
    to: "/badges",
    icon: Award,
    title: __("Review badges", "bizreview"),
    text: __("Link to your review profiles with badges that show your rating and number of reviews.", "bizreview"),
    locked: ProTag,
  },
  {
    to: "/feeds",
    icon: Images,
    title: __("Social feeds", "bizreview"),
    text: __("Show your posts from Instagram, Facebook, YouTube, TikTok and X.", "bizreview"),
  },
  {
    to: "/collect",
    icon: Send,
    title: __("Collect reviews", "bizreview"),
    text: __("Put a review form on your site, share your review links and ask customers by email.", "bizreview"),
  },
  {
    to: "/platforms",
    icon: Share2,
    title: __("60 platforms", "bizreview"),
    text: __("Airbnb, Booking.com, Tripadvisor, Facebook, Trustpilot, Etsy and many more, combined in one widget.", "bizreview"),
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
    text: __("60 platforms, combined widgets, popups, photo reviews and automatic review requests for WooCommerce.", "bizreview"),
    href: config.proUrl,
    button: __("Upgrade to Pro", "bizreview"),
  },
];

export const SHORTCODES = [
  { code: '[bizreview id="…"]', text: __("A widget you designed.", "bizreview") },
  { code: '[bizreview_feed id="…"]', text: __("A social feed you designed.", "bizreview") },
  { code: "[bizreview_form]", text: __("The review form.", "bizreview") },
  { code: "[bizr_google_place]", text: __("Google reviews of your business.", "bizreview") },
];
