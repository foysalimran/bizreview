import { useEffect, useMemo, useRef, useState } from "react";
import { useNavigate, useParams } from "react-router-dom";
import { FileText, Hash, Images, GalleryHorizontalEnd, ListFilter, Paintbrush, Plus, SlidersHorizontal } from "lucide-react";

import ConfirmDialog from "@/components/ConfirmDialog";
import { CarouselOptions, Checks, Choices, EditorBar, EditorColumns, Group, LayoutBoxes, NameAndLayout, PanelTabs, PREVIEW_SCROLL, PreviewPanel, ScrollBox, useRemembered } from "@/components/EditorParts";
import InstagramDialog from "@/components/InstagramDialog";
import { NetworkCards, NetworkDialog } from "@/components/NetworkDialog";
import { usePreview } from "@/components/PreviewFrame";
import { ProNote, UpgradeText } from "@/components/ProGate";
import FieldRenderer, { FieldCard } from "@/components/fields/FieldRenderer";
import { Page, PageHeader, Section } from "@/components/parts";
import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Skeleton } from "@/components/ui/skeleton";
import { useSaveShortcut } from "@/hooks/useSaveShortcut";
import { useToast } from "@/hooks/use-toast";
import { useInstagramReturn } from "@/hooks/useInstagramReturn";
import { useSignInReturn } from "@/hooks/useSignInReturn";
import { api } from "@/lib/api";
import { keepDraft, takeDraft } from "@/lib/draft";
import { SCREENS, screenOf } from "@/lib/screens";
import { __ } from "@/lib/i18n";
import { LOCKED } from "@/edition";

const PANELS = [
  { key: "posts", label: __("Posts", "bizreview"), icon: ListFilter },
  { key: "layout", label: __("Display", "bizreview"), icon: SlidersHorizontal },
  { key: "carousel", label: __("Carousel", "bizreview"), icon: GalleryHorizontalEnd },
  { key: "content", label: __("Content", "bizreview"), icon: FileText },
  { key: "style", label: __("Style", "bizreview"), icon: Paintbrush },
];

const NOTES = { posts: "feedPosts", layout: "feedLayout", content: "feedContent" };

const asChoice = (a) => ({ value: a.id, label: a.name, note: a.label, mark: a.platform });

/** Where the feed goes, once it is saved. */
function Place({ id }) {
  const { toast } = useToast();
  const [page, setPage] = useState(null);
  const [busy, setBusy] = useState(false);
  const make = async () => {
    setBusy(true);
    try {
      setPage(await api(`/feeds/${id}/page`, { method: "POST" }));
    } catch (e) {
      toast({ title: __("Error", "bizreview"), description: e.message, variant: "destructive" });
    }
    setBusy(false);
  };
  return (
    <Section title={__("Show it on a page", "bizreview")}>
      <div className="flex flex-wrap items-center gap-2">
        {page ? (
          <>
            <Button asChild>
              <a href={page.edit}>{__("Open the page and publish it", "bizreview")}</a>
            </Button>
            <Button variant="outline" asChild>
              <a href={page.view} target="_blank" rel="noreferrer">
                {__("Look at it first", "bizreview")}
              </a>
            </Button>
          </>
        ) : (
          <Button type="button" onClick={make} disabled={busy}>
            {busy ? __("Creating the page…", "bizreview") : __("Create a page with it", "bizreview")}
          </Button>
        )}
      </div>
      <p className="m-0 text-sm text-muted-foreground">{__("Or add the “Social Feed” block or Elementor widget to a page you have, or paste the shortcode from the top of this screen.", "bizreview")}</p>
    </Section>
  );
}

/** The network the browser just signed in to, ready for NetworkDialog. */
const returned = (networks, signedIn) => {
  const network = signedIn && networks.find((n) => n.id === signedIn.app);
  return network ? { ...network, flow: signedIn.flow } : null;
};

