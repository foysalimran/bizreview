/**
 * Recognize a platform by the link to a business page.
 */

/** The text as a full address, or "" when it is not a link. */
export function asLink(text) {
  const value = text.trim();
  if (/\s/.test(value) || !value.includes("/")) return "";
  try {
    const url = new URL(/^https?:\/\//i.test(value) ? value : `https://${value}`);
    return url.hostname.includes(".") ? url.href : "";
  } catch {
    return "";
  }
}

/**
 * Platform a link belongs to. PHP lists names such as "airbnb", which fits
 * airbnb.com and airbnb.co.uk, and full hosts such as "play.google.com".
 * The longest match wins.
 */
export function platformOf(link, platforms) {
  const host = new URL(link).hostname.toLowerCase();
  const labels = host.split(".");
  // The part before ".com" or ".co.uk".
  const site = labels[labels.length - (labels.length > 2 && labels[labels.length - 2].length <= 3 && labels[labels.length - 1].length === 2 ? 3 : 2)];
  let best = null;
  let length = 0;
  platforms.forEach((p) =>
    (p.hosts || []).forEach((h) => {
      const fits = h.includes(".") ? `.${host}.`.includes(`.${h}.`) : site === h;
      const size = h.includes(".") ? h.length + 100 : h.length;
      if (fits && size > length) {
        best = p;
        length = size;
      }
    }),
  );
  return best;
}

/** Name of the business in a Google Maps link, to search for it. */
export function mapsName(link) {
  const found = /\/maps\/place\/([^/@]+)/.exec(link || "") || /[?&]q=([^&]+)/.exec(link || "");
  try {
    return found ? decodeURIComponent(found[1].replace(/\+/g, " ")) : "";
  } catch {
    return "";
  }
}
