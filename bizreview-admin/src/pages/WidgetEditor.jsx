import { useEffect, useRef, useState } from "react";
import { useLocation, useNavigate, useParams } from "react-router-dom";
import { FileText, GalleryHorizontalEnd, ListFilter, MapPin, MessageSquare, Paintbrush, PanelBottom, Pin, Plus, SlidersHorizontal, TextCursorInput } from "lucide-react";

import { PlatformDialog, PlatformGrid, signedInTo, usePlatforms } from "@/components/AddPlatform";
import ConfirmDialog from "@/components/ConfirmDialog";
import { CarouselOptions, Checks, Choices, EditorBar, EditorColumns, Group, LayoutBoxes, NameAndLayout, PanelTabs, PREVIEW_SCROLL, PreviewPanel, ScrollBox, useRemembered } from "@/components/EditorParts";
import { ProNote, UpgradeText } from "@/components/ProGate";
import { usePreview } from "@/components/PreviewFrame";
import FieldRenderer, { FieldCard } from "@/components/fields/FieldRenderer";
import { Page, Section } from "@/components/parts";
import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Skeleton } from "@/components/ui/skeleton";
import { useSaveShortcut } from "@/hooks/useSaveShortcut";
import { useSignInReturn } from "@/hooks/useSignInReturn";
import { useToast } from "@/hooks/use-toast";
import { api } from "@/lib/api";
import { isVisible } from "@/lib/dependency";
import { keepDraft, takeDraft } from "@/lib/draft";
import { SCREENS, screenOf } from "@/lib/screens";
import { __ } from "@/lib/i18n";
import { LOCKED } from "@/edition";

const PLACE_ICONS = { inline: TextCursorInput, floating: Pin, popup: MessageSquare, bar: PanelBottom };

/** Tabs under the layout. `panel` in src/Frontend/WidgetSettings.php. */
const PANELS = [
  { key: "reviews", label: __("Reviews", "bizreview"), icon: ListFilter },
  { key: "layout", label: __("Display", "bizreview"), icon: SlidersHorizontal },
  { key: "carousel", label: __("Carousel", "bizreview"), icon: GalleryHorizontalEnd },
  { key: "content", label: __("Content", "bizreview"), icon: FileText },
  { key: "style", label: __("Style", "bizreview"), icon: Paintbrush },
  { key: "placement", label: __("Place", "bizreview"), icon: MapPin },
];

function SourcePicker({ sources, settings, onChange, onAdd, combine }) {
  const main = sources.find((s) => s.id === settings.source);
  const more = (settings.more_sources || "").split(",").filter(Boolean);
  // Platforms that forbid mixing their reviews with others stay alone.
  const others = combine && main?.rules.combine ? sources.filter((s) => s.id !== settings.source && s.rules.combine) : [];
  const toggle = (id) => onChange({ more_sources: (more.includes(id) ? more.filter((m) => m !== id) : [...more, id]).join(",") });
  return (
    <>
      <Group title={__("Show reviews from", "bizreview")}>
        <ScrollBox>
          <Choices
            label={__("Platform", "bizreview")}
            columns="@2xl:grid-cols-2"
            value={settings.source}
            onChange={(source) => onChange({ source, ...(combine && { more_sources: more.filter((m) => m !== source).join(",") }) })}
            options={sources.map((s) => ({ value: s.id, label: s.name, mark: s.provider }))}
          />
        </ScrollBox>
        <Button type="button" variant="outline" className="self-start" onClick={onAdd}>
          <Plus /> {__("Add a platform", "bizreview")}
        </Button>
      </Group>
      {others.length > 0 && (
        <Group title={__("Combine with", "bizreview")}>
          <ScrollBox>
            <Checks options={others.map((s) => ({ value: s.id, label: s.name, mark: s.provider }))} value={more} onToggle={toggle} />
          </ScrollBox>
          <p className="m-0 text-xs text-muted-foreground">{__("Each platform keeps its own rating in the header. An average over all of them would not be a real rating of anyone.", "bizreview")}</p>
        </Group>
      )}
    </>
  );
}

