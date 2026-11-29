import { animate, useInView, useReducedMotion } from "framer-motion";
import { useEffect, useRef } from "react";

const CountUp = ({ value }: { value: number }) => {
    const ref = useRef<HTMLSpanElement>(null);
    const isInView = useInView(ref, { once: true });
    const reduceMotion = useReducedMotion();

    useEffect(() => {
        const element = ref.current;
        if (!element || !isInView) return;

        if (reduceMotion) {
            element.textContent = String(value);
            return;
        }

        const controls = animate(0, value, {
            duration: 1.2,
            ease: "easeOut",
            onUpdate: (current) => {
                element.textContent = String(Math.round(current));
            },
        });

        return () => controls.stop();
    }, [isInView, reduceMotion, value]);

    return <span ref={ref} className="tabular-nums">0</span>;
};

interface Props {
    total: number;
    inStock: number;
    categories: number;
}

/** Состояние каталога одной фразой, цифры досчитываются, когда до них долистали */
export const CatalogNumbers = ({ total, inStock, categories }: Props) => (
    <section className="py-4">
        <p className="max-w-3xl text-3xl leading-tight font-black text-balance md:text-5xl">
            Right now there are <CountUp value={total} /> products in <CountUp value={categories} /> categories, and{" "}
            <CountUp value={inStock} /> of them are in stock.
        </p>
    </section>
);
