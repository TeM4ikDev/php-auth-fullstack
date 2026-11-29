import { Input } from "@/components/ui/Input";
import { cn } from "@/utils/cn";
import type { ReactNode } from "react";

interface Props {
    min: string;
    max: string;
    onChange: (bound: "min" | "max", value: string) => void;
    onCommit?: () => void;
    icon?: ReactNode;
    minPlaceholder?: string;
    maxPlaceholder?: string;
    errors?: { min?: string; max?: string };
    className?: string;
    clearable?: boolean;
}

export const RangeInputs = ({ min, max, onChange, onCommit, icon, minPlaceholder, maxPlaceholder, errors, className, clearable = true }: Props) => {
    const fields = [
        { bound: "min" as const, value: min, placeholder: minPlaceholder ?? "From" },
        { bound: "max" as const, value: max, placeholder: maxPlaceholder ?? "To" },
    ];

    return (
        <div className={cn("flex w-full items-start gap-2", className)}>
            {fields.map(({ bound, value, placeholder }) => (
                <Input
                    key={bound}
                    type="number"
                    value={value}
                    icon={icon}
                    placeholder={placeholder}
                    error={errors?.[bound]}
                    onChange={(event) => onChange(bound, event.target.value)}
                    onBlur={onCommit}
                    showClearButton={clearable}
                    onClear={() => {
                        onChange(bound, "");
                        onCommit?.();
                    }}
                />
            ))}
        </div>
    );
};
