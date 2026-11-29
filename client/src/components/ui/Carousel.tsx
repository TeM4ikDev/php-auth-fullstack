import { useCarousel } from "@/hooks/useCarousel";
import { cn } from "@/utils/cn";
import { ChevronLeft, ChevronRight } from "lucide-react";
import type { ReactNode } from "react";

export interface CarouselItem {
    id: string;
    content: ReactNode;
    onClick?: () => void;
}

interface Props {
    items: CarouselItem[];
    intervalMs?: number;
    arrows?: boolean;
    dots?: boolean;
    aspectClassName?: string;
    className?: string;
}

export const Carousel = ({ items, intervalMs = 5000, arrows = false, dots = false, aspectClassName = "aspect-[7/3]", className }: Props) => {
    const count = items.length;
    const { trackRef, index, step, scrollToSlide, trackHandlers } = useCarousel(count, intervalMs);

    if (count === 0) return null;

    return (
        <div className={cn("relative w-full", className)}>
            <div ref={trackRef} {...trackHandlers} className="scrollbar-hide flex w-full select-none snap-x snap-mandatory gap-4 overflow-x-auto overscroll-x-contain md:cursor-grab">
                {items.map((item) => (
                    <div
                        key={item.id}
                        onClick={item.onClick}
                        className={cn(
                            "relative shrink-0 snap-start overflow-hidden rounded-3xl bg-surface-overlay",
                            count > 1 ? "w-[calc(100%-2rem)]" : "w-full",
                            aspectClassName,
                            item.onClick && "cursor-pointer transition-opacity duration-200 active:opacity-85"
                        )}
                    >
                        {item.content}
                        <span aria-hidden className="pointer-events-none absolute inset-0 rounded-3xl glass-border-lite" />
                    </div>
                ))}
            </div>

            {arrows &&
                count > 1 &&
                ([-1, 1] as const).map((delta) => (
                    <button
                        key={delta}
                        type="button"
                        aria-label={delta < 0 ? "Previous" : "Next"}
                        onClick={() => step(delta)}
                        className={cn(
                            "absolute top-1/2 z-10 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full border border-surface-border-strong blur-glass text-text-primary",
                            delta < 0 ? "left-2" : "right-6"
                        )}
                    >
                        {delta < 0 ? <ChevronLeft className="h-5 w-5" /> : <ChevronRight className="h-5 w-5" />}
                    </button>
                ))}

            {dots && count > 1 && (
                <div className="pointer-events-none absolute inset-x-0 bottom-2.5 flex justify-center pr-8">
                    <div className="pointer-events-auto flex items-center gap-1.5 rounded-full bg-surface-scrim px-2 py-1.5">
                        {items.map((item, position) => (
                            <button
                                key={item.id}
                                type="button"
                                aria-label={`${position + 1} / ${count}`}
                                onClick={() => scrollToSlide(position)}
                                className={cn("h-1.5 rounded-full transition-all duration-300", position === index ? "w-4 bg-text-primary" : "w-1.5 bg-text-tertiary")}
                            />
                        ))}
                    </div>
                </div>
            )}
        </div>
    );
};
