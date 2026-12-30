import { Circle, Cog, KeyRound, MapPin, Star, ThumbsUp } from "lucide-react";

/**
 * Turn the settings schema into panels and the rail's entries.
 *
 * Lives in its own file because the rail and the settings screen both use it.
 */
export function buildModel(schema) {
  const panels = schema.map((s) => ({
    id: s.id,
    title: s.title,
    fields: s.fields || [],
    locked: Boolean(s.pro_only),
    description: s.description || "",
  }));
  const rail = schema.map((s) => ({
    type: "item",
    id: s.id,
    title: s.title,
    icon: s.icon,
    locked: Boolean(s.pro_only),
  }));
  return { panels, rail };
}

/** The icon names the section configs use (src/Admin/Views/Settings). */
const ICONS = { gear: Cog, "map-pin": MapPin, "thumbs-up": ThumbsUp, star: Star, key: KeyRound };

export function iconFor(icon) {
  return ICONS[icon] || Circle;
}

/**
 * The `section` in the URL. Also reads the raw hash (#/settings?section=…),
 * so a deep link works however the router exposes the query string.
 */
export function readSectionParam(searchParams) {
  const fromRouter = searchParams.get("section");
  if (fromRouter) return fromRouter;
  const hash = window.location.hash || "";
  const q = hash.indexOf("?");
  return q === -1 ? null : new URLSearchParams(hash.slice(q + 1)).get("section");
}
