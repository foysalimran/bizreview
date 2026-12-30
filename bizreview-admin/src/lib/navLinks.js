import { __ } from "@/lib/i18n";
import { cn } from "@/lib/utils";
import { EDITION_NAV } from "@/edition";

/**
 * The top bar's entries, shared by the desktop bar and the mobile menu.
 * An entry with `children` opens a menu. The edition adds its own screens.
 */
export const NAV_LINKS = [
  { to: "/", end: true, label: __("Get Started", "bizreview") },
  ...EDITION_NAV,
  { to: "/builder", label: __("Shortcode Builder", "bizreview") },
  { to: "/settings", label: __("Settings", "bizreview") },
  { to: "/help", label: __("Get Help", "bizreview") },
];

/** True when `to` matches the current pathname (exact when `end`, else prefix). */
export function isPathActive(pathname, to, end) {
  return pathname === to || (!end && pathname.startsWith(`${to}/`));
}

export function isItemActive(pathname, item) {
  if (item.children) return item.children.some((c) => isPathActive(pathname, c.to, c.end));
  return isPathActive(pathname, item.to, item.end);
}

/** The nav's real destinations (mobile menu). */
export function flatLinks() {
  return NAV_LINKS.flatMap((item) => item.children || [item]);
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
