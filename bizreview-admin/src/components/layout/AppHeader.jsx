import { Star, ChevronDown, Menu } from "lucide-react";
import { memo, useState } from "react";
import { Link, useLocation } from "react-router-dom";

import { Button } from "@/components/ui/button";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import {
  Sheet,
  SheetClose,
  SheetContent,
  SheetDescription,
  SheetHeader,
  SheetTitle,
  SheetTrigger,
} from "@/components/ui/sheet";
import { __ } from "@/lib/i18n";
import { ProTag } from "@/components/ProGate";
import { BRAND } from "@/edition";
import {
  NAV_LINKS,
  isItemActive,
  mobileItemClass,
  navItemClass,
} from "@/lib/navLinks";
import { ModeToggle } from "../mode-toggle";

const config = window.bizreviewAdmin || {};

/** The product mark: icon badge, name and installed version. */
function Brand() {
  return (
    <Link to="/" className="flex shrink-0 items-center gap-2.5 no-underline">
      <span className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary text-primary-foreground">
        <Star className="size-4.5" fill="currentColor" aria-hidden="true" />
      </span>
      <span className="flex min-w-0 flex-col items-start text-left leading-tight">
        <span className="text-base font-semibold text-foreground">
          {BRAND}
        </span>
        {config.version && (
          <span className="text-[11px] font-medium text-muted-foreground">
            v{config.version}
          </span>
        )}
      </span>
    </Link>
  );
}

/** Desktop nav bar (≥1280px, as the WordPress menu takes 160px), centered between the brand and the icons. */
function HeaderNav() {
  const { pathname } = useLocation();

  return (
    <nav className="hidden min-w-0 flex-1 items-center justify-center gap-1 xl:flex">
      {NAV_LINKS.map((item) => {
        const active = isItemActive(pathname, item);

        if (!item.children) {
          return (
            <Link
              key={item.to}
              to={item.to}
              aria-current={active ? "page" : undefined}
              className={navItemClass(active)}
            >
              {item.label}
            </Link>
          );
        }

        return (
          <DropdownMenu key={item.label}>
            <DropdownMenuTrigger asChild>
              <button type="button" className={navItemClass(active)}>
                {item.label}
                <ChevronDown className="size-3" />
              </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="w-52">
              {item.children.map((child) => (
                <DropdownMenuItem key={child.to} asChild>
                  <Link to={child.to} aria-current={isItemActive(pathname, child) ? "page" : undefined} className={isItemActive(pathname, child) ? "font-medium text-foreground" : ""}>
                    {child.label}
                    {child.locked && <ProTag />}
                  </Link>
                </DropdownMenuItem>
              ))}
            </DropdownMenuContent>
          </DropdownMenu>
        );
      })}
    </nav>
  );
}

/** Mobile nav (<1280px). A hamburger that opens a slide-in sheet of links. */
function MobileNav() {
  const [open, setOpen] = useState(false);
  const { pathname } = useLocation();
  return (
    <Sheet open={open} onOpenChange={setOpen}>
      <SheetTrigger asChild>
        <Button
          variant="outline"
          size="icon"
          className="xl:hidden"
          aria-label={__("Open menu", "bizreview")}
        >
          <Menu />
        </Button>
      </SheetTrigger>
      <SheetContent side="right" className="bzr-mobile-nav w-72 gap-0 p-0">
        <SheetHeader className="border-b border-border px-4 py-3">
          <SheetTitle asChild>
            <Brand />
          </SheetTitle>
          <SheetDescription className="sr-only">
            {__("Main navigation", "bizreview")}
          </SheetDescription>
        </SheetHeader>
        <nav className="flex flex-col gap-1 overflow-y-auto p-3">
          {NAV_LINKS.map((item) => (
            <div key={item.label}>
              {item.children && <p className="m-0 px-3 pt-3 pb-1 text-xs font-semibold tracking-wide text-muted-foreground uppercase">{item.label}</p>}
              {(item.children || [item]).map((link) => {
                const active = isItemActive(pathname, link);
                return (
                  <SheetClose asChild key={link.to}>
                    <Link to={link.to} aria-current={active ? "page" : undefined} className={mobileItemClass(active)}>
                      {link.label}
                      {link.locked && <ProTag />}
                    </Link>
                  </SheetClose>
                );
              })}
            </div>
          ))}
        </nav>
      </SheetContent>
    </Sheet>
  );
}

const MemoNav = memo(HeaderNav);

function AppHeaderContent() {
  return (
    <header className="bzr-app-header sticky z-30 flex h-14 shrink-0 items-center gap-3 border-b border-border bg-card px-4 sm:gap-4 justify-between">
      <div className="flex min-w-0 shrink-0 items-center">
        <Brand />
      </div>
      <MemoNav />
      <div className="flex shrink-0 items-center gap-1">
        <ModeToggle />
        <MobileNav />
      </div>
    </header>
  );
}

export default memo(AppHeaderContent);
