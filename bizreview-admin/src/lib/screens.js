import { Laptop, Monitor, Smartphone, Tablet, TabletSmartphone } from "lucide-react";

import { isVisible } from "@/lib/dependency";
import { __ } from "@/lib/i18n";

/**
 * The screens an option can have its own number for, the largest first, as in
 * src/Frontend/Columns.php. `width` is the size of the preview.
 */
export const SCREENS = [
  { id: "large", width: 1210, icon: Monitor, label: __("Large Desktop", "bizreview") },
  { id: "desktop", width: 1100, icon: Laptop, label: __("Desktop", "bizreview") },
  { id: "tablet", width: 800, icon: Tablet, label: __("Tablet", "bizreview") },
  { id: "landscape", width: 640, icon: TabletSmartphone, label: __("Mobile Landscape", "bizreview") },
  { id: "phone", width: 390, icon: Smartphone, label: __("Mobile", "bizreview") },
];

/** The screen a value belongs to, when its option has a number for each screen. */
export function screenOf(fields, key) {
  const field = fields.find((f) => f.ids?.includes(key));
  return field && SCREENS[field.ids.indexOf(key)].id;
}

/** The number on each screen, as Columns::of() counts them. */
export function columnsOf(field, values) {
  let last = Number(field.default);
  const auto = field.auto_when && isVisible(field.auto_when.dependency, values) ? field.auto_when.auto : field.auto;
  return field.ids.map((id, i) => {
    const own = Number(values[id]) || 0;
    last = Math.min(field.max, own > 0 ? own : i === 0 ? last : Math.min(last, auto[i - 1]));
    return last;
  });
}
