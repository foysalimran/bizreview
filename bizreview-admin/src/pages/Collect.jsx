import { useEffect, useRef, useState } from "react";
import { useNavigate, useParams } from "react-router-dom";
import { Check, Copy, Download, Mail, MessageCircle, QrCode, Save, Send, ShoppingBag } from "lucide-react";
import qrcode from "qrcode-generator";

import PlatformMark from "@/components/PlatformMark";
import { ProNote, UpgradeOverlay } from "@/components/ProGate";
import { ShortcodeChip } from "@/components/RecordChips";
import { FieldCard } from "@/components/fields/FieldRenderer";
import { Empty, Field, Page, PageHeader, Pager, Section, Tabs } from "@/components/parts";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Skeleton } from "@/components/ui/skeleton";
import { Textarea } from "@/components/ui/textarea";
import { useSaveShortcut } from "@/hooks/useSaveShortcut";
import { useToast } from "@/hooks/use-toast";
import { api } from "@/lib/api";
import { cn, saveFile } from "@/lib/utils";
import { __, _n, sprintf } from "@/lib/i18n";
import { LOCKED } from "@/edition";

const TABS = [
  { key: "form", label: __("Review form", "bizreview") },
  { key: "links", label: __("Links and QR codes", "bizreview") },
  { key: "emails", label: __("Email requests", "bizreview") },
  { key: "shop", label: __("WooCommerce", "bizreview") },
];

/** The settings of a tab with their own save button. */
function Options({ data, panel, onSaved }) {
  const { toast } = useToast();
  const [values, setValues] = useState(data.values);
  const [dirty, setDirty] = useState(false);
  const [saving, setSaving] = useState(false);
  const fields = data.fields.filter((f) => f.panel === panel);

  const save = async () => {
    setSaving(true);
    try {
      const next = await api("/collect", { method: "POST", body: { values: Object.fromEntries(fields.map((f) => [f.id, values[f.id]])) } });
      setValues(next.values);
      setDirty(false);
      onSaved(next);
      toast({ title: __("Settings saved.", "bizreview") });
    } catch (e) {
      toast({ title: __("Not saved", "bizreview"), description: e.message, variant: "destructive" });
    }
    setSaving(false);
  };
  useSaveShortcut(save, saving);

  return (
    <div className="flex min-w-0 flex-col gap-4">
      <FieldCard
        fields={fields}
        values={values}
        onChange={(id, value) => {
          setValues((v) => ({ ...v, [id]: value }));
          setDirty(true);
        }}
      />
      <Button className="self-start" onClick={save} disabled={saving || !dirty}>
        <Save /> {saving ? __("Saving…", "bizreview") : __("Save", "bizreview")}
      </Button>
    </div>
  );
}

function FormTab({ data, onSaved }) {
  const { toast } = useToast();
  return (
    <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_360px]">
      <Options data={data} panel="form" onSaved={onSaved} />
      <div className="flex flex-col gap-4">
        <Section title={__("Put it on a page", "bizreview")}>
          <p className="m-0 text-sm text-muted-foreground">{__("Add the “BizReview Form” block to a page, or paste the shortcode. Then enter the address of that page in “Page with the form”.", "bizreview")}</p>
          <ShortcodeChip code="[bizreview_form]" toast={toast} className="self-start" />
          <p className="m-0 text-sm text-muted-foreground">{__("New reviews wait under Reviews until you approve them. They become part of “Your own reviews”.", "bizreview")}</p>
        </Section>
        <ProNote items={LOCKED.options.form} />
      </div>
    </div>
  );
}

function CopyButton({ text, label }) {
  const [done, setDone] = useState(false);
  const input = useRef(null);
  const copy = async () => {
    try {
      await navigator.clipboard.writeText(text);
    } catch {
      // Sites without https have no clipboard API.
      input.current.select();
      document.execCommand("copy");
    }
    setDone(true);
    setTimeout(() => setDone(false), 1800);
  };
  return (
    <>
      <textarea ref={input} readOnly value={text} tabIndex={-1} aria-hidden="true" className="fixed -left-[9999px] size-px" />
      <Button size="sm" variant="outline" onClick={copy}>
        {done ? <Check /> : <Copy />} {done ? __("Copied", "bizreview") : label}
      </Button>
    </>
  );
}

