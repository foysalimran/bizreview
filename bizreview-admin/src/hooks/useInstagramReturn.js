import { useEffect, useState } from "react";
import { useLocation, useNavigate } from "react-router-dom";

/** Sign-ins that were finished already: each works once. */
export const finished = new Set();

/**
 * The sign-in the browser just came back from ("?instagram=…" in the route),
 * or "". It is taken out of the address, so a reload does not repeat it.
 */
export function useInstagramReturn() {
  const { pathname, search } = useLocation();
  const navigate = useNavigate();
  const flow = new URLSearchParams(search).get("instagram") || "";
  const [kept, setKept] = useState(flow);
  useEffect(() => {
    if (!flow) return;
    setKept(flow);
    navigate(pathname, { replace: true });
  }, [flow, pathname, navigate]);
  const now = flow || kept;
  return finished.has(now) ? "" : now;
}
