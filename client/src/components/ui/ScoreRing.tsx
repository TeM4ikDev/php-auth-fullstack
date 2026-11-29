import { cn } from "@/utils/cn";

const RADIUS = 18;
const CIRCUMFERENCE = 2 * Math.PI * RADIUS;
const GOOD_FROM = 65;
const MIDDLE_FROM = 40;

export const ScoreRing = ({ score, size = 44 }: { score: number; size?: number }) => {
    const value = Math.min(100, Math.max(0, score));
    const tone = value >= GOOD_FROM ? "text-success" : value >= MIDDLE_FROM ? "text-warning" : "text-error";

    return (
        <span className={cn("relative flex shrink-0 items-center justify-center", tone)} style={{ width: size, height: size }}>
            <svg viewBox="0 0 44 44" className="absolute inset-0 -rotate-90">
                <circle cx="22" cy="22" r={RADIUS} fill="none" strokeWidth="4" className="stroke-surface-overlay" />
                <circle
                    cx="22"
                    cy="22"
                    r={RADIUS}
                    fill="none"
                    strokeWidth="4"
                    strokeLinecap="round"
                    stroke="currentColor"
                    strokeDasharray={CIRCUMFERENCE}
                    strokeDashoffset={CIRCUMFERENCE * (1 - value / 100)}
                />
            </svg>
            <span className="text-xs font-bold tabular-nums text-text-primary">{Math.round(value)}</span>
        </span>
    );
};
