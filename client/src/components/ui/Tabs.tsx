import { useDragScroll } from "@/hooks/useDragScroll";
import { cn } from "@/utils/cn";
import { motion, useReducedMotion } from "framer-motion";
import React, { Fragment, type ReactNode, useEffect, useId, useRef } from "react";

export interface TabItem {
    label: ReactNode;
    value: string | number;
}

export interface TabsProps {
    tabs: TabItem[];
    activeTab: string | number;
    onChange: (value: string | number) => void;
    className?: string;
    variant?: "equal" | "scroll";
    gridCols?: number;
}

const INDICATOR_TRANSITION = { duration: 0.28, ease: [0.22, 1, 0.36, 1] } as const;

export const Tabs: React.FC<TabsProps> = ({ tabs, activeTab, onChange, className, variant = "equal" }) => {
    const activeTabRef = useRef<HTMLButtonElement>(null);
    const scrollRef = useDragScroll<HTMLDivElement>();
    const reduceMotion = useReducedMotion();
    const indicatorId = useId();

    useEffect(() => {
        if (variant === "scroll" && activeTabRef.current && scrollRef.current) {
            const container = scrollRef.current;
            const target = activeTabRef.current;
            const targetCenter = target.offsetLeft + target.offsetWidth / 2;
            const nextScrollLeft = Math.max(0, targetCenter - container.clientWidth / 2);
            container.scrollTo({ left: nextScrollLeft, behavior: "smooth" });
        }
    }, [activeTab, variant, scrollRef]);

    return (
        <div
            ref={scrollRef}
            className={cn(
                "flex min-h-max w-full items-center overflow-hidden rounded-[28px] bg-surface-overlay p-[2px]",
                variant === "scroll" && "overflow-x-auto scrollbar-hide",
                className
            )}
        >
            {tabs.map((tab, index) => {
                const isActive = activeTab === tab.value;
                const nextToActive = isActive || activeTab === tabs[index - 1]?.value;

                return (
                    <Fragment key={tab.value}>
                        {index > 0 && (
                            <span
                                aria-hidden
                                className={cn(
                                    "h-3 w-px shrink-0 rounded-[0.5px] bg-surface-border-strong transition-opacity",
                                    nextToActive && "opacity-0"
                                )}
                            />
                        )}
                        <button
                            type="button"
                            ref={isActive ? activeTabRef : null}
                            onClick={() => onChange(tab.value)}
                            className={cn(
                                "relative rounded-full p-2 text-center text-xs font-bold leading-4 transition-colors",
                                variant === "equal" ? "min-w-0 flex-1" : "shrink-0 grow px-4",
                                isActive ? "text-primary-contrast" : "text-text-secondary"
                            )}
                        >
                            {isActive && (
                                <motion.span
                                    aria-hidden
                                    layoutId={indicatorId}
                                    transition={reduceMotion ? { duration: 0 } : INDICATOR_TRANSITION}
                                    className="absolute inset-0 rounded-full bg-primary "
                                />
                            )}

                            <span className="relative block truncate">{tab.label}</span>
                        </button>
                    </Fragment>
                );
            })}
        </div>
    );
};
