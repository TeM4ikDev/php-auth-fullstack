import { cn } from "@/utils/cn";
import { useRef, type ReactNode } from "react";

export interface SwipeAction {
    key: string;
    label: string;
    icon: ReactNode;
    onClick: () => void;
    danger?: boolean;
}

interface Props {
    actions: SwipeAction[];
    children: ReactNode;
}

export const SwipeActions = ({ actions, children }: Props) => {
    const ref = useRef<HTMLDivElement>(null);

    const run = (action: SwipeAction) => {
        ref.current?.scrollTo({ left: 0, behavior: "smooth" });
        action.onClick();
    };

    return (
        <div ref={ref} className="flex w-full shrink-0 snap-x snap-mandatory overflow-x-auto scrollbar-hide">
            <div className="w-full shrink-0 snap-start">{children}</div>
            <div className="flex shrink-0 snap-end items-stretch gap-1.5 pl-1.5">
                {actions.map((action) => (
                    <button
                        key={action.key}
                        type="button"
                        onClick={() => run(action)}
                        className={cn(
                            "flex w-16 flex-col items-center justify-center gap-1 rounded-2xl text-xs font-bold transition-opacity active:opacity-70",
                            action.danger ? "bg-error/15 text-error-soft" : "bg-surface-overlay text-text-primary"
                        )}
                    >
                        {action.icon}
                        {action.label}
                    </button>
                ))}
            </div>
        </div>
    );
};
