import { useDragScroll } from "@/hooks/useDragScroll";
import { cn } from "@/utils/cn";
import { ChevronDown, X } from "lucide-react";
import { type ReactNode } from "react";

interface ChipProps {
    text: ReactNode;
    onClick?: () => void;
    chevron?: boolean;
    image?: string | ReactNode;
    onRemove?: () => void;
    active?: boolean;
    disabled?: boolean;
    size?: "s" | "m";
    className?: string;
}

export const Chip = ({
    text,
    onClick,
    chevron = false,
    image,
    onRemove,
    active = false,
    disabled = false,
    size = "m",
    className,
}: ChipProps) => {
    const content = (
        <>
            {image && (
                <span className="flex h-5 w-5 shrink-0 items-center justify-center overflow-hidden rounded-full">
                    {typeof image === "string" ? <img src={image} alt="" className="h-full w-full object-cover" /> : image}
                </span>
            )}
            {text}
            {chevron && <ChevronDown className="h-3 w-3 shrink-0" strokeWidth={2.5} />}
        </>
    );

    const shell = cn(
        "flex glass-border border border-surface-border-strong font-bold shrink-0 items-center whitespace-nowrap rounded-lg bg-surface-overlay text-xs leading-4 text-text-primary transition-colors",
        active && "border-primary",
        disabled && "cursor-not-allowed opacity-50",
        className
    );

    if (onRemove) {
        return (
            <span className={cn(shell, " justify-center")}>
                <button
                    type="button"
                    onClick={onClick}
                    disabled={disabled}
                    className={cn("flex  items-center gap-2.5 pl-3", size === "s" ? "py-1.5" : "py-2.5", !onClick && "cursor-default")}
                >
                    {content}
                </button>
                <button
                    type="button"
                    onClick={(event) => {
                        event.stopPropagation();
                        onRemove();
                    }}
                    disabled={disabled}
                    aria-label="Remove"
                    className="flex  shrink-0 items-center justify-center rounded-xl p-[9px] text-text-primary transition-opacity hover:opacity-70"
                >
                    <X className="h-[18px] w-[18px]" />
                </button>
            </span>
        );
    }

    return (
        <button
            type="button"
            onClick={onClick}
            disabled={disabled}
            className={cn(shell, "justify-center gap-2.5 px-3", size === "s" ? "py-1.5" : "py-2.5")}
        >
            {content}
        </button>
    );
};

export const ChipGroup = ({ children, className }: { children: ReactNode; className?: string }) => {
    const ref = useDragScroll<HTMLDivElement>();

    return (
        <div ref={ref} className={cn("flex min-h-max items-center gap-2 overflow-x-auto scrollbar-hide", className)}>{children}</div>
    );
};
