import { cn } from "@/utils/cn";
import { motion, useReducedMotion } from "framer-motion";
import { ChevronDown, ChevronRight } from "lucide-react";
import React, { type ReactNode, useCallback, useMemo, useRef, useState } from "react";
import { Button } from "./Button";

export interface BlockProps {
    children?: ReactNode;
    className?: string;
    variant?: 'default' | 'lighter' | 'darker' | 'transparent';
    title?: ReactNode;
    subtitle?: ReactNode;
    icons?: ReactNode[];
    canCollapse?: boolean;
    isCollapsedInitially?: boolean;
    titleCenter?: boolean;
    hugeTitle?: boolean;
    smallTitle?: boolean;
    mediumTitle?: boolean;
    overflowHidden?: boolean;
    appear?: boolean;
    onClick?: () => void;
    disabled?: boolean;
    showChevron?: boolean;
    lite?: boolean;
}

const APPEAR_DURATION = 0.45;

export const Block = React.memo(({
    children,
    className,
    variant = 'default',
    title,
    subtitle,
    icons: Icons,
    canCollapse = false,
    isCollapsedInitially = false,
    titleCenter = false,
    hugeTitle = false,
    smallTitle = false,
    mediumTitle = false,
    overflowHidden = false,
    appear,
    onClick,
    disabled = false,
    showChevron = false,
    lite = false,
}: BlockProps) => {
    const [isCollapsed, setIsCollapsed] = useState(isCollapsedInitially);
    const blockRef = useRef<HTMLDivElement>(null);
    const reduceMotion = useReducedMotion();

    const handleCollapse = useCallback((value: boolean) => setIsCollapsed(value), []);

    const getBackgroundColor = useMemo(() => {
        switch (variant) {
            case 'lighter':
                return 'bg-surface-overlay';
            case 'darker':
                return 'bg-surface-raised';
            case 'transparent':
                return 'bg-transparent border-none !shadow-none !p-0 !rounded-none';
            default:
                return 'bg-surface-overlay';
        }
    }, [variant]);

    return (
        <div
            ref={blockRef}
            className={cn(
                getBackgroundColor,
                `flex ${lite ? 'glass-border-lite' : 'glass-border'} w-full gap-3 p-3 h-min min-h-0 flex-col relative rounded-2xl border border-surface-border `,
                overflowHidden && '!overflow-hidden',
                className,
                onClick && 'cursor-pointer',
                disabled && 'opacity-50 cursor-not-allowed'
            )}
            onClick={onClick}
        >
            {disabled && (
                <motion.div
                    initial={{ opacity: 0 }}
                    animate={{ opacity: 1 }}
                    transition={{ duration: 0.3, ease: "easeIn" }}
                    className="absolute  top-0 left-0 w-full h-full bg-surface-scrim z-20 rounded-xl"
                />
            )}

            {appear && !reduceMotion && (
                <motion.span
                    aria-hidden
                    initial={{ opacity: 1 }}
                    animate={{ opacity: 0 }}
                    transition={{ duration: APPEAR_DURATION, ease: "easeOut" }}
                    className="pointer-events-none absolute inset-0 z-10 rounded-[inherit] bg-surface"
                />
            )}

            {(title || Icons || canCollapse) && (
                <div className={cn("flex flex-col gap-2 w-auto items-center justify-center", canCollapse && 'cursor-pointer !flex-row')}
                    onClick={() => canCollapse && handleCollapse(!isCollapsed)}>
                    <div className="flex flex-col items-start gap-1 w-full h-min">
                        <div className="flex w-full h-auto gap-2">
                            <div className={cn("flex h-full w-full items-center", titleCenter && '!justify-center text-center')}>
                                <div className={cn("flex items-center justify-center", Icons && Icons.length > 0 && 'mr-2')}>
                                    {Icons && Icons.map((Icon, index) => (
                                        <div key={index} className="flex items-center justify-center">{Icon}</div>
                                    ))}
                                </div>
                                {title && (
                                    typeof title === 'string'
                                        ? <h3 className={cn("text-lg items-center h-min font-bold", hugeTitle && '!text-3xl lg:!text-4xl', mediumTitle && '!text-2xl lg:!text-3xl', smallTitle && '!text-sm')}>{title}</h3>
                                        : title
                                )}
                            </div>
                        </div>
                        {subtitle && (
                            <p className={cn("!text-xs font-bold md:text-lg w-full text-text-secondary", titleCenter && '!text-center', smallTitle && '!text-xs')}>{subtitle}</p>
                        )}
                    </div>
                    {canCollapse && (
                        <Button
                            onClick={() => handleCollapse(!isCollapsed)}
                            color="secondary"
                            icon={<ChevronDown className={cn("w-4 h-4", isCollapsed && 'rotate-180')} />}
                            className="glass-border"
                        />
                    )}
                </div>
            )}

            {!isCollapsed && children}

            {showChevron && (
                <span className="flex shrink-0 items-center">
                    <ChevronRight className="h-6 w-6 text-text-primary" />
                </span>
            )}
        </div>
    );
});
