import { cn } from "@/utils/cn";
import { Minus, Plus } from "lucide-react";

interface Props {
    value: number;
    onChange: (value: number) => void;
    max: number;
    className?: string;
}

const stepButton = "flex h-9 w-9 items-center justify-center text-text-primary transition-colors hover:bg-surface-overlay disabled:cursor-not-allowed disabled:text-text-tertiary disabled:hover:bg-transparent";

export const QuantityStepper = ({ value, onChange, max, className }: Props) => (
    <div className={cn("flex w-fit items-center overflow-hidden rounded-xl border border-surface-border-strong bg-surface-raised", className)}>
        <button type="button" aria-label="Decrease quantity" className={stepButton} onClick={() => onChange(value - 1)}>
            <Minus aria-hidden className="h-4 w-4" />
        </button>
        <span aria-live="polite" className="min-w-8 text-center text-sm tabular-nums">
            {value}
        </span>
        <button type="button" aria-label="Increase quantity" className={stepButton} disabled={value >= max} onClick={() => onChange(value + 1)}>
            <Plus aria-hidden className="h-4 w-4" />
        </button>
    </div>
);
