import { __ } from "@/lib/i18n";
import { cn } from "@/lib/utils";
import { EDITION_NAV, EDITION_REVIEW_NAV } from "@/edition";

/**
 * The top bar's entries, shared by the desktop bar and the mobile menu.
 * An entry with `children` opens a menu. The edition adds its own screens.
 */
export const NAV_LINKS = [
  { to: "/", end: true, label: __("Dashboard", "bizreview") },
  { to: "/platforms", label: __("Platforms", "bizreview") },
  {
    label: __("Widgets", "bizreview"),
    children: [
      { to: "/widgets", label: __("All widgets", "bizreview") },
      ...EDITION_NAV,
      { to: "/builder", label: __("Classic shortcodes", "bizreview") },
    ],
  },
  { to: "/feeds", label: __("Social feeds", "bizreview") },
  {
    label: __("Reviews", "bizreview"),
    children: [
      { to: "/reviews", end: true, label: __("All reviews", "bizreview") },
      { to: "/reviews/own", label: __("Your own reviews", "bizreview") },
      ...EDITION_REVIEW_NAV,
    ],
  },
  {
    label: __("Collect reviews", "bizreview"),
    children: [
      { to: "/collect/form", label: __("Review form", "bizreview") },
      { to: "/collect/links", label: __("Links and QR codes", "bizreview") },
      { to: "/collect/emails", label: __("Email requests", "bizreview") },
      { to: "/collect/shop", label: __("WooCommerce", "bizreview") },
    ],
  },
  { to: "/settings", label: __("Settings", "bizreview") },
  { to: "/help", label: __("Get help", "bizreview") },
];

/** True when `to` matches the current pathname (exact when `end`, else prefix). */
export function isPathActive(pathname, to, end) {
  return pathname === to || (!end && pathname.startsWith(`${to}/`));
}

export function isItemActive(pathname, item) {
  if (item.children) return item.children.some((c) => isPathActive(pathname, c.to, c.end));
  return isPathActive(pathname, item.to, item.end);
}

export const navItemClass = (active) =>
  cn(
    "inline-flex cursor-pointer items-center gap-1 whitespace-nowrap rounded-lg border border-transparent bg-transparent px-3 py-2.5 text-sm font-medium leading-none tracking-wide no-underline transition-colors",
    active
      ? "bg-accent text-accent-foreground"
      : "text-foreground/80 hover:bg-accent hover:text-accent-foreground",
  );

export const mobileItemClass = (active) =>
  cn(
    "block rounded-md px-3 py-2.5 text-sm font-medium no-underline transition-colors",
    active
      ? "bg-accent text-accent-foreground"
      : "text-muted-foreground hover:bg-accent hover:text-foreground",
  );
