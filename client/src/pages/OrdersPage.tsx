import { OrderThumbnails } from "@/components/orders/OrderThumbnails";
import { OrderStatusBadge } from "@/components/orders/OrderStatusBadge";
import { PageContainer } from "@/components/layout/PageContainer";
import { Button } from "@/components/ui/Button";
import { Chip, ChipGroup } from "@/components/ui/Chip";
import { EmptyState } from "@/components/ui/EmptyState";
import { Skeleton } from "@/components/ui/Skeleton";
import { useCanOrder } from "@/hooks/useCanOrder";
import { useOrders } from "@/hooks/useOrders";
import { useStore } from "@/store/root.store";
import { OrderStatuses, type IOrder, type OrderStatus } from "@/types/order";
import { RoutesConfig } from "@/types/pagesConfig";
import { cn } from "@/utils/cn";
import { shortOrderId } from "@/utils/orders";
import { formatPrice } from "@/utils/price";
import { Receipt } from "lucide-react";
import { observer } from "mobx-react-lite";
import { useState } from "react";
import { Link } from "react-router-dom";

const PER_PAGE = 10;
const SKELETON_COUNT = 5;

const FILTERS: { label: string; status: OrderStatus | undefined }[] = [
    { label: "All", status: undefined },
    { label: "Awaiting payment", status: OrderStatuses.PaymentPending },
    { label: "Paid", status: OrderStatuses.Confirmed },
    { label: "Shipped", status: OrderStatuses.Shipped },
    { label: "Delivered", status: OrderStatuses.Completed },
    { label: "Cancelled", status: OrderStatuses.Cancelled },
    { label: "Payment failed", status: OrderStatuses.PaymentFailed },
];

const formatDate = (iso: string): string =>
    new Date(iso).toLocaleDateString("en-US", { day: "numeric", month: "short", year: "numeric" });

const itemsSummary = (order: IOrder): string => {
    const [first, ...rest] = order.items;

    if (!first) return "No items";

    return rest.length === 0 ? first.name : `${first.name} and ${rest.length} more`;
};

const OrderRow = ({ order, showCustomer }: { order: IOrder; showCustomer: boolean }) => (
    <li>
        <Link
            to={RoutesConfig.ORDER.path.replace(":id", order.id)}
            className="grid gap-x-6 gap-y-2 rounded-2xl border border-surface-border bg-surface-raised p-4 transition-colors hover:border-primary sm:grid-cols-[1fr_auto] sm:items-center"
        >
            <div className="flex min-w-0 flex-col gap-1">
                <span className="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span className="tabular-nums">Order {shortOrderId(order.id)}</span>
                    <OrderStatusBadge status={order.status} />
                </span>
                <span className="truncate text-sm font-normal text-text-secondary">{itemsSummary(order)}</span>
                <span className="text-xs font-normal text-text-secondary">
                    {formatDate(order.createdAt)}
                    {showCustomer && `, ${order.userEmail}`}
                </span>
            </div>
            <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 sm:flex-col sm:flex-nowrap sm:items-end sm:justify-center">
                <OrderThumbnails order={order} />
                <span className="text-xl font-black tabular-nums">{formatPrice(order.totalMinor, order.currency)}</span>
            </div>
        </Link>
    </li>
);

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
        <PageContainer title={showCustomer ? "All orders" : "Your orders"} itemsStart className="mx-auto max-w-3xl gap-5">
            <ChipGroup className="w-full py-1">
                {FILTERS.map((filter) => (
                    <Chip key={filter.label} text={filter.label} active={status === filter.status} onClick={() => selectStatus(filter.status)} />
                ))}
            </ChipGroup>

            {isLoading ? (
                <ul className="flex flex-col gap-3">
                    {Array.from({ length: SKELETON_COUNT }, (_, index) => (
                        <li key={index}>
                            <Skeleton className="h-24 w-full rounded-2xl" />
                        </li>
                    ))}
                </ul>
            ) : orders.length === 0 ? (
                <EmptyState
                    icon={Receipt}
                    title={status ? "No orders with this status" : "No orders yet"}
                    description={status ? "Choose another status to see more." : "Orders you place will show up here."}
                    action={canOrder && !status ? <Button text="Open the catalog" routeKey="CATALOG" widthMin /> : undefined}
                />
            ) : (
                <ul className={cn("flex flex-col gap-3 transition-opacity", isRefreshing && "opacity-50")}>
                    {orders.map((order) => (
                        <OrderRow key={order.id} order={order} showCustomer={showCustomer} />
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
