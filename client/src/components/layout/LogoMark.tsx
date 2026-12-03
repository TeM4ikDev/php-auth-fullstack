import { cn } from "@/utils/cn";

export const LOGO_PATH = "M10 23V9l12 14V9";

export const LogoMark = ({ className }: { className?: string }) => (
    <svg viewBox="0 0 32 32" className={cn("h-8 w-8", className)} aria-hidden>
        <rect width="32" height="32" rx="9" className="fill-primary" />
        <path d={LOGO_PATH} fill="none" stroke="#fff" strokeWidth="3.2" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
);