/** QR code as an SVG path: sharp in print at any size. */
function qrSvg(text) {
  const qr = qrcode(0, "M");
  qr.addData(text);
  qr.make();
  const n = qr.getModuleCount();
  let path = "";
  for (let y = 0; y < n; y++) for (let x = 0; x < n; x++) if (qr.isDark(y, x)) path += `M${x + 4} ${y + 4}h1v1h-1z`;
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${n + 8} ${n + 8}" width="1000" height="1000" shape-rendering="crispEdges"><path fill="#fff" d="M0 0h${n + 8}v${n + 8}H0z"/><path d="${path}"/></svg>`;
}

function QrDialog({ link, onClose }) {
  const svg = qrSvg(link.url);
  const src = `data:image/svg+xml,${encodeURIComponent(svg)}`;
  const png = async () => {
    const image = new Image();
    image.src = src;
    await image.decode();
    const canvas = document.createElement("canvas");
    canvas.width = canvas.height = 1000;
    canvas.getContext("2d").drawImage(image, 0, 0, 1000, 1000);
    canvas.toBlob((blob) => saveFile(blob, "review-qr-code.png"));
  };
  return (
    <Dialog open onOpenChange={onClose}>
      <DialogContent className="gap-5 sm:max-w-sm">
        <DialogHeader>
          <DialogTitle>{link.name}</DialogTitle>
          <DialogDescription>{__("Print it on receipts, cards or a sign at the counter.", "bizreview")}</DialogDescription>
        </DialogHeader>
        <img src={src} alt={sprintf(/* translators: %s: address. */ __("QR code for %s", "bizreview"), link.url)} className="mx-auto w-full max-w-64 rounded-md border border-border bg-white" />
        <div className="flex justify-center gap-2">
          <Button onClick={png}>
            <Download /> PNG
          </Button>
          <Button variant="outline" onClick={() => saveFile(new Blob([svg], { type: "image/svg+xml" }), "review-qr-code.svg")}>
            <Download /> SVG
          </Button>
        </div>
      </DialogContent>
    </Dialog>
  );
}

function LinksTab({ data }) {
  const [qr, setQr] = useState(null);
  if (!data.links.length) {
    return (
      <Card className="rounded-lg p-0 shadow-sm">
        <Empty icon={QrCode} title={__("No review links yet", "bizreview")} text={__("Connect a platform, or enter the page of your review form. Its link appears here.", "bizreview")} />
      </Card>
    );
  }
  return (
    <>
      <Card className="gap-0 rounded-lg p-0 shadow-sm">
        <ul className="m-0 list-none p-0">
          {data.links.map((link) => (
            <li key={link.platform + link.url} className="m-0 flex flex-wrap items-center gap-3 border-b border-border px-4 py-4 last:border-b-0 sm:px-5">
              <PlatformMark id={link.platform} className="size-9 text-sm" />
              <span className="min-w-0 flex-1 basis-60">
                <span className="block text-sm font-semibold text-foreground">{link.name}</span>
                <a href={link.url} target="_blank" rel="noreferrer" className="block truncate text-xs text-muted-foreground">
                  {link.url}
                </a>
              </span>
              <span className="flex flex-wrap gap-2">
                <CopyButton text={link.url} label={__("Copy link", "bizreview")} />
                <Button size="sm" variant="outline" onClick={() => setQr(link)}>
                  <QrCode /> {__("QR code", "bizreview")}
                </Button>
                <Button size="sm" variant="outline" asChild>
                  <a href={`https://wa.me/?text=${encodeURIComponent(`${__("Would you write a short review for us?", "bizreview")} ${link.url}`)}`} target="_blank" rel="noreferrer">
                    <MessageCircle /> WhatsApp
                  </a>
                </Button>
              </span>
            </li>
          ))}
        </ul>
      </Card>
      <p className="m-0 mt-4 text-sm text-muted-foreground">{__("Ask everyone, not only happy customers, and offer nothing in return on public platforms: their rules forbid both. Yelp does not allow asking for reviews at all.", "bizreview")}</p>
      {qr && <QrDialog link={qr} onClose={() => setQr(null)} />}
    </>
  );
}

