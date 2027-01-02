import { useEffect, useRef, useState } from "react";
import { LoaderCircle } from "lucide-react";

import { useDebounced } from "@/components/parts";
import { api } from "@/lib/api";
import { cn } from "@/lib/utils";
import { __ } from "@/lib/i18n";

/** Ask the server for a preview, a moment after the last change. */
export function usePreview(path, body) {
  const [state, setState] = useState({ html: "", error: "", busy: true, note: "" });
  const json = useDebounced(JSON.stringify(body), 400);

  useEffect(() => {
    let cancelled = false;
    setState((s) => ({ ...s, busy: true }));
    api(path, { method: "POST", body: JSON.parse(json) })
      .then((d) => !cancelled && setState({ html: d.html, note: d.note || "", sample: d.sample !== false, error: "", busy: false }))
      .catch((e) => !cancelled && setState({ html: "", note: "", error: e.message, busy: false }));
    return () => {
      cancelled = true;
    };
  }, [path, json]);

  return state;
}

/**
 * On a site the widget keeps some distance from the edge of the screen. In a
 * bare preview it takes the whole width, with just enough room for the shadows
 * of the cards. A widget with a background keeps its space.
 */
const BARE = `<style>
.bizr:not([style*="background"]) .bizr__inner{padding-inline:0}
body:has(> .bizr:not([style*="background"])),body:has(> .bizr-f:not([style*="background"])){padding:2px 3px 14px}
</style></head>`;

/**
 * What visitors see. The server returns a complete page with the styles and
 * scripts of the site; the frame keeps them apart from the admin's own.
 *
 * With a `width` the page is laid out at that width and scaled down to fit,
 * so a wide layout can be judged on a narrow screen. It is never shown larger
 * than `max`; `onScale` hears the size it is shown at. `bare` leaves out the
 * border, for use inside a card.
 *
 * `scroll` limits the height. Its scrollbar sits in the padding of the card
 * and the page inside keeps the measured width: if the scrollbar took part of
 * that width, the page would shrink until no scrollbar is needed, grow again,
 * and flicker without end.
 */
export default function PreviewFrame({ html, error, busy, width = 0, max = 1, onScale, bare, scroll, className }) {
  const box = useRef(null);
  const frame = useRef(null);
  const observer = useRef(null);
  const [height, setHeight] = useState(240);
  const [room, setRoom] = useState(0);

  useEffect(() => {
    const sizes = new ResizeObserver(([entry]) => setRoom(entry.contentRect.width));
    sizes.observe(box.current);
    return () => sizes.disconnect();
  }, []);

  // Sliders and images change the height after the page has loaded.
  const onLoad = () => {
    const doc = frame.current?.contentDocument;
    observer.current?.disconnect();
    if (!doc?.body) return;
    const measure = () => setHeight(Math.max(120, doc.body.offsetHeight));
    observer.current = new ResizeObserver(measure);
    observer.current.observe(doc.body);
    measure();
  };
  useEffect(() => () => observer.current?.disconnect(), []);

  const scale = width && room ? Math.min(max, room / width) : 1;
  useEffect(() => {
    if (room) onScale?.(scale);
  }, [room, scale, onScale]);

  const page = html && (
    <div className={cn("mx-auto overflow-hidden bg-white", !bare && "rounded-lg border border-border")} style={{ width: width ? width * scale : "100%", height: height * scale }}>
      <iframe
        ref={frame}
        title={__("Preview", "bizreview")}
        srcDoc={bare ? html.replace("</head>", () => BARE) : html}
        onLoad={onLoad}
        className="block max-w-none origin-top-left border-0"
        style={{ width: width || "100%", height, transform: scale < 1 ? `scale(${scale})` : undefined }}
      />
    </div>
  );

  return (
    <div ref={box} aria-live="polite" aria-busy={busy} className={cn("relative min-h-30 w-full", className)}>
      {busy && (
        <span className="absolute top-2 right-2 z-10 inline-flex items-center gap-1.5 rounded-md bg-card px-2 py-1 text-xs text-muted-foreground shadow-sm">
          <LoaderCircle className="size-3 animate-spin" /> {__("Loading preview…", "bizreview")}
        </span>
      )}
      {error && <p className="m-0 text-sm text-destructive">{error}</p>}
      {scroll ? (
        <div className={cn("-mr-[17px] overflow-x-hidden overflow-y-auto", scroll)}>
          <div style={{ width: room || undefined }}>{page}</div>
        </div>
      ) : (
        page
      )}
    </div>
  );
}