/** Layouts that move: they have the "Carousel" tab. */
const SLIDERS = ["slider", "spotlight"];

/** What a site-wide widget looks like is fixed: change the layout with the place. */
const PLACE_LAYOUT = { floating: "badge", bar: "badge", popup: "grid" };

function Editor({ id, widget, setup, signedIn, reload, onSaved, onDeleted, startDirty }) {
  const { toast } = useToast();
  // What "Reset" returns to: the widget as last saved.
  const [stored, setStored] = useState(widget.stored || widget);
  const [title, setTitle] = useState(widget.title);
  const [settings, setSettings] = useState(widget.settings);
  const [panel, setPanel] = useRemembered("bizreview_widget_tab", "reviews");
  const [shown, setShown] = useRemembered("bizreview_widget_preview", "1");
  const side = shown === "1";
  const [screen, setScreen] = useState(SCREENS[0].id);
  const [dirty, setDirty] = useState(startDirty);
  const [saving, setSaving] = useState(false);
  const [dialog, setDialog] = useState("");
  const [adding, setAdding] = useState(null);
  const platforms = usePlatforms();
  const leaving = useRef(false);
  const returned = signedInTo(platforms.data, signedIn);
  const returnedFlow = returned?.flow;
  useEffect(() => {
    if (returnedFlow) setAdding(returned);
    // eslint-disable-next-line react-hooks/exhaustive-deps -- Once for each sign-in.
  }, [returnedFlow]);

  const source = setup.sources.find((s) => s.id === settings.source);
  const flag = (rule) => (!source || source.rules[rule] ? "1" : "");
  const facts = { provider: source?.provider || "", can_sort: flag("sort"), can_filter: flag("filter"), can_name: flag("names"), can_float: flag("sitewide") };
  const inline = settings.placement === "inline";
  const preview = usePreview("/widgets/preview", { settings });
  const values = { ...settings, ...facts };
  const panelFields = (key) => setup.fields.filter((f) => f.panel === key && !f.custom);
  // Some layouts have nothing to set under "Display", and only sliders have a carousel.
  const panels = PANELS.filter((p) => (p.key === "carousel" ? inline && SLIDERS.includes(settings.layout) : p.key !== "layout" || panelFields("layout").some((f) => isVisible(f.dependency, values))));
  const open = [panel, "layout", "reviews"].find((key) => panels.some((p) => p.key === key));
  const Options = open === "carousel" ? CarouselOptions : FieldRenderer;
  const options = (id) => setup.fields.find((f) => f.id === id).options;
  const locked = (list, icons) => list.map((o) => ({ ...o, icon: icons?.[o.value], locked: true, onLocked: (label) => setDialog(`pro:${label}`) }));

  const change = (part) => {
    setSettings((prev) => ({ ...prev, ...part }));
    setDirty(true);
  };

  useEffect(() => {
    if (!dirty) return undefined;
    const warn = (e) => !leaving.current && e.preventDefault();
    window.addEventListener("beforeunload", warn);
    return () => window.removeEventListener("beforeunload", warn);
  }, [dirty]);

  const save = async () => {
    setSaving(true);
    try {
      const saved = await api(`/widgets${id ? `/${id}` : ""}`, { method: "POST", body: { title, settings } });
      setTitle(saved.title);
      setSettings(saved.settings);
      setStored(saved);
      setDirty(false);
      toast({ title: __("Widget saved.", "bizreview") });
      onSaved(saved);
    } catch (e) {
      toast({ title: __("Not saved", "bizreview"), description: e.message, variant: "destructive" });
    }
    setSaving(false);
  };
  useSaveShortcut(save, saving);

  const reset = () => {
    setTitle(stored.title);
    setSettings(stored.settings);
    setDirty(false);
  };

  const remove = async () => {
    setDialog("");
    try {
      await api(`/widgets/${id}`, { method: "DELETE" });
      leaving.current = true;
      toast({ title: __("Widget deleted.", "bizreview") });
      onDeleted();
    } catch (e) {
      toast({ title: __("Error", "bizreview"), description: e.message, variant: "destructive" });
    }
  };

  return (
    <>
      <EditorBar
        title={title || (id ? __("Edit widget", "bizreview") : __("New widget", "bizreview"))}
        back={{ to: "/widgets", label: __("Widgets", "bizreview") }}
        shortcode={id > 0 && inline && `[bizreview id="${id}"]`}
        preview={side}
        onPreview={(on) => setShown(on ? "1" : "")}
        onSave={save}
        saving={saving}
        dirty={dirty}
        isNew={!id}
        onDiscard={reset}
        deleteLabel={__("Delete widget", "bizreview")}
        onDelete={() => setDialog("delete")}
      />

      <EditorColumns
        side={side}
        aside={
          <>
            {side && <PreviewPanel preview={preview} screen={screen} onScreen={setScreen} sample={__("The preview uses sample reviews.", "bizreview")} max={0.7} scroll={PREVIEW_SCROLL} />}
          {id > 0 && (
            <Section title={inline ? __("Show it on a page", "bizreview") : __("Where it appears", "bizreview")}>
              <p className="m-0 text-sm text-muted-foreground">
                {inline
                  ? __("Add the “BizReview Widget” block or Elementor widget and choose this widget, or paste the shortcode from the top of this screen.", "bizreview")
                  : __("Once saved, it appears on your site by itself. To take it away, choose “Where I insert it” under “Place”, or delete the widget.", "bizreview")}
              </p>
            </Section>
          )}
          </>
        }
      >
        <NameAndLayout
          id="bizr-widget-name"
          label={__("Widget name", "bizreview")}
          placeholder={__("e.g. Homepage reviews", "bizreview")}
          value={title}
          onChange={(name) => {
            setTitle(name);
            setDirty(true);
          }}
        >
              {inline ? (
                <LayoutBoxes
                  label={__("Layout", "bizreview")}
                  value={settings.layout}
                  onChange={(layout) => {
                    change({ layout });
                    if (SLIDERS.includes(layout)) setPanel("carousel");
                  }}
                  options={[...options("layout"), ...locked(LOCKED.layouts)]}
                />
              ) : (
                <p className="m-0 text-sm text-muted-foreground">{__("This widget appears on every page, so its layout is fixed. Change that under “Place”.", "bizreview")}</p>
              )}
        </NameAndLayout>

        <FieldCard>
          <PanelTabs tabs={panels} value={open} onChange={setPanel} />
            {open === "reviews" && (
              <SourcePicker sources={setup.sources} settings={settings} onChange={change} onAdd={() => setDialog("add")} combine={setup.fields.some((f) => f.id === "more_sources")} />
            )}
            {open === "placement" && (
              <Group title={__("Where to show it", "bizreview")}>
                <Choices
                  label={__("Where to show it", "bizreview")}
                  columns="@2xl:grid-cols-2"
                  value={settings.placement}
                  onChange={(placement) => change({ placement, ...(PLACE_LAYOUT[placement] && { layout: PLACE_LAYOUT[placement] }) })}
                  options={[...options("placement").filter((o) => o.value === "inline" || facts.can_float).map((o) => ({ ...o, icon: PLACE_ICONS[o.value] })), ...locked(LOCKED.placements, PLACE_ICONS)]}
                />
                {!facts.can_float && <p className="m-0 text-sm text-muted-foreground">{__("This platform may not be asked on every page, so its widgets have to be inserted.", "bizreview")}</p>}
              </Group>
            )}
            <Options
              fields={panelFields(open)}
              values={values}
              onChange={(key, value) => {
                change({ [key]: value });
                // Show the screen whose number changes.
                setScreen((now) => screenOf(setup.fields, key) || now);
              }}
            />
            {LOCKED.options[open]?.length > 0 && (
              <div className="border-t border-border p-4 lg:p-5">
                <ProNote items={LOCKED.options[open]} />
              </div>
            )}
        </FieldCard>
      </EditorColumns>

      <ConfirmDialog
        open={dialog === "delete"}
        onOpenChange={() => setDialog("")}
        onConfirm={remove}
        title={__("Delete this widget?", "bizreview")}
        description={__("Pages that show it will be left without it. This cannot be undone.", "bizreview")}
      />
      <Dialog open={dialog === "add"} onOpenChange={() => setDialog("")}>
        <DialogContent className="gap-5 sm:max-w-5xl">
          <DialogHeader>
            <DialogTitle>{__("Add a platform", "bizreview")}</DialogTitle>
            <DialogDescription>{__("Your changes to the widget are kept.", "bizreview")}</DialogDescription>
          </DialogHeader>
          <PlatformGrid
            data={platforms.data}
            onPick={(p) => {
              setDialog("");
              setAdding(p);
            }}
          />
        </DialogContent>
      </Dialog>
      <PlatformDialog
        platform={adding}
        hasKey={Boolean(platforms.data?.hasKey) || setup.sources.some((s) => s.provider === "google")}
        back={`/widgets/${id || "new"}`}
        beforeLeave={() => {
          leaving.current = true;
          if (dirty || !id) keepDraft("widget", { id, title, settings });
        }}
        onClose={() => setAdding(null)}
        onDone={async (done) => {
          setAdding(null);
          await reload();
          change({ source: done.id });
          if (done.imported) toast({ title: __("Platform added", "bizreview"), description: __("Import its reviews on the Platforms screen after saving.", "bizreview") });
        }}
      />
      <Dialog open={dialog.startsWith("pro:")} onOpenChange={() => setDialog("")}>
        <DialogContent className="gap-5 sm:max-w-md">
          <DialogHeader>
            <DialogTitle>{dialog.slice(4)}</DialogTitle>
            <DialogDescription>{__("Part of BizReview Pro", "bizreview")}</DialogDescription>
          </DialogHeader>
          <UpgradeText>{__("Pro adds more layouts, styles and places for your reviews.", "bizreview")}</UpgradeText>
        </DialogContent>
      </Dialog>
    </>
  );
}