/** "Ann <ann@example.com>", "Ann, ann@example.com" or just the address, one per line. */
function readPeople(text) {
  return text
    .split(/\n|;/)
    .map((line) => line.trim())
    .filter(Boolean)
    .map((line) => {
      const email = (line.match(/[^\s,<>]+@[^\s,<>]+/) || [line])[0];
      return { email, name: line.replace(email, "").replace(/[<>,]/g, " ").trim() };
    });
}

function Log({ version }) {
  const [page, setPage] = useState(1);
  const [log, setLog] = useState(null);
  useEffect(() => {
    let cancelled = false;
    api(`/collect/requests?page=${page}`)
      .then((d) => !cancelled && setLog(d))
      .catch(() => {});
    return () => {
      cancelled = true;
    };
  }, [page, version]);
  if (!log) return <Skeleton className="h-40 w-full rounded-lg" />;
  return (
    <div>
      <Section title={__("Requests", "bizreview")}>
        {log.items.length ? (
          <ul className="m-0 -my-2 list-none divide-y divide-border p-0">
            {log.items.map((r) => (
              <li key={r.id} className="m-0 flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-3 text-sm">
                <span className="min-w-0">
                  <span className="block font-medium break-all text-foreground">{r.name ? `${r.name} · ${r.email}` : r.email}</span>
                  <span className="block text-xs text-muted-foreground">
                    {r.date}
                    {r.order > 0 && ` · ${sprintf(/* translators: %d: order number. */ __("Order %d", "bizreview"), r.order)}`}
                    {r.error && ` · ${r.error}`}
                  </span>
                </span>
                <span className={cn("rounded-full px-2 py-0.5 text-xs font-medium", r.status === "failed" ? "bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400" : r.status === "done" ? "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400" : "bg-muted text-muted-foreground")}>{r.label}</span>
              </li>
            ))}
          </ul>
        ) : (
          <p className="m-0 text-sm text-muted-foreground">{__("Emails you send appear here.", "bizreview")}</p>
        )}
      </Section>
      <Pager page={page} pages={log.pages} total={log.total} perPage={20} count={log.items.length} onPage={setPage} />
    </div>
  );
}

