import { cn } from "@/utils";
import type { SVGProps } from "react";

export function LogoIcon(props: SVGProps<SVGSVGElement>) {
  return (
    <svg
      xmlns="http://www.w3.org/2000/svg"
      width={48}
      height={48}
      viewBox="0 0 48 48"
      fill="none"
      {...props}
    >
      <rect width={48} height={48} rx={12.6} fill="#465FFF" />
      <rect x={11} y={13} width={26} height={5} rx={2.5} fill="white" />
      <rect
        x={11}
        y={21.5}
        width={18}
        height={5}
        rx={2.5}
        fill="white"
        fillOpacity={0.9}
      />
      <rect
        x={11}
        y={30}
        width={22}
        height={5}
        rx={2.5}
        fill="white"
        fillOpacity={0.7}
      />
    </svg>
  );
}

export function Logo({ className }: { className?: string }) {
  return (
    <span className={cn("inline-flex items-center gap-3", className)}>
      <LogoIcon className="size-12 shrink-0" />
      <span className="font-outfit text-[36px] leading-none font-semibold tracking-tight">
        APILogger
      </span>
    </span>
  );
}
