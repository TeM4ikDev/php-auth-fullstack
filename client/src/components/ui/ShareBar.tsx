import { cn } from "@/utils/cn";

export interface SharePart {
    key: string;
    value: number;
    tone: string;
}

export const ShareBar = ({ parts, total, className }: { parts: SharePart[]; total?: number; className?: string }) => {
    const sum = total ?? parts.reduce((acc, part) => acc + part.value, 0);

    return (
        <div aria-hidden className={cn("flex h-1.5 w-full gap-0.5 overflow-hidden rounded-full bg-surface-overlay", className)}>
            {sum > 0 &&
                parts
                    .filter((part) => part.value > 0)
                    .map((part) => (
                        <div key={part.key} className={cn("h-full transition-[width] duration-300", part.tone)} style={{ width: `${(part.value / sum) * 100}%` }} />
                    ))}
        </div>
    );
};

export const ShareDot = ({ tone }: { tone: string }) => <span aria-hidden className={cn("h-2 w-2 shrink-0 rounded-sm", tone)} />;
