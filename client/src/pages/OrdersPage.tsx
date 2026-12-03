import { OrderCard } from "@/components/orders/OrderCard";
import { PageContainer } from "@/components/layout/PageContainer";
import { SkeletonLoading } from "@/components/layout/SkeletonLoading";
import { Button } from "@/components/ui/Button";
import { Chip, ChipGroup } from "@/components/ui/Chip";
import { EmptyState } from "@/components/ui/EmptyState";
import { Skeleton } from "@/components/ui/Skeleton";
import { useCanOrder } from "@/hooks/useCanOrder";
import { useOrders } from "@/hooks/useOrders";
import { useStore } from "@/store/root.store";
import { OrderStatuses, type OrderStatus } from "@/types/order";
import { cn } from "@/utils/cn";
import { Receipt } from "lucide-react";
import { motion } from "framer-motion";
import { observer } from "mobx-react-lite";
import { useState } from "react";

const PER_PAGE = 10;
const SKELETON_COUNT = 3;
const STAGGER_LIMIT = 5;
const STAGGER_S = 0.06;

const FILTERS: { label: string; status: OrderStatus | undefined }[] = [
    { label: "All", status: undefined },
    { label: "Awaiting payment", status: OrderStatuses.PaymentPending },
    { label: "Paid", status: OrderStatuses.Confirmed },
    { label: "Shipped", status: OrderStatuses.Shipped },
    { label: "Delivered", status: OrderStatuses.Completed },
    { label: "Cancelled", status: OrderStatuses.Cancelled },
    { label: "Payment failed", status: OrderStatuses.PaymentFailed },
];

export const OrdersPage = observer(() => {
    const { userStore: { user } } = useStore();
    const canOrder = useCanOrder();
    const [status, setStatus] = useState<OrderStatus | undefined>(undefined);
    const [page, setPage] = useState(1);
    const { orders, total, isLoading, isRefreshing } = useOrders({ page, perPage: PER_PAGE, status });
    const totalPages = Math.max(1, Math.ceil(total / PER_PAGE));
    const showCustomer = !!user && user.role !== "CUSTOMER";

    const selectStatus = (next: OrderStatus | undefined) => {
        setStatus(next);
        setPage(1);
    };

    return (
        <PageContainer itemsStart className="mx-auto max-w-3xl gap-5">
            <header className="flex flex-wrap items-end justify-between gap-3">
                <h1 className="text-3xl font-black md:text-4xl">{showCustomer ? "All orders" : "Your orders"}</h1>
                {!isLoading && total > 0 && (
                    <span className="text-sm text-text-secondary tabular-nums">
                        {total} {total === 1 ? "order" : "orders"}
                    </span>
                )}
            </header>

            <ChipGroup className="w-full py-1">
                {FILTERS.map((filter) => (
                    <Chip key={filter.label} text={filter.label} active={status === filter.status} onClick={() => selectStatus(filter.status)} />
                ))}
            </ChipGroup>

            {isLoading ? (
                <SkeletonLoading label="Loading your orders">
                    <ul className="flex flex-col gap-4">
                        {Array.from({ length: SKELETON_COUNT }, (_, index) => (
                            <li key={index}>
                                <Skeleton className="h-64 w-full rounded-2xl" />
                            </li>
                        ))}
                    </ul>
                </SkeletonLoading>
            ) : orders.length === 0 ? (
                <EmptyState
                    icon={Receipt}
                    title={status ? "No orders with this status" : "No orders yet"}
                    description={status ? "Choose another status to see more." : "Orders you place will show up here."}
                    action={canOrder && !status ? <Button text="Open the catalog" routeKey="CATALOG" widthMin /> : undefined}
                />
            ) : (
                <ul className={cn("flex flex-col gap-4 transition-opacity", isRefreshing && "opacity-50")}>
                    {orders.map((order, index) => (
                        <motion.li
                            key={order.id}
                            initial={{ opacity: 0, y: 16 }}
                            animate={{ opacity: 1, y: 0 }}
                            transition={{ duration: 0.3, delay: Math.min(index, STAGGER_LIMIT) * STAGGER_S, ease: "easeOut" }}
                        >
                            <OrderCard order={order} showCustomer={showCustomer} canPay={String(order.userId) === user?.id} />
                        </motion.li>
                    ))}
                </ul>
            )}

            {!isLoading && totalPages > 1 && (
                <div className="flex w-full items-center justify-between gap-2">
                    <Button text="Prev" color="secondary" widthMin disabled={page <= 1} onClick={() => setPage((current) => current - 1)} />
                    <span className="text-xs text-text-secondary">
                        Page {page} / {totalPages}
                    </span>
                    <Button text="Next" color="secondary" widthMin disabled={page >= totalPages} onClick={() => setPage((current) => current + 1)} />
                </div>
            )}
        </PageContainer>
    );
});
