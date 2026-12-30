import { useState } from "react";
import { CircleCheck, CircleX, LoaderCircle, PlugZap } from "lucide-react";

import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";
import { api } from "@/lib/api";
import { __, _n, sprintf } from "@/lib/i18n";

/** Rating line of a Google answer, e.g. "4.8 ★ · 123 ratings · …". */
function summary(data) {
  if (data.message) return data.message;
  const parts = [];
  if (data.rating) parts.push(`${data.rating} ★`);
  parts.push(
    /* translators: %d: number of ratings on Google. */
    sprintf(_n("%d rating", "%d ratings", data.total, "bizreview"), data.total),
    /* translators: %d: number of reviews. */
    sprintf(_n("%d review returned", "%d reviews returned", data.reviews, "bizreview"), data.reviews),
  );
  if (data.api) parts.push(data.api);
  return parts.join(" · ");
}

/**
 * "Test connection" (and a button to clear the cache) under the API fields.
 *
 * The values on the screen are sent, saved or not. The PHP field says which:
 * `test` is the endpoint, `params` maps its parameters to field ids, and
 * `fill` the empty fields to complete with the answer, `clear_cache` is the
 * label of the second button.
 */
export default function ConnectionTest({ field, values, onChange }) {
  const [busy, setBusy] = useState("");
  const [result, setResult] = useState(null);

  const run = async (kind, request) => {
    setBusy(kind);
    setResult(null);
    try {
      setResult({ ok: true, kind, data: await request() });
    } catch (e) {
      setResult({ ok: false, kind, message: e.message });
    }
    setBusy("");
  };

  const test = () =>
    run("test", async () => {
      const body = {};
      Object.entries(field.params || {}).forEach(([param, id]) => {
        body[param] = values[id] ?? "";
      });
      const data = await api(field.test, { method: "POST", body });
      Object.entries(field.fill || {}).forEach(([id, key]) => {
        if (!values[id] && data[key]) onChange(id, data[key]);
      });
      return data;
    });

  const clear = () => run("clear", () => api("/tools/clear-cache", { method: "POST" }));
  const data = result?.data;

  return (
    <div className="flex flex-col gap-3">
      <div className="flex flex-wrap items-center gap-2">
        <Button type="button" variant="outline" onClick={test} disabled={Boolean(busy)}>
          {busy === "test" ? <LoaderCircle className="animate-spin" /> : <PlugZap />}
          {busy === "test" ? __("Testing…", "bizreview") : __("Test connection", "bizreview")}
        </Button>
        {field.clear_cache && (
          <Button type="button" variant="ghost" onClick={clear} disabled={Boolean(busy)}>
            {busy === "clear" && <LoaderCircle className="animate-spin" />}
            {field.clear_cache}
          </Button>
        )}
      </div>
      <div role="status" aria-live="polite">
        {result && (
          <div
            className={cn(
              "flex max-w-xl items-start gap-2.5 rounded-lg border px-3 py-2.5 text-sm",
              result.ok
                ? "border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200"
                : "border-destructive/40 bg-destructive/5 text-destructive",
            )}
          >
            {result.ok ? <CircleCheck className="mt-0.5 size-4 shrink-0" /> : <CircleX className="mt-0.5 size-4 shrink-0" />}
            <div className="min-w-0 break-words">
              {result.ok ? (
                <>
                  {data.name && <strong className="block font-semibold">{data.name}</strong>}
                  {data.address && <span className="block">{data.address}</span>}
                  <span className="block">{summary(data)}</span>
                  {data.legacy && (
                    <span className="mt-1 block">
                      {__("This key uses the older Places API. It still works; enable “Places API (New)” in Google Cloud when you can.", "bizreview")}
                    </span>
                  )}
                </>
              ) : (
                result.message
              )}
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
