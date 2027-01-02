import { Circle, Cog, Database, KeyRound, MapPin, Star, ThumbsUp } from "lucide-react";

import { __ } from "@/lib/i18n";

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
  // Same groups in both editions; a section without one goes to the first.
  const groups = GROUPS.map((group, i) => ({ ...group, items: rail.filter((n) => group.ids.includes(n.id) || (i === 0 && !GROUPS.some((g) => g.ids.includes(n.id)))) })).filter((g) => g.items.length);
  return { panels, rail: groups };
}

const GROUPS = [
  { title: __("Basics", "bizreview"), ids: ["general", "data", "license"] },
  { title: __("Connections", "bizreview"), ids: ["google", "facebook", "yelp"] },
];

/** The icon names the section configs use (src/Admin/Views/Settings). */
const ICONS = { gear: Cog, "map-pin": MapPin, "thumbs-up": ThumbsUp, star: Star, key: KeyRound, database: Database };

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
