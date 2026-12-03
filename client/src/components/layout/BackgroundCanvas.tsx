import { useEffect, useRef } from "react";

const PRIMARY_FALLBACK = "#3b82f6";
const NEUTRAL_RGB = "255 255 255";
const DEFAULT_AREA_PER_DOT = 16000;
const DEFAULT_MIN_DOTS = 14;
const DEFAULT_MAX_DOTS = 48;
const MAX_PIXEL_RATIO = 2;
const POINTER_RADIUS = 150;
const POINTER_PUSH = 0.9;
const SPEED_PX_PER_S = 14;
const ALPHA_SCALE = 0.315;

type Kind = "orb" | "ring" | "dot";

interface Dot {
    x: number;
    y: number;
    radius: number;
    vx: number;
    vy: number;
    alpha: number;
    kind: Kind;
    accent: boolean;
    phase: number;
}

const toRgb = (hex: string): string => {
    const value = hex.trim().replace("#", "");
    const full = value.length === 3 ? value.split("").map((char) => char + char).join("") : value;
    const parsed = Number.parseInt(full, 16);

    if (Number.isNaN(parsed) || full.length !== 6) return toRgb(PRIMARY_FALLBACK);

    return `${(parsed >> 16) & 255} ${(parsed >> 8) & 255} ${parsed & 255}`;
};

const pickKind = (roll: number): Kind => {
    if (roll < 0.4) return "orb";
    if (roll < 0.7) return "ring";

    return "dot";
};

const createDot = (width: number, height: number): Dot => {
    const kind = pickKind(Math.random());
    const radius = kind === "orb" ? 40 + Math.random() * 70 : kind === "ring" ? 14 + Math.random() * 46 : 2 + Math.random() * 5;
    const angle = Math.random() * Math.PI * 2;
    const speed = SPEED_PX_PER_S * (0.4 + Math.random() * 0.9) * (kind === "dot" ? 1.6 : 1);

    return {
        x: Math.random() * width,
        y: Math.random() * height,
        radius,
        vx: Math.cos(angle) * speed,
        vy: Math.sin(angle) * speed,
        alpha: ALPHA_SCALE * (kind === "orb" ? 0.1 + Math.random() * 0.14 : kind === "ring" ? 0.18 + Math.random() * 0.2 : 0.3 + Math.random() * 0.35),
        kind,
        accent: Math.random() < 0.72,
        phase: Math.random() * Math.PI * 2,
    };
};

interface Props {
    areaPerDot?: number;
    minDots?: number;
    maxDots?: number;
}