function EmailsTab({ data, onSaved }) {
  const { toast } = useToast();
  const [people, setPeople] = useState("");
  const [link, setLink] = useState(data.links[0]?.url || "");
  const [busy, setBusy] = useState(false);
  const [version, setVersion] = useState(0);
  const list = readPeople(people);

  const send = async (e) => {
    e.preventDefault();
    setBusy(true);
    try {
      const done = await api("/collect/requests", { method: "POST", body: { people: list, link } });
      const parts = [sprintf(/* translators: %d: number of emails. */ _n("%d email sent.", "%d emails sent.", done.sent, "bizreview"), done.sent)];
      if (done.skipped) parts.push(sprintf(/* translators: %d: number of people. */ _n("%d person was asked in the last 30 days or does not want emails.", "%d people were asked in the last 30 days or do not want emails.", done.skipped, "bizreview"), done.skipped));
      if (done.failed) parts.push(sprintf(/* translators: %d: number of emails. */ _n("%d email was not accepted by your mail server.", "%d emails were not accepted by your mail server.", done.failed, "bizreview"), done.failed));
      toast({ title: __("Review requests", "bizreview"), description: parts.join(" "), variant: done.failed ? "destructive" : undefined });
      if (!done.failed) setPeople("");
    } catch (err) {
      toast({ title: __("Not sent", "bizreview"), description: err.message, variant: "destructive" });
    }
    setVersion((v) => v + 1);
    setBusy(false);
  };

  return (
    <div className="grid items-start gap-5 lg:grid-cols-2">
      <div className="flex min-w-0 flex-col gap-5">
        <Section title={__("Ask customers now", "bizreview")}>
          {data.links.length ? (
            <form onSubmit={send} className="flex flex-col gap-4">
              <Field label={__("Customers", "bizreview")} htmlFor="bizreview-people" help={__("One per line, up to 50. Write only to people who were your customers and whom you may email.", "bizreview")}>
                <Textarea id="bizreview-people" rows={4} placeholder={"Ann Lee, ann@example.com"} value={people} onChange={(e) => setPeople(e.target.value)} required />
              </Field>
              <Field label={__("Where they write the review", "bizreview")}>
                <Select value={link} onValueChange={setLink}>
                  <SelectTrigger className="w-full" aria-label={__("Where they write the review", "bizreview")}>
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    {data.links.map((l) => (
                      <SelectItem key={l.url} value={l.url}>
                        {l.name}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </Field>
              <Button type="submit" className="self-start" disabled={busy || !list.length || list.length > 50}>
                <Send /> {busy ? __("Sending…", "bizreview") : sprintf(/* translators: %d: number of emails. */ _n("Send %d email", "Send %d emails", Math.max(1, list.length), "bizreview"), Math.max(1, list.length))}
              </Button>
            </form>
          ) : (
            <Empty icon={Mail} title={__("Where should they write?", "bizreview")} text={__("Connect a platform, or enter the page of your review form first.", "bizreview")} />
          )}
        </Section>
        <Log version={version} />
      </div>
      <div className="min-w-0">
        <Options data={data} panel="request" onSaved={onSaved} />
        <p className="m-0 mt-4 text-sm text-muted-foreground">{__("Every email has a link to say no to further requests.", "bizreview")}</p>
      </div>
    </div>
  );
}

function ShopTab({ data, onSaved }) {
  const has = data.fields.some((f) => f.panel === "shop");
  if (!has) {
    return (
      <UpgradeOverlay title={__("Automatic review requests", "bizreview")} description={__("Ask WooCommerce customers a few days after their order. One page lets them rate every product, add photos and get a thank-you coupon.", "bizreview")}>
        <Section title={__("Ask for a review after each order", "bizreview")}>
          <div className="h-10 rounded-md bg-muted" />
          <div className="h-10 rounded-md bg-muted" />
          <div className="h-10 rounded-md bg-muted" />
          <div className="h-24 rounded-md bg-muted" />
        </Section>
      </UpgradeOverlay>
    );
  }
  if (!data.shop) {
    return (
      <Card className="rounded-lg p-0 shadow-sm">
        <Empty icon={ShoppingBag} title={__("WooCommerce is not active", "bizreview")} text={__("Activate it to ask customers for reviews after their orders.", "bizreview")} />
      </Card>
    );
  }
  return (
    <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_360px]">
      <Options data={data} panel="shop" onSaved={onSaved} />
      <Section title={__("How it works", "bizreview")}>
        <ol className="m-0 flex list-decimal flex-col gap-2 pl-4 text-sm text-muted-foreground">
          <li className="m-0">{__("You mark an order as completed.", "bizreview")}</li>
          <li className="m-0">{__("After the days you set, the customer gets the email from “Email requests”.", "bizreview")}</li>
          <li className="m-0">{__("A private page shows the products of the order. The customer rates them all in one go.", "bizreview")}</li>
          <li className="m-0">{__("The reviews are saved as WooCommerce product reviews of a verified buyer.", "bizreview")}</li>
        </ol>
        <p className="m-0 text-sm text-muted-foreground">{__("Cancelled and refunded orders are left out. In some countries you need the customer’s consent for such emails.", "bizreview")}</p>
      </Section>
    </div>
  );
}

/** Everything that brings in new reviews. */
export default function Collect() {
  const { tab: param } = useParams();
  const navigate = useNavigate();
  const [data, setData] = useState(null);
  const [error, setError] = useState("");
  const tab = TABS.some((t) => t.key === param) ? param : "form";

  useEffect(() => {
    let cancelled = false;
    api("/collect")
      .then((d) => !cancelled && setData(d))
      .catch((e) => !cancelled && setError(e.message));
    return () => {
      cancelled = true;
    };
  }, []);

  const View = { form: FormTab, links: LinksTab, emails: EmailsTab, shop: ShopTab }[tab];
  return (
    <Page>
      <PageHeader title={__("Collect reviews", "bizreview")} subtitle={__("Make it easy for customers to write one.", "bizreview")} />
      <Card className="mb-5 rounded-lg p-1.5 shadow-sm">
        <Tabs label={__("Ways to collect reviews", "bizreview")} tabs={TABS} value={tab} onChange={(key) => navigate(`/collect/${key}`)} />
      </Card>
      {error && <p className="m-0 text-sm text-destructive">{error}</p>}
      {!data && !error && <Skeleton className="h-96 w-full rounded-xl" />}
      {data && <View data={data} onSaved={setData} />}
    </Page>
  );
}
