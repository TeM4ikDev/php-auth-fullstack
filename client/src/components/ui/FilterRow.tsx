import { cn } from "@/utils/cn";
import { ChevronRight } from "lucide-react";
import type { ReactNode } from "react";

interface Props {
    label: string;
    icon?: ReactNode;
    value: string;
    active?: boolean;
    onClick: () => void;
    className?: string;
}

export const FilterRow = ({ label, icon, value, active = false, onClick, className }: Props) => (
    <button
        type="button"
        onClick={onClick}
        className={cn("flex w-full items-center gap-2 rounded-lg px-1.5 py-2.5 text-left text-sm hover:bg-surface-overlay", className)}
    >
        {icon && <span className="flex shrink-0 text-text-secondary">{icon}</span>}
        <span className="shrink-0 text-text-primary">{label}</span>
        <span className={cn("ml-auto min-w-0 truncate", active ? "text-primary" : "text-text-secondary")}>{value}</span>
        <ChevronRight aria-hidden className="h-4 w-4 shrink-0 text-text-secondary" />
    </button>
);
