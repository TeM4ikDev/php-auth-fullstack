import { useEffect, useRef } from "react";

const DRAG_THRESHOLD = 5;

export function useDragScroll<T extends HTMLElement>() {
    const ref = useRef<T>(null);

    useEffect(() => {
        const el = ref.current;
        if (!el) return;

        let pointerId: number | null = null;
        let startX = 0;
        let startScrollLeft = 0;
        let dragged = false;

        const stopDragging = () => {
            el.style.cursor = "";
            el.style.userSelect = "";
        };

        const onPointerDown = (event: PointerEvent) => {
            if (event.pointerType !== "mouse" || event.button !== 0) return;
            if (el.scrollWidth <= el.clientWidth) return;

            pointerId = event.pointerId;
            startX = event.clientX;
            startScrollLeft = el.scrollLeft;
            dragged = false;
        };

        const onPointerMove = (event: PointerEvent) => {
            if (pointerId !== event.pointerId) return;

            const delta = event.clientX - startX;
            if (!dragged && Math.abs(delta) < DRAG_THRESHOLD) return;

            if (!dragged) {
                dragged = true;
                el.setPointerCapture(event.pointerId);
                el.style.cursor = "grabbing";
                el.style.userSelect = "none";
            }

            event.preventDefault();
            el.scrollLeft = startScrollLeft - delta;
        };

        const onPointerUp = (event: PointerEvent) => {
            if (pointerId !== event.pointerId) return;
            if (dragged && el.hasPointerCapture(event.pointerId)) el.releasePointerCapture(event.pointerId);
            pointerId = null;
            stopDragging();
        };

        const onClick = (event: MouseEvent) => {
            if (!dragged) return;
            event.stopPropagation();
            event.preventDefault();
            dragged = false;
        };

        const onDragStart = (event: DragEvent) => event.preventDefault();

        el.addEventListener("pointerdown", onPointerDown);
        el.addEventListener("pointermove", onPointerMove);
        el.addEventListener("pointerup", onPointerUp);
        el.addEventListener("pointercancel", onPointerUp);
        el.addEventListener("click", onClick, true);
        el.addEventListener("dragstart", onDragStart);

        return () => {
            el.removeEventListener("pointerdown", onPointerDown);
            el.removeEventListener("pointermove", onPointerMove);
            el.removeEventListener("pointerup", onPointerUp);
            el.removeEventListener("pointercancel", onPointerUp);
            el.removeEventListener("click", onClick, true);
            el.removeEventListener("dragstart", onDragStart);
            stopDragging();
        };
    }, []);

    return ref;
}
