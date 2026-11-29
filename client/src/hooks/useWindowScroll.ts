import { useEffect, useRef, useState } from "react";
import { useLocation, useNavigationType } from "react-router-dom";

const SCROLL_TOP_THRESHOLD = 400;

/** Скролл страницы: новая страница открывается сверху, "назад" возвращает на прежнее место */
export const useWindowScroll = () => {
    const [showScrollTop, setShowScrollTop] = useState(false);
    const positions = useRef(new Map<string, number>());
    const { key } = useLocation();
    const navigationType = useNavigationType();
    const currentKey = useRef(key);

    useEffect(() => {
        currentKey.current = key;
        const top = navigationType === "POP" ? (positions.current.get(key) ?? 0) : 0;
        const frame = requestAnimationFrame(() => window.scrollTo({ top }));

        return () => cancelAnimationFrame(frame);
    }, [key, navigationType]);

    useEffect(() => {
        const handleScroll = () => {
            setShowScrollTop(window.scrollY > SCROLL_TOP_THRESHOLD);
            positions.current.set(currentKey.current, window.scrollY);
        };

        window.addEventListener("scroll", handleScroll, { passive: true });
        return () => window.removeEventListener("scroll", handleScroll);
    }, []);

    const scrollToTop = () => window.scrollTo({ top: 0, behavior: "smooth" });

    return { showScrollTop, scrollToTop };
};
