import Dashboard from "./pages/Dashboard";
import Builder from "./pages/Builder";
import OwnReviews from "./pages/OwnReviews";
import RecordEditor from "./pages/RecordEditor";
import Reviews from "./pages/Reviews";
import Collect from "./pages/Collect";
import Platforms from "./pages/Platforms";
import FeedEditor from "./pages/FeedEditor";
import Feeds from "./pages/Feeds";
import WidgetEditor from "./pages/WidgetEditor";
import Widgets from "./pages/Widgets";
import Wizard from "./pages/Wizard";
import Settings from "./pages/Settings";
import Help from "./pages/Help";
import { EDITION_ROUTES } from "./edition";

/** The WordPress top-level page the app is mounted on (unchanged since 1.x). */
export const PAGE_SLUG = "bizreview-setting-admin";

const slug = (path) => (path === "/" ? PAGE_SLUG : `${PAGE_SLUG}#${path}`);

/**
 * Route table. `slug` is what WordPress puts in the menu link, so a menu
 * click can be matched to a route and a route to a menu item. Every slug is
 * the same page with another fragment, so WordPress is not asked again.
 */
export const ROUTES = [
  { path: "/", slug: slug("/"), Component: Dashboard },
  { path: "/start", slug: slug("/"), Component: Wizard },
  { path: "/widgets", slug: slug("/widgets"), Component: Widgets },
  { path: "/widgets/:id", slug: slug("/widgets"), Component: WidgetEditor },
  { path: "/reviews", slug: slug("/reviews"), Component: Reviews },
  { path: "/reviews/own", slug: slug("/reviews"), Component: OwnReviews },
  { path: "/reviews/:id", slug: slug("/reviews"), Component: RecordEditor },
  { path: "/platforms", slug: slug("/platforms"), Component: Platforms },
  { path: "/feeds", slug: slug("/feeds"), Component: Feeds },
  { path: "/feeds/:id", slug: slug("/feeds"), Component: FeedEditor },
  { path: "/collect", slug: slug("/collect"), Component: Collect },
  { path: "/collect/:tab", slug: slug("/collect"), Component: Collect },
  { path: "/builder", slug: slug("/widgets"), Component: Builder },
  { path: "/settings", slug: slug("/settings"), Component: Settings },
  { path: "/help", slug: slug("/help"), Component: Help },
  ...EDITION_ROUTES.map((r) => ({ ...r, slug: slug(r.menu || r.path) })),
];

/** Map a WordPress menu slug to its route path (null if not one of ours). */
export function slugToPath(value) {
  return ROUTES.find((r) => r.slug === value)?.path ?? null;
}

/** Map the current path to the menu slug that should be highlighted. */
export function pathToSlug(path) {
  const exact = ROUTES.find((r) => r.path === path);
  if (exact) return exact.slug;
  const parent = ROUTES.find((r) => r.path.includes("/:") && path.startsWith(`${r.path.split("/:")[0]}/`));
  return parent ? parent.slug : PAGE_SLUG;
}

/** The menu slug in a WordPress admin link, or null. */
export function pageSlugFromHref(href) {
  try {
    const url = new URL(href, window.location.href);
    const page = url.searchParams.get("page");
    return page ? page + url.hash : null;
  } catch {
    return null;
  }
}

/**
 * Tab links of the settings page before 1.7.0 / 2.9.0 (#admin_greview).
 * Bookmarks and the notices shown to administrators still use them.
 */
const OLD_TABS = {
  "/sources": "/platforms",
  "/admin_greview": "/settings?section=google",
  "/admin_builder": "/builder",
  "/admin_fbreview": "/settings?section=facebook",
  "/admin_yelp": "/settings?section=yelp",
  "/admin_pro": "/reviews",
};

/** Where to go from a path that is not a route. */
export function fallbackFor(pathname) {
  return OLD_TABS[pathname] || "/";
}
