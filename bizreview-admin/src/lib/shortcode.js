import { isVisible } from "@/lib/dependency";

/** Starting values: every field's `initial` value, else its default. */
export function initialValues(fields) {
  const values = {};
  fields.forEach((f) => {
    if (f.id) values[f.id] = f.initial ?? f.default ?? "";
  });
  return values;
}

/**
 * The attributes to write into the shortcode: visible fields whose value is
 * not the shortcode's own default. `always` fields are written regardless
 * (the layout), `emit_empty` ones also when they were emptied on purpose.
 */
export function shortcodeAtts(fields, values) {
  const atts = {};
  fields.forEach((f) => {
    if (!f.id || !isVisible(f.dependency, values)) return;
    const value = String(values[f.id] ?? "").trim().replace(/["[\]]/g, "");
    const isDefault = value === String(f.default ?? "");
    if (f.always ? value !== "" : !isDefault && (value !== "" || f.emit_empty)) atts[f.id] = value;
  });
  return atts;
}

export function shortcodeText(tag, atts) {
  const parts = Object.entries(atts).map(([k, v]) => `${k}="${v}"`);
  return `[${[tag, ...parts].join(" ")}]`;
}
