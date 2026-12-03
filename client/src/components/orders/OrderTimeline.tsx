import { OrderStages, type IOrder, type IOrderHistoryEntry, type OrderStage } from "@/types/order";
import { cn } from "@/utils/cn";
import { DELIVERY_PATH, STAGE_LABELS } from "@/utils/orders";
import { motion } from "framer-motion";
import { Check, House, MapPin, Package, PackageCheck, ShoppingBag, Truck, Wallet, X, type LucideIcon } from "lucide-react";

const ICONS: Record<OrderStage, LucideIcon> = {
    [OrderStages.Placed]: ShoppingBag,
    [OrderStages.Paid]: Wallet,
    [OrderStages.Packing]: Package,
    [OrderStages.Shipped]: PackageCheck,
    [OrderStages.InTransit]: Truck,
    [OrderStages.OutForDelivery]: MapPin,
    [OrderStages.Delivered]: House,
    [OrderStages.Cancelled]: X,
    [OrderStages.PaymentFailed]: X,
};

type StepState = "passed" | "current" | "ahead" | "failed";

interface Step {
    stage: OrderStage;
    state: StepState;
    entry: IOrderHistoryEntry | undefined;
}

const formatMoment = (iso: string): string => new Date(iso).toLocaleString("en-US", { dateStyle: "medium", timeStyle: "short" });

const buildSteps = (order: IOrder): Step[] => {
    const reached = DELIVERY_PATH.indexOf(order.stage);

    if (reached < 0) {
        return order.history.map((entry, index) => ({
            stage: entry.stage,
            state: index === order.history.length - 1 ? "failed" : "passed",
            entry,
        }));
    }

    return DELIVERY_PATH.map((stage, index) => ({
        stage,
        state: index > reached ? "ahead" : index === reached && stage !== OrderStages.Delivered ? "current" : "passed",
        entry: order.history.find((candidate) => candidate.stage === stage),
    }));
};

const MARKERS: Record<StepState, string> = {
    passed: "border-primary bg-primary text-primary-contrast",
    current: "border-primary bg-surface text-primary",
    ahead: "border-surface-border-strong bg-surface text-text-tertiary",
    failed: "border-error bg-error/15 text-error-soft",
};

export const OrderTimeline = ({ order }: { order: IOrder }) => {
    const steps = buildSteps(order);

    return (
        <ol aria-label="Order timeline" className="flex flex-col">
            {steps.map(({ stage, state, entry }, index) => {
                const Icon = state === "passed" ? Check : ICONS[stage];
                const isLast = index === steps.length - 1;

                return (
                    <motion.li
                        key={`${stage}-${index}`}
                        aria-current={state === "current" ? "step" : undefined}
                        className="flex gap-4"
                        initial={{ opacity: 0, x: -10 }}
                        animate={{ opacity: 1, x: 0 }}
                        transition={{ duration: 0.25, delay: index * 0.07 }}
                    >
                        <span className="flex flex-col items-center">
                            <span className={cn("relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full border-2", MARKERS[state])}>
                                {state === "current" && (
                                    <motion.span
                                        aria-hidden
                                        className="absolute inset-0 rounded-full border-2 border-primary motion-reduce:hidden"
                                        animate={{ scale: [1, 1.55], opacity: [0.7, 0] }}
                                        transition={{ duration: 1.8, repeat: Infinity, ease: "easeOut" }}
                                    />
                                )}
                                <Icon aria-hidden className="h-4 w-4" />
                            </span>
                            {!isLast && <span className={cn("w-0.5 flex-1", state === "passed" ? "bg-primary" : "bg-surface-border-strong")} />}
                        </span>
                        <span className={cn("flex min-w-0 flex-col gap-0.5 pt-2", !isLast && "pb-6")}>
                            <span className={cn("text-sm leading-6", state === "ahead" && "text-text-tertiary", state === "failed" && "text-error-soft")}>
                                {STAGE_LABELS[stage]}
                            </span>
                            {entry && <span className="text-xs font-normal text-text-secondary">{formatMoment(entry.occurredAt)}</span>}
                            {entry?.note && <span className="text-sm font-normal break-words text-text-secondary">{entry.note}</span>}
                        </span>
                    </motion.li>
                );
            })}
        </ol>
    );
};
