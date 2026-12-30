import { useCallback, useEffect, useMemo, useState } from "react";
import { useSearchParams } from "react-router-dom";
import { Check, EllipsisVertical, PanelLeft, RotateCcw, Save } from "lucide-react";

import { Card, CardContent } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { Button } from "@/components/ui/button";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import ConfirmDialog from "@/components/ConfirmDialog";
import { UpgradeOverlay } from "@/components/ProGate";
import FieldRenderer from "@/components/fields/FieldRenderer";
import SettingsRail from "@/components/layout/SettingsRail";
import { buildModel, readSectionParam } from "@/lib/settingsRailModel";
import { useSaveShortcut } from "@/hooks/useSaveShortcut";
import { useToast } from "@/hooks/use-toast";
import { api, bootstrap, dropBootstrap } from "@/lib/api";
import { __ } from "@/lib/i18n";

const config = window.bizreviewAdmin || {};
const ENDPOINT = "/settings";
const SECTION_KEY = "bizreview_settings_active_section";

/* Fields set with one click save themselves; typed fields wait for "Save".
   A field can opt out with `autosave: false` in its PHP config. */
const AUTOSAVE_TYPES = new Set(["switcher", "select", "button_set"]);

const same = (a, b) => JSON.stringify(a ?? null) === JSON.stringify(b ?? null);

function readStoredSection() {
  try {
    return localStorage.getItem(SECTION_KEY);
  } catch {
    return null;
  }
}

/**
 * The settings, drawn from the PHP schema: GET /settings returns
 * `{schema, values}` and POST takes `{values}`. The `?section=` in the URL is
 * the open section, so every section can be linked to.
 */