function Editor({ id, feed, draft, flow, signedIn, setup, onConnected, onSaved, onDeleted }) {
  const { toast } = useToast();
  const [title, setTitle] = useState((draft || feed).title);
  const [settings, setSettings] = useState((draft || feed).settings);
  // What "Discard changes" returns to: the feed as last saved.
  const [stored, setStored] = useState(feed);
  const [remembered, setPanel] = useRemembered("bizreview_feed_tab", "posts");
  // Only the slider has a carousel.
  const tabs = PANELS.filter((t) => t.key !== "carousel" || settings.layout === "slider");
  const panel = tabs.some((t) => t.key === remembered) ? remembered : remembered === "carousel" ? "layout" : "posts";
  const Options = panel === "carousel" ? CarouselOptions : FieldRenderer;
  const [shown, setShown] = useRemembered("bizreview_feed_preview", "1");
  const side = shown === "1";
  const [screen, setScreen] = useState(SCREENS[0].id);
  const [dirty, setDirty] = useState(!id || Boolean(draft));
  const [saving, setSaving] = useState(false);
  const [dialog, setDialog] = useState("");
  const [network, setNetwork] = useState(() => returned(setup.networks, signedIn));
  // { type, note } of the Instagram window while it is open.
  const [instagram, setInstagram] = useState(flow ? {} : null);
  const leaving = useRef(false);
  // Some options are for one network only.
  const values = { ...settings, platform: setup.accounts.find((a) => a.id === settings.source)?.platform || "" };
  const toggle = (account) => change({ more_sources: (more.includes(account) ? more.filter((m) => m !== account) : [...more, account]).join(",") });
  const preview = usePreview("/feeds/preview", { settings });
  const fields = useMemo(() => setup.fields.filter((f) => f.panel === panel && !f.custom), [setup, panel]);
  const more = (settings.more_sources || "").split(",").filter(Boolean);
  const hashtag = setup.networks.find((n) => n.id === "instagram")?.ways.find((w) => w.id === "hashtag");
  const others = setup.fields.some((f) => f.id === "more_sources") ? setup.accounts.filter((a) => a.id !== settings.source) : [];

  const beforeLeave = () => {
    leaving.current = true;
    if (dirty) keepDraft("feed", { id, title, settings });
  };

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
      const saved = await api(`/feeds${id ? `/${id}` : ""}`, { method: "POST", body: { title, settings } });
      setTitle(saved.title);
      setSettings(saved.settings);
      setStored(saved);
      setDirty(false);
      toast({ title: __("Feed saved.", "bizreview") });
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
    // A new feed can be saved as it is.
    setDirty(!id);
  };

  const remove = async () => {
    setDialog("");
    try {
      await api(`/feeds/${id}`, { method: "DELETE" });
      leaving.current = true;
      toast({ title: __("Feed deleted.", "bizreview") });
      onDeleted();
    } catch (e) {
      toast({ title: __("Error", "bizreview"), description: e.message, variant: "destructive" });
    }
  };

  return (
    <>
      <EditorBar
        title={title || (id ? __("Edit feed", "bizreview") : __("New feed", "bizreview"))}
        back={{ to: "/feeds", label: __("Social feeds", "bizreview") }}
        shortcode={id > 0 && `[bizreview_feed id="${id}"]`}
        onDesigns={() => setDialog("designs")}
        preview={side}
        onPreview={(on) => setShown(on ? "1" : "")}
        onSave={save}
        saving={saving}
        dirty={dirty}
        isNew={!id}
        onDiscard={reset}
        deleteLabel={__("Delete feed", "bizreview")}
        onDelete={() => setDialog("delete")}
      />

      <EditorColumns
        side={side}
        aside={
          <>
            {side && <PreviewPanel preview={preview} screen={screen} onScreen={setScreen} sample={__("The preview uses sample posts.", "bizreview")} max={0.7} scroll={PREVIEW_SCROLL} />}
            {id > 0 && <Place id={id} />}
          </>
        }
      >
        <NameAndLayout
          id="bizr-feed-name"
          label={__("Feed name", "bizreview")}
          placeholder={__("e.g. Instagram on the homepage", "bizreview")}
          value={title}
          onChange={(name) => {
            setTitle(name);
            setDirty(true);
          }}
        >
          <LayoutBoxes
            posts
            label={__("Layout", "bizreview")}
            value={settings.layout}
            onChange={(layout) => {
              change({ layout });
              if (layout === "slider") setPanel("carousel");
            }}
            options={[...setup.fields.find((f) => f.id === "layout").options, ...LOCKED.feedLayouts.map((o) => ({ ...o, locked: true, onLocked: (label) => setDialog(`pro:${label}`) }))]}
          />
        </NameAndLayout>

        <FieldCard>
          <PanelTabs tabs={tabs} value={panel} onChange={setPanel} />
          {panel === "posts" && (
            <>
              <Group title={__("Show posts from", "bizreview")}>
                {setup.accounts.length > 0 && (
                  <ScrollBox>
                    <Choices
                      label={__("Account", "bizreview")}
                      columns="@2xl:grid-cols-2"
                      value={settings.source}
                      onChange={(source) => change({ source, ...(settings.more_sources && { more_sources: more.filter((m) => m !== source).join(",") }) })}
                      options={setup.accounts.map(asChoice)}
                    />
                  </ScrollBox>
                )}
                <div className="flex flex-wrap gap-2">
                  <Button type="button" variant="outline" onClick={() => setDialog("add")}>
                    <Plus /> {__("Connect an account", "bizreview")}
                  </Button>
                  {hashtag && (
                    <Button
                      type="button"
                      variant="outline"
                      onClick={() => (hashtag.needs ? setInstagram({ type: "advanced", note: hashtag.needs.text }) : setNetwork({ id: "instagram", name: __("Instagram hashtag", "bizreview"), ways: [hashtag] }))}
                    >
                      <Hash /> {__("Add a hashtag", "bizreview")}
                    </Button>
                  )}
                </div>
              </Group>
              {others.length > 0 && (
                <Group title={__("Combine with", "bizreview")}>
                  <ScrollBox>
                    <Checks options={others.map(asChoice)} value={more} onToggle={toggle} />
                  </ScrollBox>
                </Group>
              )}
            </>
          )}
          <Options
            fields={fields}
            values={values}
            onChange={(key, value) => {
              change({ [key]: value });
              // Show the screen whose number changes.
              setScreen((now) => screenOf(setup.fields, key) || now);
            }}
          />
          {LOCKED.options[NOTES[panel]]?.length > 0 && (
            <div className="border-t border-border p-4 lg:p-5">
              <ProNote items={LOCKED.options[NOTES[panel]]} />
            </div>
          )}
        </FieldCard>
      </EditorColumns>

      <ConfirmDialog
        open={dialog === "delete"}
        onOpenChange={() => setDialog("")}
        onConfirm={remove}
        title={__("Delete this feed?", "bizreview")}
        description={__("Pages that show it will be left without it. This cannot be undone.", "bizreview")}
      />
      <Dialog open={dialog.startsWith("pro:")} onOpenChange={() => setDialog("")}>
        <DialogContent className="gap-5 sm:max-w-md">
          <DialogHeader>
            <DialogTitle>{dialog.slice(4)}</DialogTitle>
            <DialogDescription>{__("Part of BizReview Pro", "bizreview")}</DialogDescription>
          </DialogHeader>
          <UpgradeText>{__("Pro adds more layouts, accounts and filters for your feeds.", "bizreview")}</UpgradeText>
        </DialogContent>
      </Dialog>
      <Dialog open={dialog === "designs"} onOpenChange={() => setDialog("")}>
        <DialogContent className="gap-5 sm:max-w-md">
          <DialogHeader>
            <DialogTitle>{__("Choose a design", "bizreview")}</DialogTitle>
            <DialogDescription>{__("Replaces the layout, colors and spacing. The account and texts stay.", "bizreview")}</DialogDescription>
          </DialogHeader>
          <div className="grid gap-2 min-[420px]:grid-cols-2">
            {setup.looks.map((look) => (
              <Button
                key={look.name}
                type="button"
                variant="outline"
                className="h-12 justify-start"
                onClick={() => {
                  change({ ...Object.fromEntries(setup.design.map((key) => [key, setup.defaults[key]])), ...look.values });
                  setDialog("");
                }}
              >
                {look.name}
              </Button>
            ))}
          </div>
        </DialogContent>
      </Dialog>
      <Dialog open={dialog === "add"} onOpenChange={() => setDialog("")}>
        <DialogContent className="gap-5 sm:max-w-5xl">
          <DialogHeader>
            <DialogTitle>{__("Connect an account", "bizreview")}</DialogTitle>
            <DialogDescription>{__("Your changes to the feed are kept.", "bizreview")}</DialogDescription>
          </DialogHeader>
          <NetworkCards
            networks={setup.networks}
            accounts={setup.accounts}
            onPick={(n) => {
              setDialog("");
              if (n.id === "instagram") setInstagram({});
              else setNetwork(n);
            }}
          />
        </DialogContent>
      </Dialog>
      <NetworkDialog
        network={network}
        back={`/feeds/${id || "new"}`}
        beforeLeave={beforeLeave}
        onClose={() => setNetwork(null)}
        onDone={async (source) => {
          setNetwork(null);
          await onConnected();
          change({ source });
        }}
      />
      {instagram && (
        <InstagramDialog
          accounts={setup.accounts}
          back={`/feeds/${id || "new"}`}
          flow={flow}
          type={instagram.type}
          note={instagram.note}
          beforeLeave={beforeLeave}
          onClose={() => setInstagram(null)}
          onDone={async (source) => {
            setInstagram(null);
            await onConnected();
            change({ source });
          }}
        />
      )}
    </>
  );
}

