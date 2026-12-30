import { useEffect } from "react";
import { useLocation, useNavigate } from "react-router-dom";
import { PAGE_SLUG, pageSlugFromHref, pathToSlug, slugToPath } from "../routes";

/** The WordPress menu element the plugin's items live in. */
const MENU_ID = `toplevel_page_${PAGE_SLUG}`;

/**
 * Keeps the WordPress sidebar and the router in step: clicks on a BizReview
 * menu item change the route without a reload, and the highlighted item
 * follows the route (WordPress never sees the URL fragment).
 */
export default function Layout({ children }) {
  const { pathname } = useLocation();
  const navigate = useNavigate();

  useEffect(() => {
    const onClick = (e) => {
      // Leave new-tab clicks and the like to the browser.
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      const menu = document.getElementById(MENU_ID);
      const link = e.target.closest("a");
      if (!menu || !link || !menu.contains(link)) return;
      const path = slugToPath(pageSlugFromHref(link.getAttribute("href") || ""));
      if (!path) return;
      e.preventDefault();
      navigate(path);
    };
    document.addEventListener("click", onClick);
    return () => document.removeEventListener("click", onClick);
  }, [navigate]);

  useEffect(() => {
    const menu = document.getElementById(MENU_ID);
    if (!menu) return;
    const current = pathToSlug(pathname);
    menu.querySelectorAll(".wp-submenu li").forEach((li) => {
      const a = li.querySelector("a");
      const on = Boolean(a) && pageSlugFromHref(a.getAttribute("href") || "") === current;
      li.classList.toggle("current", on);
      if (a) {
        a.classList.toggle("current", on);
        if (on) a.setAttribute("aria-current", "page");
        else a.removeAttribute("aria-current");
      }
    });
    menu.classList.add("wp-has-current-submenu", "wp-menu-open");
    menu.classList.remove("wp-not-current-submenu");
  }, [pathname]);

  return children;
}
