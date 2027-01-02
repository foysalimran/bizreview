import { _n, sprintf } from "@/lib/i18n";

/** Where a widget or feed is used, as far as the pages' own text tells. */
export default function Usage({ usage }) {
  if (!usage.length) return <span className="text-muted-foreground">—</span>;
  const [first] = usage;
  return (
    <span>
      {first.link ? (
        <a className="text-foreground underline underline-offset-2" href={first.link}>
          {first.title}
        </a>
      ) : (
        first.title
      )}
      {usage.length > 1 && (
        <span className="text-muted-foreground" title={usage.slice(1).map((u) => u.title).join(", ")}>
          {" "}
          {
            /* translators: %d: number of further pages. */
            sprintf(_n("and %d more", "and %d more", usage.length - 1, "bizreview"), usage.length - 1)
          }
        </span>
      )}
    </span>
  );
}
