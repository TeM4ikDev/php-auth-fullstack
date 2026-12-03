import { LOGO_PATH } from "@/components/layout/LogoMark";
import { cn } from "@/utils/cn";

type Size = "sm" | "md" | "lg";

const SIZES: Record<Size, { mark: string; shelf: string; gap: string }> = {
    sm: { mark: "h-8 w-8", shelf: "h-1 w-10", gap: "gap-2" },
    md: { mark: "h-12 w-12", shelf: "h-1.5 w-16", gap: "gap-3" },
    lg: { mark: "h-16 w-16", shelf: "h-1.5 w-20", gap: "gap-4" },
};

interface Props {
    size?: Size;
    label?: string;
    className?: string;
}

export const LogoLoader = ({ size = "md", label = "Loading", className }: Props) => {
    const { mark, shelf, gap } = SIZES[size];

    return (
        <div role="status" aria-live="polite" className={cn("flex flex-col items-center", gap, className)}>
            <span className={cn("relative", mark)}>
                <span aria-hidden className="absolute inset-0 animate-logo-glow rounded-[28%] bg-primary motion-reduce:hidden" />
                <svg viewBox="0 0 32 32" aria-hidden className="relative h-full w-full animate-logo-tile motion-reduce:animate-none">
                    <rect width="32" height="32" rx="9" className="fill-primary" />
                    <path
                        d={LOGO_PATH}
                        fill="none"
                        stroke="#fff"
                        strokeWidth="3.2"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        pathLength={1}
                        strokeDasharray="1 1"
                        className="animate-logo-draw motion-reduce:animate-none"
                    />
                </svg>
            </span>
            <span aria-hidden className={cn("overflow-hidden rounded-full bg-surface-overlay", shelf)}>
                <span className="block h-full w-full origin-left animate-logo-shelf rounded-full bg-primary motion-reduce:animate-none" />
            </span>
            <span className="sr-only">{label}</span>
        </div>
    );
};