/** Create or edit a widget. A new one starts with the default settings. */
export default function WidgetEditor() {
  const { id: param } = useParams();
  const { state } = useLocation();
  const navigate = useNavigate();
  const id = param === "new" ? 0 : Number(param) || 0;
  const [setup, setSetup] = useState(null);
  const [widget, setWidget] = useState(null);
  const [error, setError] = useState("");
  const signedIn = useSignInReturn("reviews");
  // Changes from before the sign-in. Used up by the first save.
  const [taken] = useState(() => (signedIn ? takeDraft("widget", id) : null));
  const draft = useRef(taken);

  const reload = () => api("/widgets/editor").then(setSetup);

  useEffect(() => {
    let cancelled = false;
    setWidget(null);
    setError("");
    Promise.all([api("/widgets/editor"), id ? api(`/widgets/${id}`) : null])
      .then(([data, stored]) => {
        if (cancelled) return;
        setSetup(data);
        const saved = stored || { title: "", settings: { ...data.defaults, source: state?.source || data.sources[0]?.id || "" } };
        setWidget(draft.current?.id === id ? { ...saved, ...draft.current, stored: saved } : saved);
      })
      .catch((e) => !cancelled && setError(e.message));
    return () => {
      cancelled = true;
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps -- The platform handed over counts when the editor opens.
  }, [id]);

  return (
    <Page>
      {error && <p className="m-0 text-sm text-destructive">{error}</p>}
      {!error && (!setup || !widget) && <Skeleton className="h-96 w-full rounded-xl" />}
      {setup && widget && (
        <Editor key={id} id={id} widget={widget} setup={setup} signedIn={signedIn} reload={reload} startDirty={draft.current?.id === id} onDeleted={() => navigate("/widgets")} onSaved={(saved) => {
            draft.current = null;
            if (!id) navigate(`/widgets/${saved.id}`, { replace: true });
          }} />
      )}
    </Page>
  );
}
