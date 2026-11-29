import { cn } from "@/utils/cn";
import { ChevronLeft, ChevronRight } from "lucide-react";
import { Children, useCallback, useEffect, useRef, useState, type MouseEvent, type PointerEvent, type ReactNode } from "react";

interface Props {
    children: ReactNode;
    className?: string;
}

const DRAG_THRESHOLD = 5;

export const HorizontalScroller = ({ children, className }: Props) => {
    const ref = useRef<HTMLDivElement>(null);
    const drag = useRef({ active: false, moved: false, startX: 0, startScroll: 0 });
    const [canScroll, setCanScroll] = useState({ left: false, right: false });

    const update = useCallback(() => {
        const el = ref.current;
        if (!el) return;

        const left = el.scrollLeft > 1;
        const right = el.scrollLeft + el.clientWidth < el.scrollWidth - 1;

        setCanScroll((prev) => (prev.left === left && prev.right === right ? prev : { left, right }));
    }, []);

    const childCount = Children.count(children);

    useEffect(() => {
        const el = ref.current;
        if (!el) return;

        update();
        const observer = new ResizeObserver(update);
        observer.observe(el);
        if (el.firstElementChild) observer.observe(el.firstElementChild);

        const mutations = new MutationObserver(update);
        mutations.observe(el, { childList: true });

        return () => {
            observer.disconnect();
            mutations.disconnect();
        };
    }, [update, childCount]);

    const scrollBy = (direction: 1 | -1) =>
        ref.current?.scrollBy({ left: direction * ref.current.clientWidth * 0.8, behavior: "smooth" });

    const onPointerDown = (event: PointerEvent<HTMLDivElement>) => {
        if (event.pointerType !== "mouse" || event.button !== 0 || !ref.current) return;
        drag.current = { active: true, moved: false, startX: event.clientX, startScroll: ref.current.scrollLeft };
    };

    const onPointerMove = (event: PointerEvent<HTMLDivElement>) => {
        const state = drag.current;
        if (!state.active || !ref.current) return;

        const delta = event.clientX - state.startX;
        if (Math.abs(delta) > DRAG_THRESHOLD) state.moved = true;
        if (state.moved) ref.current.scrollLeft = state.startScroll - delta;
    };

    const stopDrag = () => {
        drag.current.active = false;
    };

    const onClickCapture = (event: MouseEvent<HTMLDivElement>) => {
        if (!drag.current.moved) return;
        event.stopPropagation();
        event.preventDefault();
        drag.current.moved = false;
    };

    const arrow = (side: "left" | "right") => {
        const enabled = side === "left" ? canScroll.left : canScroll.right;

        return (
            <button
                type="button"
                disabled={!enabled}
                aria-label={side === "left" ? "←" : "→"}
                onClick={() => scrollBy(side === "left" ? -1 : 1)}
                className={cn(
                    "blur-glass absolute top-1/2 z-30 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-full",
                    "border border-surface-border text-text-primary transition-colors enabled:active:bg-surface-overlay enabled:md:hover:bg-surface-overlay",
                    "disabled:invisible",
                    side === "left" ? "left-1" : "right-1",
                )}
            >
                {side === "left" ? <ChevronLeft className="h-4 w-4" /> : <ChevronRight className="h-4 w-4" />}
            </button>
        );
    };

    return (
        <div className="relative w-full min-w-0">
            {arrow("left")}

            <div
                ref={ref}
                onScroll={update}
                onPointerDown={onPointerDown}
                onPointerMove={onPointerMove}
                onPointerUp={stopDrag}
                onPointerLeave={stopDrag}
                onClickCapture={onClickCapture}
                onDragStart={(event) => event.preventDefault()}
                className={cn(
                    "flex w-full cursor-grab select-none gap-2 overflow-x-auto pb-1 active:cursor-grabbing [&_img]:pointer-events-none",
                    className,
                )}
            >
                {children}
            </div>

            {arrow("right")}
        </div>
    );
};
