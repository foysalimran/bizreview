/**
 * WordPress translations (`wp.i18n`, loaded as a dependency of the bundle).
 *
 * Always pass the literal text domain, e.g. __("Save", "bizreview"), so
 * tools/makepot-js.js can find the strings.
 */
const wpI18n = (typeof window !== "undefined" && window.wp && window.wp.i18n) || null;

export const __ = wpI18n ? wpI18n.__ : (text) => text;

export const _n = wpI18n ? wpI18n._n : (single, plural, number) => (number === 1 ? single : plural);

export const sprintf = wpI18n
  ? wpI18n.sprintf
  : (format, ...args) => {
      let next = 0;
      return String(format).replace(/%(?:(\d+)\$)?[sd]/g, (m, pos) => String(args[pos ? pos - 1 : next++] ?? ""));
    };