export const BackgroundCanvas = ({ areaPerDot = DEFAULT_AREA_PER_DOT, minDots = DEFAULT_MIN_DOTS, maxDots = DEFAULT_MAX_DOTS }: Props) => {
    const ref = useRef<HTMLCanvasElement>(null);

    useEffect(() => {
        const canvas = ref.current;
        const context = canvas?.getContext("2d");
        const host = canvas?.parentElement;

        if (!canvas || !context || !host) return;

        const primary = toRgb(getComputedStyle(document.documentElement).getPropertyValue("--color-primary") || PRIMARY_FALLBACK);
        const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        const pointer = { x: -9999, y: -9999 };
        let width = 0;
        let height = 0;
        let dots: Dot[] = [];
        let frame = 0;
        let last = 0;
        let isVisible = true;

        const rgb = (dot: Dot): string => (dot.accent ? primary : NEUTRAL_RGB);

        const draw = () => {
            context.clearRect(0, 0, width, height);

            for (const dot of dots) {
                const color = rgb(dot);

                if (dot.kind === "orb") {
                    const gradient = context.createRadialGradient(dot.x, dot.y, 0, dot.x, dot.y, dot.radius);
                    gradient.addColorStop(0, `rgb(${color} / ${dot.alpha})`);
                    gradient.addColorStop(1, `rgb(${color} / 0)`);
                    context.fillStyle = gradient;
                    context.beginPath();
                    context.arc(dot.x, dot.y, dot.radius, 0, Math.PI * 2);
                    context.fill();
                    continue;
                }

                context.beginPath();
                context.arc(dot.x, dot.y, dot.radius, 0, Math.PI * 2);

                if (dot.kind === "ring") {
                    context.lineWidth = 1.5;
                    context.strokeStyle = `rgb(${color} / ${dot.alpha})`;
                    context.stroke();
                    continue;
                }

                context.fillStyle = `rgb(${color} / ${dot.alpha})`;
                context.fill();
            }
        };

        const step = (seconds: number) => {
            for (const dot of dots) {
                dot.phase += seconds * 0.6;
                dot.x += (dot.vx + Math.cos(dot.phase) * 4) * seconds;
                dot.y += (dot.vy + Math.sin(dot.phase) * 4) * seconds;

                const dx = dot.x - pointer.x;
                const dy = dot.y - pointer.y;
                const distance = Math.hypot(dx, dy);
                const reach = POINTER_RADIUS + dot.radius;

                if (distance > 0 && distance < reach) {
                    const push = (1 - distance / reach) * POINTER_PUSH * seconds * 120;
                    dot.x += (dx / distance) * push;
                    dot.y += (dy / distance) * push;
                }

                const margin = dot.radius;
                if (dot.x < -margin) dot.x = width + margin;
                if (dot.x > width + margin) dot.x = -margin;
                if (dot.y < -margin) dot.y = height + margin;
                if (dot.y > height + margin) dot.y = -margin;
            }
        };

        const tick = (time: number) => {
            const seconds = Math.min((time - last) / 1000, 0.05);
            last = time;
            step(seconds);
            draw();
            frame = requestAnimationFrame(tick);
        };

        const stop = () => {
            cancelAnimationFrame(frame);
            frame = 0;
        };

        const start = () => {
            if (frame || reduced || !isVisible || document.hidden) return;

            last = performance.now();
            frame = requestAnimationFrame(tick);
        };

        const resize = () => {
            const rect = host.getBoundingClientRect();
            const ratio = Math.min(window.devicePixelRatio || 1, MAX_PIXEL_RATIO);
            width = rect.width;
            height = rect.height;
            canvas.width = Math.round(width * ratio);
            canvas.height = Math.round(height * ratio);
            context.setTransform(ratio, 0, 0, ratio, 0, 0);

            const count = Math.min(maxDots, Math.max(minDots, Math.round((width * height) / areaPerDot)));
            dots = dots.length >= count ? dots.slice(0, count) : [...dots, ...Array.from({ length: count - dots.length }, () => createDot(width, height))];
            draw();
        };

        const onPointerMove = (event: PointerEvent) => {
            const rect = canvas.getBoundingClientRect();
            pointer.x = event.clientX - rect.left;
            pointer.y = event.clientY - rect.top;
        };

        const onPointerLeave = () => {
            pointer.x = -9999;
            pointer.y = -9999;
        };

        const onVisibilityChange = () => (document.hidden ? stop() : start());

        const resizeObserver = new ResizeObserver(resize);
        const intersectionObserver = new IntersectionObserver(([entry]) => {
            isVisible = entry.isIntersecting;

            if (isVisible) {
                start();
            } else {
                stop();
            }
        });

        resizeObserver.observe(host);
        intersectionObserver.observe(host);
        window.addEventListener("pointermove", onPointerMove);
        document.documentElement.addEventListener("pointerleave", onPointerLeave);
        document.addEventListener("visibilitychange", onVisibilityChange);
        resize();
        start();

        return () => {
            stop();
            resizeObserver.disconnect();
            intersectionObserver.disconnect();
            window.removeEventListener("pointermove", onPointerMove);
            document.documentElement.removeEventListener("pointerleave", onPointerLeave);
            document.removeEventListener("visibilitychange", onVisibilityChange);
        };
    }, [areaPerDot, minDots, maxDots]);

    return <canvas ref={ref} aria-hidden className="pointer-events-none absolute inset-0 h-full w-full" />;
};
