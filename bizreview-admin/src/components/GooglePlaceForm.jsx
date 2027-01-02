import { useState } from "react";
import { Loader2, MapPin, Search } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Field } from "@/components/parts";
import { api, dropBootstrap } from "@/lib/api";
import { __ } from "@/lib/i18n";

const ENABLE = "https://console.cloud.google.com/apis/library/places.googleapis.com";
const KEYS = "https://console.cloud.google.com/apis/credentials";
const linkClass = "font-medium text-primary underline underline-offset-2";

/** A Place ID has no spaces and is long; a business name is not. */
const isPlaceId = (text) => /^[A-Za-z0-9_-]{25,}$/.test(text);

/**
 * Connect a Google place with the site's own key: search for the business,
 * click it, done. Asks for the key only when none is saved yet. Nothing is
 * saved until Google has accepted both.
 *
 * @param {boolean}  hasKey A key is saved.
 * @param {string}   [name] Search text to begin with.
 * @param {Function} onDone Called with { id, place }.
 */
export default function GooglePlaceForm({ hasKey, name = "", onDone }) {
  const [key, setKey] = useState("");
  const [text, setText] = useState(name);
  const [items, setItems] = useState(null);
  const [error, setError] = useState("");
  const [busy, setBusy] = useState("");

  const connect = async (place) => {
    setBusy(place.id);
    setError("");
    try {
      const done = await api("/sources", { method: "POST", body: { key, place_id: place.id, name: place.name || "" } });
      dropBootstrap("/settings");
      dropBootstrap("/builders");
      onDone(done);
    } catch (err) {
      setError(err.message);
      setBusy("");
    }
  };

  const search = async (e) => {
    e.preventDefault();
    const q = text.trim();
    if (isPlaceId(q)) {
      connect({ id: q });
      return;
    }
    setBusy("search");
    setError("");
    setItems(null);
    try {
      setItems((await api("/google/search", { method: "POST", body: { q, key } })).items);
    } catch (err) {
      setError(err.message);
    }
    setBusy("");
  };

  return (
    <form onSubmit={search} className="flex min-w-0 flex-col gap-4">
      {!hasKey && (
        <>
          <ol className="m-0 flex list-decimal flex-col gap-1 pl-5 text-sm text-muted-foreground">
            <li className="m-0">
              <a className={linkClass} href={ENABLE} target="_blank" rel="noreferrer">
                {__("Open Google Cloud", "bizreview")}
              </a>{" "}
              {__("and click “Enable”.", "bizreview")}
            </li>
            <li className="m-0">
              <a className={linkClass} href={KEYS} target="_blank" rel="noreferrer">
                {__("Create an API key", "bizreview")}
              </a>{" "}
              {__("and copy it here. You do this only once.", "bizreview")}
            </li>
          </ol>
          <Field label={__("Google API key", "bizreview")} htmlFor="bizreview-place-key">
            <Input id="bizreview-place-key" className="font-mono" autoComplete="off" data-1p-ignore spellCheck={false} required value={key} onChange={(e) => setKey(e.target.value.trim())} />
          </Field>
        </>
      )}
      <Field label={__("Your business", "bizreview")} htmlFor="bizreview-place-search" help={__("Add the city if the name is common. A Place ID works too.", "bizreview")}>
        <span className="flex gap-2">
          <Input id="bizreview-place-search" className="min-w-0 flex-1" autoComplete="off" data-1p-ignore spellCheck={false} required value={text} onChange={(e) => setText(e.target.value)} placeholder={__("Name of your business", "bizreview")} />
          <Button type="submit" disabled={Boolean(busy)}>
            {busy === "search" ? <Loader2 className="animate-spin" /> : <Search />} {__("Search", "bizreview")}
          </Button>
        </span>
      </Field>
      {items && items.length > 0 && (
        <div>
          <ul aria-label={__("Found places", "bizreview")} className="m-0 flex list-none flex-col gap-2 p-0">
            {items.map((place) => (
              <li key={place.id} className="m-0">
                <button
                  type="button"
                  disabled={Boolean(busy)}
                  onClick={() => connect(place)}
                  className="flex w-full cursor-pointer items-center gap-3 rounded-lg border border-border bg-card p-3 text-left transition hover:border-primary focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-60"
                >
                  {busy === place.id ? <Loader2 className="size-4 shrink-0 animate-spin text-primary" /> : <MapPin className="size-4 shrink-0 text-primary" />}
                  <span className="min-w-0">
                    <span className="block text-sm font-medium break-words text-foreground">{place.name}</span>
                    <span className="block text-xs text-muted-foreground">{place.detail}</span>
                  </span>
                </button>
              </li>
            ))}
          </ul>
          <p className="m-0 mt-2 text-right text-xs text-muted-foreground" translate="no">
            Google Maps
          </p>
        </div>
      )}
      <p role="status" className="m-0 text-sm text-muted-foreground empty:hidden">
        {items && !items.length ? __("Google found nothing with this name. Try the name and the city.", "bizreview") : ""}
      </p>
      {error && (
        <p role="alert" className="m-0 text-sm font-medium text-destructive">
          {error}
        </p>
      )}
    </form>
  );
}
