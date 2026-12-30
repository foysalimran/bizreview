/**
 * REST helpers for the admin app.
 */
import { safeJson } from "@/lib/utils";
import { __ } from "@/lib/i18n";

const config = window.bizreviewAdmin || {};

/**
 * Join an endpoint path onto the REST base.
 *
 * With "Plain" permalinks the base already has a query string
 * (index.php?rest_route=/bizreview/v1), so the path's own query is added
 * with "&" instead of a second "?".
 */
export function apiUrl(base, path) {
  const b = base || "";
  return b + (b.includes("?") ? path.replace("?", "&") : path);
}

/** Query string from an object, without empty values. */
export function qs(params) {
  const q = new URLSearchParams();
  Object.entries(params).forEach(([k, v]) => {
    if (v !== "" && v !== undefined && v !== null) q.set(k, String(v));
  });
  const s = q.toString();
  return s ? `?${s}` : "";
}

/**
 * Call the plugin's REST API. Resolves to the parsed body; rejects with an
 * Error holding the server's message (and `status`, `data`).
 */
export async function api(path, { method = "GET", body } = {}) {
  const res = await fetch(apiUrl(config.restUrl, path), {
    method,
    headers: { "Content-Type": "application/json", "X-WP-Nonce": config.nonce },
    body: body === undefined ? undefined : JSON.stringify(body),
  });
  const data = await safeJson(res);
  if (!res.ok || data === null) {
    const error = new Error(data?.message || __("Request failed. Please try again.", "bizreview"));
    error.status = res.status;
    error.data = data;
    throw error;
  }
  return data;
}

/**
 * Read the data PHP printed into the page for an endpoint, if it is still
 * there. Saves one request on the screen that is opened first.
 *
 * It is a snapshot from page load, so call dropBootstrap() after changing
 * anything it describes.
 */
export function bootstrap(path) {
  return config.bootstrap?.[path] ?? null;
}

export function dropBootstrap(path) {
  if (config.bootstrap) delete config.bootstrap[path];
}
