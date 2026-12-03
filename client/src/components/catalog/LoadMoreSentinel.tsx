import { useEffect, useRef } from "react";

const PRELOAD_MARGIN = "600px";

export const LoadMoreSentinel = ({ onVisible }: { onVisible: () => void }) => {
    const ref = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const node = ref.current;

        if (!node) return;

        const observer = new IntersectionObserver(
            ([entry]) => {
                if (entry.isIntersecting) onVisible();
            },
            { rootMargin: `0px 0px ${PRELOAD_MARGIN} 0px` }
        );

        observer.observe(node);

        return () => observer.disconnect();
    }, [onVisible]);

    return <div ref={ref} aria-hidden className="h-px w-full" />;
};
