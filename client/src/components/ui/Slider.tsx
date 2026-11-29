import { cn } from "@/utils/cn";
import { useEffect, useRef, useState } from "react";

interface SliderProps {
    value: number;
    onChange: (value: number) => void;
    min?: number;
    max?: number;
    step?: number;
    label?: string;
    disabled?: boolean;
    className?: string;
    debounceMs?: number;
}

export function Slider({
    value, onChange, min = 0, max = 100, step = 1, label, disabled = false, className, debounceMs = 400,
}: SliderProps) {
    const [local, setLocal] = useState({ source: value, current: value });
    const timerRef = useRef<ReturnType<typeof setTimeout> | null>(null);

    if (local.source !== value) setLocal({ source: value, current: value });

    const localValue = local.current;

    useEffect(() => () => {
        if (timerRef.current) clearTimeout(timerRef.current);
    }, []);

    const handleChange = (v: number) => {
        setLocal({ source: value, current: v });
        if (timerRef.current) clearTimeout(timerRef.current);
        timerRef.current = setTimeout(() => onChange(v), debounceMs);
    };

    return (
        <div className={cn("rounded-2xl bg-surface-raised border border-surface-border px-4 py-3", disabled && "opacity-50", className)}>
            {label && (
                <div className="mb-2 flex items-center justify-between">
                    <span className="text-sm font-bold text-text-primary">{label}</span>
                    <span className="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-bold text-primary">{localValue}</span>
                </div>
            )}
            <input
                type="range"
                min={min}
                max={max}
                step={step}
                value={localValue}
                disabled={disabled}
                onChange={(e) => handleChange(Number(e.target.value))}
                className="w-full accent-primary disabled:cursor-not-allowed"
            />
        </div>
    );
}
