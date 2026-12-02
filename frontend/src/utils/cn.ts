import { type ClassValue, clsx } from "clsx";
import { extendTailwindMerge } from "tailwind-merge";

const customTwMerge = extendTailwindMerge({
  extend: {
    classGroups: {
      "font-size": [
        "text-heading-one",
        "text-heading-two",
        "text-heading-three",
        "text-heading-four",
        "text-heading-five",
        "text-heading-six",
        "text-title-sm",
        "text-title-lg",
      ],
      shadow: [
        "shadow-theme-xs",
        "shadow-theme-sm",
        "shadow-theme-md",
        "shadow-theme-lg",
        "shadow-theme-xl",
        "shadow-datepicker",
        "shadow-focus-ring",
        "shadow-slider-navigation",
        "shadow-tooltip",
      ],
    },
  },
});

export function cn(...inputs: ClassValue[]) {
  return customTwMerge(clsx(...inputs));
}
