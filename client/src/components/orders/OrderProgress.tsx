import { OrderStages, type OrderStage } from "@/types/order";
import { cn } from "@/utils/cn";
import { DELIVERY_PATH, STAGE_LABELS } from "@/utils/orders";
import { motion } from "framer-motion";

export const OrderProgress = ({ stage }: { stage: OrderStage }) => {
    const reached = DELIVERY_PATH.indexOf(stage);

    if (reached < 0) return null;

    const isDone = stage === OrderStages.Delivered;
    const next = DELIVERY_PATH[reached + 1];

    return (
        <div className="flex flex-col gap-2">
            <div className="flex items-baseline justify-between gap-3 text-xs">
                <span className={cn("text-sm", isDone && "text-success-soft")}>{STAGE_LABELS[stage]}</span>
                {next && <span className="font-normal text-text-secondary">Next: {STAGE_LABELS[next]}</span>}
            </div>
            <div
                role="progressbar"
                aria-label="Delivery progress"
                aria-valuemin={1}
                aria-valuemax={DELIVERY_PATH.length}
                aria-valuenow={reached + 1}
                aria-valuetext={STAGE_LABELS[stage]}
                className="grid grid-cols-7 gap-1"
            >
                {DELIVERY_PATH.map((step, index) => (
                    <span key={step} className="h-1.5 overflow-hidden rounded-full bg-surface-overlay">
                        {index <= reached && (
                            <motion.span
                                className={cn("block h-full origin-left rounded-full", isDone ? "bg-success" : "bg-primary")}
                                initial={{ scaleX: 0 }}
                                animate={{ scaleX: 1 }}
                                transition={{ duration: 0.25, delay: 0.1 + index * 0.1, ease: "easeOut" }}
                            />
                        )}
                    </span>
                ))}
            </div>
        </div>
    );
};
