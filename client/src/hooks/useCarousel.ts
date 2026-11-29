import { useCallback, useEffect, useRef, useState, type MouseEvent, type PointerEvent } from "react";

const DRAG_THRESHOLD = 5;
const FLICK_DISTANCE = DRAG_THRESHOLD * 4;
const FLICK_BIAS = 0.35;
const SNAP_RESTORE_MS = 450;
const RESUME_AFTER_MS = 8000;

const slidePitch = (track: HTMLDivElement): number => {
    const [first, second] = Array.from(track.children) as HTMLElement[];
    return first && second ? second.offsetLeft - first.offsetLeft : track.clientWidth;
};

export const useCarousel = (count: number, intervalMs: number) => {
    const trackRef = useRef<HTMLDivElement>(null);
    const [index, setIndex] = useState(0);
    const pausedUntil = useRef(0);
    const hovered = useRef(false);
    const visible = useRef(true);
    const drag = useRef({ active: false, moved: false, startX: 0, startScroll: 0, lastDelta: 0 });

    const currentIndex = useCallback(
        (track: HTMLDivElement): number => {
            if (track.scrollLeft + track.clientWidth >= track.scrollWidth - 2) return count - 1;
            const pitch = slidePitch(track);
            return pitch > 0 ? Math.round(track.scrollLeft / pitch) : 0;
        },
        [count]
    );

    const scrollTo = useCallback((next: number) => {
        const track = trackRef.current;
        if (track) track.scrollTo({ left: next * slidePitch(track), behavior: "smooth" });
    }, []);

    const hold = useCallback(() => {
        pausedUntil.current = Date.now() + RESUME_AFTER_MS;
    }, []);

    const scrollToSlide = useCallback(
        (next: number) => {
            hold();
            scrollTo(next);
        },
        [hold, scrollTo]
    );

    const step = useCallback(
        (delta: 1 | -1) => {
            const track = trackRef.current;
            if (track && track.clientWidth > 0) scrollToSlide((currentIndex(track) + delta + count) % count);
        },
        [count, currentIndex, scrollToSlide]
    );

    const endDrag = (event: PointerEvent<HTMLDivElement>) => {
        const state = drag.current;
        const track = trackRef.current;
        if (!state.active || !track) return;

        state.active = false;
        if (!state.moved) return;

        if (track.hasPointerCapture(event.pointerId)) track.releasePointerCapture(event.pointerId);
        track.style.cursor = "";

        const bias = state.lastDelta < -FLICK_DISTANCE ? FLICK_BIAS : state.lastDelta > FLICK_DISTANCE ? -FLICK_BIAS : 0;
        scrollTo(Math.min(count - 1, Math.max(0, Math.round(track.scrollLeft / slidePitch(track) + bias))));
        window.setTimeout(() => {
            track.style.scrollSnapType = "";
        }, SNAP_RESTORE_MS);
    };

    const trackHandlers = {
        onScroll: () => {
            const track = trackRef.current;
            if (track && track.clientWidth > 0) setIndex(currentIndex(track));
        },
        onPointerDown: (event: PointerEvent<HTMLDivElement>) => {
            hold();
            const track = trackRef.current;
            if (event.pointerType !== "mouse" || event.button !== 0 || !track || track.scrollWidth <= track.clientWidth) return;
            drag.current = { active: true, moved: false, startX: event.clientX, startScroll: track.scrollLeft, lastDelta: 0 };
        },
        onPointerMove: (event: PointerEvent<HTMLDivElement>) => {
            const state = drag.current;
            const track = trackRef.current;
            if (!state.active || !track) return;

            const delta = event.clientX - state.startX;
            if (!state.moved && Math.abs(delta) < DRAG_THRESHOLD) return;

            if (!state.moved) {
                state.moved = true;
                track.setPointerCapture(event.pointerId);
                track.style.scrollSnapType = "none";
                track.style.cursor = "grabbing";
            }
            state.lastDelta = delta;
            track.scrollLeft = state.startScroll - delta;
        },
        onPointerUp: endDrag,
        onPointerCancel: endDrag,
        onClickCapture: (event: MouseEvent<HTMLDivElement>) => {
            if (!drag.current.moved) return;
            event.stopPropagation();
            event.preventDefault();
            drag.current.moved = false;
        },
        onTouchStart: hold,
        onWheel: hold,
        onMouseEnter: () => {
            hovered.current = true;
        },
        onMouseLeave: () => {
            hovered.current = false;
        },
    };

    useEffect(() => {
        const track = trackRef.current;
        if (!track || typeof IntersectionObserver === "undefined") return;

        const observer = new IntersectionObserver(([entry]) => {
            visible.current = entry.isIntersecting;
        });
        observer.observe(track);
        return () => observer.disconnect();
    }, []);

    useEffect(() => {
        const reduceMotion = window.matchMedia?.("(prefers-reduced-motion: reduce)").matches;
        if (count < 2 || reduceMotion) return;

        const timer = setInterval(() => {
            const track = trackRef.current;
            const idle = Date.now() >= pausedUntil.current && !hovered.current && visible.current && document.visibilityState === "visible";
            if (!idle || !track || track.clientWidth === 0) return;

            const current = currentIndex(track);
            scrollTo(current + 1 >= count ? 0 : current + 1);
        }, intervalMs);

        return () => clearInterval(timer);
    }, [count, currentIndex, intervalMs, scrollTo]);

    return { trackRef, index, step, scrollToSlide, trackHandlers };
};
