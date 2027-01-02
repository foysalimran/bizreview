import { clsx } from "clsx";
import { twMerge } from "tailwind-merge";

export function cn(...inputs) {
  return twMerge(clsx(inputs));
}

/**
 * Parse JSON from a fetch Response, tolerating PHP notices that other plugins
 * may print before the body. Returns null if there is no JSON in it.
 */
export async function safeJson(response) {
  const text = await response.text();
  try {
    return JSON.parse(text);
  } catch {
    const idx = text.search(/[[{]/);
    if (idx > 0) {
      try {
        return JSON.parse(text.slice(idx));
      } catch {
        /* still invalid */
      }
    }
    return null;
  }
}

/** Copy text, also on http sites where the clipboard API is not available. */
export async function copyText(text) {
  if (navigator.clipboard && window.isSecureContext) {
    await navigator.clipboard.writeText(text);
    return;
  }
  const area = document.createElement("textarea");
  area.value = text;
  document.body.appendChild(area);
  area.select();
  const ok = document.execCommand("copy");
  document.body.removeChild(area);
  if (!ok) throw new Error("copy");
}

/** Offer a file for download. */
export function saveFile(blob, name) {
  const a = document.createElement("a");
  a.href = URL.createObjectURL(blob);
  a.download = name;
  a.click();
  setTimeout(() => URL.revokeObjectURL(a.href), 1000);
}