/** Edit a feed. A new one is created as soon as its account is chosen. */
export default function FeedEditor() {
  const { id: param } = useParams();
  const navigate = useNavigate();
  const id = param === "new" ? 0 : Number(param) || 0;
  const [setup, setSetup] = useState(null);
  const [feed, setFeed] = useState(null);
  const flow = useInstagramReturn();
  const signedIn = useSignInReturn("feed");
  // Changes from before the sign-in. Used up by the first save.
  const [taken] = useState(() => (flow || signedIn ? takeDraft("feed", id) : null));
  const draft = useRef(taken);
  const [network, setNetwork] = useState(flow ? { id: "instagram" } : signedIn && { id: signedIn.app, flow: signedIn.flow });
  const [error, setError] = useState("");

  const busy = useRef(false);

  /** The server creates it with the design that suits the network. */
  const start = async (source) => {
    // A second click would make a second feed.
    if (busy.current) return;
    busy.current = true;
    try {
      const made = await api("/feeds/start", { method: "POST", body: { source: Number(source) } });
      navigate(`/feeds/${made.id}`, { replace: true });
    } catch (e) {
      setError(e.message);
    }
    busy.current = false;
  };

  const reload = async () => {
    const data = await api("/feeds/editor");
    setSetup(data);
    return data;
  };

  useEffect(() => {
    let cancelled = false;
    setFeed(null);
    setError("");
    Promise.all([api("/feeds/editor"), id ? api(`/feeds/${id}`) : null])
      .then(([data, stored]) => {
        if (cancelled) return;
        setSetup(data);
        setFeed(stored || draft.current);
      })
      .catch((e) => !cancelled && setError(e.message));
    return () => {
      cancelled = true;
    };
  }, [id]);

  return (
    <Page>
      {error && <p className="m-0 text-sm text-destructive">{error}</p>}
      {!error && (!setup || (id > 0 && !feed)) && <Skeleton className="h-96 w-full rounded-xl" />}
      {setup && !id && !feed && (
        <>
          <PageHeader title={__("Where are your posts?", "bizreview")} subtitle={__("Connect the account once. The design is chosen for you and can be changed next.", "bizreview")} back={{ to: "/feeds", label: __("Social feeds", "bizreview") }} />
          <div className="flex flex-col gap-5">
            {setup.accounts.length > 0 && (
              <Section title={__("Connected accounts", "bizreview")}>
                <Choices label={__("Connected accounts", "bizreview")} columns="sm:grid-cols-2 lg:grid-cols-3" value="" onChange={start} options={setup.accounts.map(asChoice)} />
              </Section>
            )}
            <Section title={setup.accounts.length ? __("Connect another account", "bizreview") : __("Choose a network", "bizreview")}>
              <NetworkCards networks={setup.networks} accounts={setup.accounts} onPick={setNetwork} />
            </Section>
            <Button type="button" variant="ghost" className="self-start" onClick={() => setFeed({ title: "", settings: { ...setup.defaults } })}>
              <Images /> {__("Look around first with sample posts", "bizreview")}
            </Button>
          </div>
          <NetworkDialog
            network={network && network.id !== "instagram" ? { ...setup.networks.find((n) => n.id === network.id), ...network } : null}
            back="/feeds/new"
            onClose={() => setNetwork(null)}
            onDone={async (source) => {
              setNetwork(null);
              await start(source);
            }}
          />
          {network?.id === "instagram" && (
            <InstagramDialog
              accounts={setup.accounts}
              back="/feeds/new"
              flow={flow}
              onClose={() => setNetwork(null)}
              onDone={async (source) => {
                setNetwork(null);
                await start(source);
              }}
            />
          )}
        </>
      )}
      {setup && feed && <Editor key={id} id={id} feed={feed} draft={draft.current?.id === id ? draft.current : null} flow={flow} signedIn={signedIn} setup={setup} onConnected={reload} onDeleted={() => navigate("/feeds")} onSaved={(saved) => {
            draft.current = null;
            if (!id) navigate(`/feeds/${saved.id}`, { replace: true });
          }} />}
    </Page>
  );
}
