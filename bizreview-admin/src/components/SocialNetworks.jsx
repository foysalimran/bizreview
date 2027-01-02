import { useCallback, useEffect, useState } from "react";
import { useLocation } from "react-router-dom";

import ConfirmDialog from "@/components/ConfirmDialog";
import InstagramDialog from "@/components/InstagramDialog";
import { NetworkCards, NetworkDialog } from "@/components/NetworkDialog";
import { Skeleton } from "@/components/ui/skeleton";
import { useToast } from "@/hooks/use-toast";
import { useInstagramReturn } from "@/hooks/useInstagramReturn";
import { useSignInReturn } from "@/hooks/useSignInReturn";
import { api } from "@/lib/api";
import { __, _n, sprintf } from "@/lib/i18n";

/**
 * Cards of the social networks, and everything that can be done with their
 * accounts: connect, load, repair, disconnect.
 *
 * @param {string} [search] Text of a search box outside. Without it the cards bring their own.
 */
export default function SocialNetworks({ search }) {
  const { toast } = useToast();
  const [data, setData] = useState(null);
  const [error, setError] = useState("");
  const { pathname } = useLocation();
  const flow = useInstagramReturn();
  const signedIn = useSignInReturn("feed");
  // Back from a sign-in, the window opens by itself.
  const [network, setNetwork] = useState(flow ? { id: "instagram" } : signedIn && { id: signedIn.app, flow: signedIn.flow });
  const [checking, setChecking] = useState("");
  const [removing, setRemoving] = useState(null);

  const fail = useCallback((e) => toast({ title: __("Error", "bizreview"), description: e.message, variant: "destructive" }), [toast]);
  const reload = () => api("/feeds").then(setData).catch(fail);

  useEffect(() => {
    let cancelled = false;
    api("/feeds")
      .then((d) => !cancelled && setData(d))
      .catch((e) => !cancelled && setError(e.message));
    return () => {
      cancelled = true;
    };
  }, []);

  const check = async (account) => {
    setChecking(account.id);
    try {
      const { count } = await api(`/feeds/accounts/${account.id}/check`, { method: "POST" });
      toast({ title: sprintf(/* translators: %d: number of posts. */ _n("%d post loaded.", "%d posts loaded.", count, "bizreview"), count) });
    } catch (e) {
      fail(e);
    }
    // Also shows what went wrong, or that it works again.
    await reload();
    setChecking("");
  };

  const remove = async () => {
    const { id } = removing;
    setRemoving(null);
    try {
      setData(await api(`/feeds/accounts/${id}`, { method: "DELETE" }));
      toast({ title: __("Account disconnected.", "bizreview") });
    } catch (e) {
      fail(e);
    }
  };

  if (error) return <p className="m-0 text-sm text-destructive">{error}</p>;
  if (!data) return <Skeleton className="h-32 w-full rounded-lg" />;
  const used = removing ? data.items.filter((f) => f.account?.id === removing.id).map((f) => f.title) : [];
  return (
    <>
      <NetworkCards networks={data.networks} accounts={data.accounts} search={search} onPick={setNetwork} />
      <NetworkDialog
        network={network && network.id !== "instagram" ? { ...data.networks.find((n) => n.id === network.id), link: network.link, flow: network.flow } : null}
        back={pathname}
        accounts={data.accounts}
        checking={checking}
        onClose={() => setNetwork(null)}
        onDone={async () => {
          await reload();
          setNetwork((n) => n && { ...n, link: undefined });
        }}
        onCheck={check}
        onRemove={setRemoving}
      />
      {network?.id === "instagram" && <InstagramDialog accounts={data.accounts} back={pathname} flow={flow} onClose={() => setNetwork(null)} onDone={reload} onRemove={setRemoving} />}
      <ConfirmDialog
        open={Boolean(removing)}
        onOpenChange={() => setRemoving(null)}
        onConfirm={remove}
        confirmLabel={__("Disconnect", "bizreview")}
        title={sprintf(/* translators: %s: name of an account. */ __("Disconnect %s?", "bizreview"), removing?.name || "")}
        description={
          used.length
            ? sprintf(/* translators: %s: list of feeds. */ __("These feeds show it: %s. They stay empty until you choose another account.", "bizreview"), used.join(", "))
            : __("Its access and the saved copies of its pictures are deleted from this site.", "bizreview")
        }
      />
    </>
  );
}