export default function SettingsScreen() {
  const { toast } = useToast();
  const [searchParams, setSearchParams] = useSearchParams();
  // PHP prints the sections and the first payload into the page, so the first
  // visit needs no request.
  const [first] = useState(() => bootstrap(ENDPOINT));
  const [schema, setSchema] = useState(first?.schema || config.settingsNav || []);
  const [values, setValues] = useState(first?.values || {});
  const [initial, setInitial] = useState(first?.values || {});
  const [loading, setLoading] = useState(!first);
  const [failed, setFailed] = useState(false);
  const [saving, setSaving] = useState(false);
  const [saved, setSaved] = useState(false);
  // Values the server refused, by field id. Shown next to the field.
  const [errors, setErrors] = useState({});
  const [mobileOpen, setMobileOpen] = useState(false);
  const [confirmReset, setConfirmReset] = useState(false);

  useEffect(() => {
    if (first) return undefined;
    let cancelled = false;
    api(ENDPOINT)
      .then((d) => {
        if (cancelled) return;
        setSchema(d.schema);
        setValues(d.values);
        setInitial(d.values);
        setLoading(false);
      })
      .catch(() => !cancelled && setFailed(true));
    return () => {
      cancelled = true;
    };
  }, [first]);

  const { panels, rail } = useMemo(() => buildModel(schema), [schema]);

  const requested = readSectionParam(searchParams);
  const stored = readStoredSection();
  const known = (id) => panels.some((p) => p.id === id);
  const active = known(requested) ? requested : known(stored) ? stored : panels[0]?.id;
  const panel = panels.find((p) => p.id === active);

  const selectSection = useCallback(
    (id, replace = false) => {
      try {
        localStorage.setItem(SECTION_KEY, id);
      } catch {
        /* no storage (private mode) */
      }
      setSearchParams({ section: id }, { replace });
    },
    [setSearchParams],
  );

  // Always show the open section in the URL.
  useEffect(() => {
    if (active && requested !== active) selectSection(active, true);
  }, [active, requested, selectSection]);

  // Leaving with unsaved text in a field: let the browser ask.
  const dirty = !same(values, initial);
  useEffect(() => {
    if (!dirty) return undefined;
    const warn = (e) => e.preventDefault();
    window.addEventListener("beforeunload", warn);
    return () => window.removeEventListener("beforeunload", warn);
  }, [dirty]);

  /**
   * Save the given values. The server merges them into the stored settings,
   * so one switch can be saved without the half-typed key beside it.
   */
  const persist = async (part) => {
    setSaving(true);
    try {
      const data = await api(ENDPOINT, { method: "POST", body: { values: part } });
      dropBootstrap(ENDPOINT);
      dropBootstrap("/builders");
      const keys = Object.keys(part);
      const stored = Object.fromEntries(keys.filter((k) => k in data.values).map((k) => [k, data.values[k]]));
      // Keep what was typed while the request was running.
      setValues((prev) => {
        const next = { ...prev };
        Object.entries(stored).forEach(([k, v]) => {
          if (same(prev[k], part[k])) next[k] = v;
        });
        return next;
      });
      setInitial((prev) => ({ ...prev, ...stored }));
      if (keys.length > 1) {
        setSaved(true);
        setTimeout(() => setSaved(false), 3000);
      }
      toast({ title: __("Success", "bizreview"), description: __("Settings saved.", "bizreview") });
    } catch (e) {
      const rejected = e.data?.errors;
      if (rejected) {
        setErrors((prev) => ({ ...prev, ...rejected }));
        // The refused field may be in another section (Ctrl+S saves all).
        const id = Object.keys(rejected)[0];
        const owner = panels.find((p) => p.fields.some((f) => f.id === id));
        if (owner && owner.id !== active) selectSection(owner.id);
      }
      toast({ title: __("Not saved", "bizreview"), description: e.message, variant: "destructive" });
    } finally {
      setSaving(false);
    }
  };

  const setField = (id, value) => {
    setValues((prev) => ({ ...prev, [id]: value }));
    setSaved(false);
    setErrors((prev) => {
      if (!(id in prev)) return prev;
      const next = { ...prev };
      delete next[id];
      return next;
    });
    const field = panel?.fields.find((f) => f.id === id);
    if (field && AUTOSAVE_TYPES.has(field.type) && field.autosave !== false && !same(initial[id], value)) {
      persist({ [id]: value });
    }
  };

  const save = () => {
    setErrors({});
    persist(values);
  };

  const resetSection = () => {
    setConfirmReset(false);
    const defaults = {};
    panel.fields.forEach((f) => {
      if (f.id) defaults[f.id] = f.default ?? "";
    });
    setValues((prev) => ({ ...prev, ...defaults }));
    persist(defaults);
  };

  const editable = Boolean(panel) && !panel.locked && panel.fields.some((f) => f.id);
  useSaveShortcut(save, saving || loading || !dirty);

  if (failed) {
    return (
      <Card className="m-6 border-destructive/30 bg-destructive/5">
        <CardContent className="text-sm text-destructive">
          {__("Failed to load settings. Please refresh.", "bizreview")}
        </CardContent>
      </Card>
    );
  }

  const fields = panel && (
    <FieldRenderer fields={panel.fields} values={values} onChange={setField} errors={errors} />
  );

  return (
    <div className="bzr-settings-shell">
      <Card className="relative h-full overflow-clip rounded-none p-0">
        <div className="flex h-full items-stretch">
          <SettingsRail
            rail={rail}
            active={active}
            onSelect={selectSection}
            mobileOpen={mobileOpen}
            setMobileOpen={setMobileOpen}
          />

          <div className="flex h-full min-w-0 flex-1 flex-col bg-background">
            <div className="flex min-h-15.25 shrink-0 flex-wrap items-center justify-between gap-3 border-b border-border bg-card px-4 py-2">
              <div className="flex min-w-0 items-center gap-2">
                <button
                  type="button"
                  onClick={() => setMobileOpen(true)}
                  aria-label={__("Open sections", "bizreview")}
                  className="flex cursor-pointer items-center rounded-lg border border-input bg-card px-2.5 py-1.5 text-foreground transition-colors hover:bg-accent md:hidden"
                >
                  <PanelLeft className="size-4" />
                </button>
                <h1 className="m-0 truncate text-sm font-semibold text-foreground 2xl:text-base">{panel?.title}</h1>
              </div>
              {editable && !loading && (
                <div className="flex items-center gap-2">
                  <Button type="button" onClick={save} disabled={saving || !dirty} className="min-w-25">
                    {saved ? <Check /> : <Save />}
                    {saving ? __("Saving…", "bizreview") : saved ? __("Saved", "bizreview") : __("Save", "bizreview")}
                  </Button>
                  <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                      <Button type="button" variant="outline" size="icon" disabled={saving} aria-label={__("More actions", "bizreview")}>
                        <EllipsisVertical />
                      </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" className="w-52">
                      <DropdownMenuItem variant="destructive" onSelect={() => setConfirmReset(true)}>
                        <RotateCcw />
                        {__("Reset this section", "bizreview")}
                      </DropdownMenuItem>
                    </DropdownMenuContent>
                  </DropdownMenu>
                </div>
              )}
            </div>

            {/* Keyed by section, so a new section starts at the top. */}
            <div key={active} className="bzr-scroll-hidden min-h-0 flex-1 overflow-y-auto">
              <div className="mx-auto w-full max-w-5xl p-5 pb-10">
                {loading ? (
                  <div className="flex flex-col gap-6">
                    {Array.from({ length: 5 }).map((_, i) => (
                      <div key={i} className="flex flex-col gap-2">
                        <Skeleton className="h-3 w-40" />
                        <Skeleton className="h-9 w-full max-w-md rounded-md" />
                      </div>
                    ))}
                  </div>
                ) : panel?.locked ? (
                  <UpgradeOverlay title={panel.title} description={panel.description}>
                    {fields}
                  </UpgradeOverlay>
                ) : (
                  fields
                )}
              </div>
            </div>
          </div>
        </div>
      </Card>

      <ConfirmDialog
        open={confirmReset}
        onOpenChange={setConfirmReset}
        onConfirm={resetSection}
        title={__("Reset this section?", "bizreview")}
        description={__("Its settings go back to their default values, and saved keys in it are removed.", "bizreview")}
        confirmLabel={__("Reset", "bizreview")}
      />
    </div>
  );
}
