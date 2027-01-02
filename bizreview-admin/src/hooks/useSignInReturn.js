import { useEffect, useState } from "react";
import { useLocation, useNavigate } from "react-router-dom";

import { finished } from "@/hooks/useInstagramReturn";

/**
 * The sign-in the browser just came back from ("?signin=…&app=…&aim=…" in the
 * route), or null. It is taken out of the address, so a reload does not repeat it.
 *
 * @param {string} aim reviews|feed: only sign-ins for this.
 * @return {?{flow: string, app: string}}
 */
export function useSignInReturn(aim) {
  const { pathname, search } = useLocation();
  const navigate = useNavigate();
  const [kept] = useState(() => {
    const query = new URLSearchParams(search);
    const flow = query.get("signin");
    return flow && query.get("aim") === aim ? { flow, app: query.get("app") } : null;
  });
  const here = search.includes("signin=");
  useEffect(() => {
    if (here) navigate(pathname, { replace: true });
  }, [here, pathname, navigate]);
  return kept && !finished.has(kept.flow) ? kept : null;
}
