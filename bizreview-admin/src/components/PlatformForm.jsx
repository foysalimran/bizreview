import { useEffect, useRef, useState } from "react";
import { Eye, EyeOff } from "lucide-react";

import { MediaField } from "@/components/fields/FieldRenderer";
import { Field } from "@/components/parts";
import { Button } from "@/components/ui/button";
import { ButtonGroup, ButtonGroupItem } from "@/components/ui/button-group";
import { Input } from "@/components/ui/input";
import { __ } from "@/lib/i18n";

/** A key is hidden until the eye next to it is pressed. */
function Hidden({ on, children }) {
  const [shown, setShown] = useState(false);
  if (!on) return children("text");
  const Icon = shown ? EyeOff : Eye;
  return (
    <div className="flex gap-2">
      <div className="min-w-0 flex-1">{children(shown ? "text" : "password")}</div>
      <Button type="button" size="icon" variant="outline" aria-label={shown ? __("Hide the key", "bizreview") : __("Show the key", "bizreview")} onClick={() => setShown(!shown)}>
        <Icon />
      </Button>
    </div>
  );
}

/**
 * Form of a platform, made from the fields PHP describes.
 *
 * @param {Array}    fields   id, label, help, link, secret, optional, options…
 * @param {Object}   [values] Saved values.
 * @param {string}   [name]   Saved label.
 * @param {Function} onSubmit Gets { name, values }; what it throws is shown.
 * @param {boolean}  [open]   Show every field from the start.
 * @param {boolean}  [bare]   Show every field, and none for a name.
 * @param {boolean}  [now]    Submit at once, when nothing is missing.
 */
export default function PlatformForm({ fields, values: saved = {}, name: savedName = "", onSubmit, submitLabel, busyLabel, open = false, bare = false, now = false }) {
  const [values, setValues] = useState(() => Object.fromEntries(fields.map((f) => [f.id, saved[f.id] ?? f.default ?? ""])));
  const [name, setName] = useState(savedName);
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  const set = (id, value) => setValues((v) => ({ ...v, [id]: value }));

  // What has to be filled in comes first; the rest waits under "More details".
  const main = open || bare ? fields : fields.filter((f, i) => i === 0 || (!f.optional && f.default === undefined));
  const more = fields.filter((f) => !main.includes(f));

  const submit = async (e) => {
    e?.preventDefault();
    setBusy(true);
    setError("");
    try {
      await onSubmit({ name, values });
    } catch (err) {
      setError(err.message);
      setBusy(false);
    }
  };

  const started = useRef(false);
  useEffect(() => {
    if (now && !started.current && fields.every((f, i) => values[f.id] || (i > 0 && f.optional))) {
      started.current = true;
      submit();
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps -- Once, with the first values.
  }, []);

  const row = (f) => {
    const id = `bizreview-platform-${f.id}`;
    return (
      <Field
        key={f.id}
        label={f.optional ? `${f.label} ${__("(optional)", "bizreview")}` : f.label}
        htmlFor={f.options || f.type === "media" ? undefined : id}
        help={
          <>
            {f.saved ? __("Leave this empty to use the key you saved before.", "bizreview") : f.help}{" "}
            {f.link && (
              <a className="font-medium text-primary underline underline-offset-2" href={f.link} target="_blank" rel="noreferrer">
                {f.link_text || __("Learn more", "bizreview")}
              </a>
            )}
          </>
        }
      >
        {f.options ? (
          <ButtonGroup role="radiogroup" aria-label={f.label} className="self-start">
            {f.options.map((o, i) => (
              <ButtonGroupItem key={o} role="radio" aria-checked={values[f.id] === o} selected={values[f.id] === o} onClick={() => set(f.id, o)}>
                {f.names?.[i] ?? o}
              </ButtonGroupItem>
            ))}
          </ButtonGroup>
        ) : f.type === "media" ? (
          <MediaField value={values[f.id]?.id ? values[f.id] : ""} onChange={(v) => set(f.id, v)} />
        ) : (
          <Hidden on={f.secret}>
            {(type) => (
              <Input
                id={id}
                type={type}
                inputMode={f.type === "number" ? "decimal" : undefined}
                className={f.secret ? "font-mono" : ""}
                autoComplete="off"
                data-1p-ignore
                spellCheck={false}
                required={!f.optional}
                placeholder={f.placeholder}
                value={values[f.id]}
                onChange={(e) => set(f.id, e.target.value)}
              />
            )}
          </Hidden>
        )}
      </Field>
    );
  };

  const label = (
    <Field label={__("Name (optional)", "bizreview")} htmlFor="bizreview-platform-name" help={__("Useful with more than one location.", "bizreview")}>
      <Input id="bizreview-platform-name" value={name} onChange={(e) => setName(e.target.value)} />
    </Field>
  );

  return (
    <form onSubmit={submit} className="flex flex-col gap-4">
      {main.map(row)}
      {open && label}
      {!open && !bare && (
        <details>
          <summary className="cursor-pointer text-sm font-medium text-muted-foreground hover:text-foreground">{__("More details", "bizreview")}</summary>
          <div className="mt-4 flex flex-col gap-4">
            {more.map(row)}
            {label}
          </div>
        </details>
      )}
      {error && (
        <p role="alert" className="m-0 text-sm font-medium text-destructive">
          {error}
        </p>
      )}
      <Button type="submit" className={bare ? "h-11 w-full" : "self-start"} disabled={busy}>
        {busy ? busyLabel || __("Saving…", "bizreview") : submitLabel || __("Save", "bizreview")}
      </Button>
    </form>
  );
}

/** Values as REST expects them: an image is sent as its ID. */
export const cleanValues = (values) => Object.fromEntries(Object.entries(values).map(([k, v]) => [k, v && typeof v === "object" ? String(v.id || "") : String(v ?? "")]));
