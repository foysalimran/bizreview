import { useEffect, useState } from "react";

import { api } from "@/lib/api";

/** Which sign-ins work right now. Asked only when a dialog that offers one opens. */
export function useSignIns(ask) {
  const [on, setOn] = useState(null);
  useEffect(() => {
    if (!ask) return undefined;
    let cancelled = false;
    setOn(null);
    api("/connect/status")
      .then((d) => !cancelled && setOn(d))
      .catch(() => !cancelled && setOn({}));
    return () => {
      cancelled = true;
    };
  }, [ask]);
  const check = async () => setOn(await api("/connect/status?fresh=1"));
  return { loading: Boolean(ask) && !on, on: (ask && on) || {}, check };
}

/** Whether the sign-in of a platform works right now. */
export function useSignIn(app) {
  const { loading, on } = useSignIns(app);
  return { loading, on: Boolean(on[app]) };
}
