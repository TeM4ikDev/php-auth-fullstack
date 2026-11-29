import { cn } from "@/utils/cn";
import { useRef } from "react";

export interface Range {
    min: number;
    max: number;
}

interface RangeSliderProps {
    value: Range;
    onChange: (value: Range) => void;
    lowerBound?: number;
    upperBound?: number;
    step?: number;
    curve?: number;
    formatLabel?: (value: number) => string;
    disabled?: boolean;
    className?: string;
    hideLabels?: boolean;
}

type Thumb = "min" | "max";

const THUMB_SIZE = 26;
const THUMBS: Thumb[] = ["min", "max"];

const clamp = (value: number, from: number, to: number) => Math.min(Math.max(value, from), to);

export const RangeSlider = ({
    value,
    onChange,
    lowerBound = 0,
    upperBound = 100,
    step = 1,
    curve = 0,
    formatLabel = (v) => `${v}%`,
    disabled = false,
    className,
    hideLabels = false,
}: RangeSliderProps) => {
    const trackRef = useRef<HTMLDivElement>(null);
    const dragging = useRef<Thumb | null>(null);

    const span = upperBound - lowerBound;
    const ease = Math.expm1(curve);
    const toTrackRatio = (v: number) => {
        const f = clamp((v - lowerBound) / span, 0, 1);
        return curve ? Math.log(f * ease + 1) / curve : f;
    };
    const fromTrackRatio = (ratio: number) => {
        const t = clamp(ratio, 0, 1);
        const f = curve ? Math.expm1(curve * t) / ease : t;
        return lowerBound + span * f;
    };
    const toPercent = (v: number) => toTrackRatio(v) * 100;
    const toOffset = (v: number) =>
        `calc(${THUMB_SIZE / 2}px + (100% - ${THUMB_SIZE}px) * ${toPercent(v) / 100})`;

    const valueFromClientX = (clientX: number) => {
        const track = trackRef.current;
        if (!track) return lowerBound;
        const rect = track.getBoundingClientRect();
        const ratio = clamp((clientX - rect.left) / rect.width, 0, 1);
        const raw = fromTrackRatio(ratio);
        return clamp(Math.round(raw / step) * step, lowerBound, upperBound);
    };

    const commit = (thumb: Thumb, next: number) => {
        if (thumb === "min") onChange({ min: Math.min(next, value.max), max: value.max });
        else onChange({ min: value.min, max: Math.max(next, value.min) });
    };

    const thumbOf = (element: HTMLElement): Thumb => (element.dataset.thumb === "max" ? "max" : "min");

    const startDrag = (event: React.PointerEvent<HTMLDivElement>) => {
        if (disabled) return;
        dragging.current = thumbOf(event.currentTarget);
        event.currentTarget.setPointerCapture(event.pointerId);
    };

    const handleMove = (event: React.PointerEvent<HTMLDivElement>) => {
        if (!dragging.current) return;
        commit(dragging.current, valueFromClientX(event.clientX));
    };

    const endDrag = (event: React.PointerEvent<HTMLDivElement>) => {
        dragging.current = null;
        event.currentTarget.releasePointerCapture(event.pointerId);
    };

    const handleTrackPointerDown = (event: React.PointerEvent<HTMLDivElement>) => {
        if (disabled) return;
        const next = valueFromClientX(event.clientX);
        commit(Math.abs(next - value.min) <= Math.abs(next - value.max) ? "min" : "max", next);
    };

    const handleKeyDown = (event: React.KeyboardEvent<HTMLDivElement>) => {
        if (disabled) return;
        const thumb = thumbOf(event.currentTarget);
        const delta = event.key === "ArrowRight" || event.key === "ArrowUp" ? step
            : event.key === "ArrowLeft" || event.key === "ArrowDown" ? -step
                : 0;
        if (!delta) return;
        event.preventDefault();
        commit(thumb, clamp(value[thumb] + delta, lowerBound, upperBound));
    };

    const thumbClassName = cn(
        "absolute top-1/2 h-[26px] w-[26px] -translate-x-1/2 -translate-y-1/2 rounded-full bg-text-primary",
        "drop-shadow focus:outline-none focus-visible:ring-2 focus-visible:ring-primary",
        disabled ? "cursor-not-allowed" : "cursor-grab touch-none active:cursor-grabbing"
    );

    return (
        <div className={cn("flex w-full flex-col gap-2", disabled && "opacity-50", className)}>
            {!hideLabels && (
                <div className="flex w-full gap-1 text-xs leading-4">
                    <span className="flex-1 text-text-secondary">{formatLabel(value.min)}</span>
                    <span className="flex-1 text-right text-primary">{formatLabel(value.max)}</span>
                </div>
            )}

            <div className="relative h-[23px] w-full">
                <div
                    ref={trackRef}
                    onPointerDown={handleTrackPointerDown}
                    className="absolute top-2 h-1.5 rounded-full bg-surface-overlay"
                    style={{ left: THUMB_SIZE / 2, right: THUMB_SIZE / 2 }}
                />
                <div
                    className="pointer-events-none absolute top-2 h-1.5 rounded-full bg-primary"
                    style={{
                        left: toOffset(value.min),
                        width: `calc((100% - ${THUMB_SIZE}px) * ${(toPercent(value.max) - toPercent(value.min)) / 100})`,
                    }}
                />
                {THUMBS.map((thumb) => (
                    <div
                        key={thumb}
                        data-thumb={thumb}
                        role="slider"
                        aria-label={thumb === "min" ? "Minimum" : "Maximum"}
                        tabIndex={disabled ? -1 : 0}
                        aria-valuemin={lowerBound}
                        aria-valuemax={upperBound}
                        aria-valuenow={value[thumb]}
                        aria-valuetext={formatLabel(value[thumb])}
                        aria-disabled={disabled}
                        onPointerDown={startDrag}
                        onPointerMove={handleMove}
                        onPointerUp={endDrag}
                        onPointerCancel={endDrag}
                        onKeyDown={handleKeyDown}
                        style={{ left: toOffset(value[thumb]) }}
                        className={thumbClassName}
                    />
                ))}
            </div>
        </div>
    );
};
