import { Camera, Music2, PenLine, Play } from "lucide-react";

import { cn } from "@/lib/utils";

const PLATFORMS = window.bizreviewAdmin?.platforms || {};

/** Plain symbols, not the logos of the networks: those may not be used without permission. */
const SYMBOLS = {
  instagram: { Icon: Camera, background: "linear-gradient(45deg, #d9782d, #c72d70 55%, #7b3aa6)" },
  youtube: { Icon: Play, fill: true },
  tiktok: { Icon: Music2 },
};

/** "x_etsy" holds imported Etsy reviews; Google can be connected in two ways. */
export const platformId = (provider) => (provider === "google_business" ? "google" : provider.replace(/^x_/, ""));

export const platformColor = (id) => PLATFORMS[platformId(id)]?.color;

/** Colored tile with a platform's symbol or initial. Decorative: its name is next to it. */
export default function PlatformMark({ id, className = "size-10 text-base" }) {
  const platform = PLATFORMS[platformId(id)];
  const { Icon, background, fill } = SYMBOLS[platformId(id)] || {};
  let inner = <PenLine className="size-[45%]" />;
  if (Icon) inner = <Icon className="size-[55%]" fill={fill ? "currentColor" : "none"} />;
  else if (platform) inner = platform.letter;
  return (
    <span
      aria-hidden="true"
      className={cn("flex shrink-0 items-center justify-center rounded-lg leading-none font-bold dark:ring-1 dark:ring-white/20", platform ? "text-white" : "bg-accent text-foreground", className)}
      style={platform && { background: background || platform.color }}
    >
      {inner}
    </span>
  );
}
