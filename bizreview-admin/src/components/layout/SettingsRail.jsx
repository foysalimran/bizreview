import { useState } from "react";
import { Link } from "react-router-dom";
import { LifeBuoy, PanelLeftClose, PanelLeftOpen } from "lucide-react";

import { ProTag } from "@/components/ProGate";
import { cn } from "@/lib/utils";
import { iconFor } from "@/lib/settingsRailModel";
import { __ } from "@/lib/i18n";

const RAIL_EXPANDED = 256;
const RAIL_COLLAPSED = 64;
const SIDEBAR_KEY = "bizreview_settings_sidebar";

function NavItem({ node, active, collapsed, onClick }) {
  const Icon = iconFor(node.icon);
  return (
    <button
      type="button"
      onClick={onClick}
      aria-current={active ? "page" : undefined}
      title={collapsed ? node.title : undefined}
      className={cn(
        "flex w-full cursor-pointer items-center overflow-hidden text-left text-sm transition-colors duration-150",
        collapsed ? "justify-center px-0 py-3" : "gap-3 px-4 py-3",
        active
          ? "bg-accent font-medium text-foreground"
          : "text-muted-foreground hover:bg-accent hover:text-foreground",
      )}
    >
      <Icon className="size-4 shrink-0" aria-hidden="true" />
      {collapsed ? (
        <span className="sr-only">{node.title}</span>
      ) : (
        <span className="whitespace-nowrap">
          {node.title}
          {node.locked && <ProTag />}
        </span>
      )}
    </button>
  );
}

function GroupTitle({ children }) {
  return <p className="m-0 px-4 pt-4 pb-1.5 text-xs font-semibold tracking-wide text-muted-foreground uppercase">{children}</p>;
}

function HelpLink({ collapsed, onClick }) {
  return (
    <div className="shrink-0 border-t">
      <Link
        to="/help"
        onClick={onClick}
        title={collapsed ? __("Get help", "bizreview") : undefined}
        className={cn(
          "flex w-full items-center py-2.5 text-sm text-muted-foreground no-underline transition-colors hover:bg-accent/60 hover:text-foreground",
          collapsed ? "justify-center px-0" : "gap-3 px-4",
        )}
      >
        <LifeBuoy className="size-4 shrink-0" aria-hidden="true" />
        <span className={collapsed ? "sr-only" : undefined}>{__("Get help", "bizreview")}</span>
      </Link>
    </div>
  );
}

/**
 * The settings sections: a column on desktop (its collapsed state is
 * remembered) and a drawer on small screens. The button that opens the drawer
 * belongs to the page, so `mobileOpen` is a prop.
 */
export default function SettingsRail({ rail, active, onSelect, mobileOpen, setMobileOpen }) {
  const [collapsed, setCollapsed] = useState(() => {
    try {
      return localStorage.getItem(SIDEBAR_KEY) === "1";
    } catch {
      return false;
    }
  });
  const toggle = () => {
    try {
      localStorage.setItem(SIDEBAR_KEY, collapsed ? "0" : "1");
    } catch {
      /* no storage (private mode) */
    }
    setCollapsed(!collapsed);
  };
  const toggleLabel = collapsed ? __("Expand sidebar", "bizreview") : __("Collapse sidebar", "bizreview");
  const ToggleIcon = collapsed ? PanelLeftOpen : PanelLeftClose;

  return (
    <>
      <nav
        aria-label={__("Settings sections", "bizreview")}
        className="hidden h-full shrink-0 flex-col overflow-hidden border-r bg-card md:flex"
        style={{ width: collapsed ? RAIL_COLLAPSED : RAIL_EXPANDED, transition: "width 300ms cubic-bezier(0.2,0,0,1)" }}
      >
        <div
          className={cn(
            "flex min-h-15.25 shrink-0 items-center gap-2 border-b border-border px-4 py-2",
            collapsed ? "justify-center" : "justify-between",
          )}
        >
          {!collapsed && (
            <h2 className="m-0 min-w-0 truncate text-base font-semibold text-foreground">{__("Settings", "bizreview")}</h2>
          )}
          <button
            type="button"
            onClick={toggle}
            aria-label={toggleLabel}
            title={toggleLabel}
            className="flex size-7 shrink-0 cursor-pointer items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
          >
            <ToggleIcon className="size-4.5" />
          </button>
        </div>
        <div className="flex min-h-0 flex-1 flex-col overflow-x-hidden overflow-y-auto pb-4">
          {rail.map((group) => (
            <div key={group.title} className={collapsed ? "border-b border-border last:border-b-0" : ""}>
              {!collapsed && <GroupTitle>{group.title}</GroupTitle>}
              {group.items.map((node) => (
                <NavItem key={node.id} node={node} active={active === node.id} collapsed={collapsed} onClick={() => onSelect(node.id)} />
              ))}
            </div>
          ))}
        </div>
        <HelpLink collapsed={collapsed} />
      </nav>

      <div
        className="fixed inset-0 z-20 md:hidden"
        onClick={() => setMobileOpen(false)}
        style={{
          background: "rgba(0,0,0,0.3)",
          opacity: mobileOpen ? 1 : 0,
          pointerEvents: mobileOpen ? "auto" : "none",
          transition: "opacity 250ms ease",
        }}
      />
      {/* `inert` keeps the closed drawer out of the tab order. */}
      <nav
        aria-label={__("Settings sections", "bizreview")}
        inert={!mobileOpen}
        className="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r bg-card pt-11.5 md:hidden"
        style={{ transform: mobileOpen ? "translateX(0)" : "translateX(-100%)", transition: "transform 300ms cubic-bezier(0.2,0,0,1)" }}
      >
        <div className="flex min-h-15.25 shrink-0 items-center justify-between border-b border-border px-4 py-2">
          <span className="text-base font-semibold text-foreground">{__("Settings", "bizreview")}</span>
          <button
            type="button"
            onClick={() => setMobileOpen(false)}
            aria-label={__("Close sections", "bizreview")}
            className="flex size-7 cursor-pointer items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-foreground"
          >
            <PanelLeftClose className="size-4.5" />
          </button>
        </div>
        <div className="flex min-h-0 flex-1 flex-col overflow-y-auto">
          {rail.map((group) => (
            <div key={group.title}>
              <GroupTitle>{group.title}</GroupTitle>
              {group.items.map((node) => (
                <NavItem
                  key={node.id}
                  node={node}
                  active={active === node.id}
                  onClick={() => {
                    onSelect(node.id);
                    setMobileOpen(false);
                  }}
                />
              ))}
            </div>
          ))}
        </div>
        <HelpLink onClick={() => setMobileOpen(false)} />
      </nav>
    </>
  );
}
