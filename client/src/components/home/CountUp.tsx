import { animate, useReducedMotion } from "framer-motion";
import { useEffect, useRef } from "react";

const DURATION_S = 1.4;

interface Props {
    value: number;
    minDigits: number;
}

const format = (value: number): string => Math.round(value).toLocaleString("en-US");

export const CountUp = ({ value, minDigits }: Props) => {
    const ref = useRef<HTMLSpanElement>(null);
    const reduced = useReducedMotion();

    useEffect(() => {
        const node = ref.current;

        if (!node) return;

        if (reduced) {
            node.textContent = format(value);

            return;
        }

        const controls = animate(0, value, {
            duration: DURATION_S,
            ease: "easeOut",
            onUpdate: (current) => {
                node.textContent = format(current);
            },
        });

        return () => controls.stop();
    }, [value, reduced]);

    return (
        <span className="inline-block text-right tabular-nums" style={{ minWidth: `${minDigits}ch` }}>
            <span ref={ref} aria-hidden>
                0
            </span>
            <span className="sr-only">{format(value)}</span>
        </span>
    );
};
