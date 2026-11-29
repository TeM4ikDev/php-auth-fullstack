import { cn } from "@/utils/cn";

interface Props {
    className?: string;
}

export const Skeleton = ({ className }: Props) => (
    <span aria-hidden className={cn("relative block overflow-hidden rounded-xl bg-surface-overlay", className)}>
        <span className="absolute inset-0 -translate-x-full animate-shimmer bg-gradient-to-r from-transparent via-surface-overlay to-transparent motion-reduce:hidden" />
    </span>
);
