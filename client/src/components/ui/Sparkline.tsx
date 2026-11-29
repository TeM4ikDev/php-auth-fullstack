import { cn } from "@/utils/cn";
import { useId } from "react";

interface Props {
    points: number[];
    filled?: boolean;
    className?: string;
}

const VIEW_WIDTH = 100;
const VIEW_HEIGHT = 40;
const PAD = 2;

export const Sparkline = ({ points, filled = true, className }: Props) => {
    const gradientId = `spark-${useId().replace(/:/g, "")}`;

    if (points.length < 2) return <div className={className} />;

    const min = Math.min(...points);
    const span = Math.max(...points) - min || 1;
    const line = points
        .map((point, index) => {
            const x = (index / (points.length - 1)) * VIEW_WIDTH;
            const y = VIEW_HEIGHT - PAD - ((point - min) / span) * (VIEW_HEIGHT - PAD * 2);
            return `${index ? "L" : "M"}${x.toFixed(2)},${y.toFixed(2)}`;
        })
        .join(" ");

    const trend = points[points.length - 1] - points[0];
    const tone = trend > 0 ? "text-success" : trend < 0 ? "text-error" : "text-text-tertiary";

    return (
        <svg viewBox={`0 0 ${VIEW_WIDTH} ${VIEW_HEIGHT}`} preserveAspectRatio="none" aria-hidden className={cn(tone, className)}>
            {filled && (
                <>
                    <defs>
                        <linearGradient id={gradientId} x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stopColor="currentColor" stopOpacity={0.35} />
                            <stop offset="100%" stopColor="currentColor" stopOpacity={0} />
                        </linearGradient>
                    </defs>
                    <path d={`${line} L${VIEW_WIDTH},${VIEW_HEIGHT} L0,${VIEW_HEIGHT} Z`} fill={`url(#${gradientId})`} />
                </>
            )}
            <path d={line} fill="none" stroke="currentColor" strokeWidth={1.75} strokeLinejoin="round" vectorEffect="non-scaling-stroke" />
        </svg>
    );
};
