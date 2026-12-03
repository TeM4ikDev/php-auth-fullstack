import { OrderProgress } from "@/components/orders/OrderProgress";
import { OrderStatusBadge } from "@/components/orders/OrderStatusBadge";
import { OrderThumbnails } from "@/components/orders/OrderThumbnails";
import { Button } from "@/components/ui/Button";
import { OrderStatuses, type IOrder } from "@/types/order";
import { RoutesConfig } from "@/types/pagesConfig";
import { describeFailure, isAbandoned, shortOrderId } from "@/utils/orders";
import { formatPrice } from "@/utils/price";
import { ChevronRight, CreditCard } from "lucide-react";
import { Link } from "react-router-dom";

interface Props {
    order: IOrder;
    showCustomer: boolean;
    canPay: boolean;
}

const formatDate = (iso: string): string => new Date(iso).toLocaleDateString("en-US", { day: "numeric", month: "long", year: "numeric" });

const itemsSummary = (order: IOrder): string => {
    const [first, ...rest] = order.items;

    if (!first) return "No items";

    return rest.length === 0 ? first.name : `${first.name} and ${rest.length} more`;
};

export const OrderCard = ({ order, showCustomer, canPay }: Props) => {
    const path = RoutesConfig.ORDER.path.replace(":id", order.id);
    const units = order.items.reduce((sum, item) => sum + item.quantity, 0);

    return (
        <article className="group relative flex flex-col gap-4 overflow-hidden rounded-2xl border border-surface-border bg-surface-raised/80 p-4 backdrop-blur-sm transition-colors hover:border-primary md:p-5">
            <Link to={path} aria-label={`Order ${shortOrderId(order.id)} from ${formatDate(order.createdAt)}`} className="absolute inset-0 rounded-2xl" />

            <header className="flex flex-wrap items-start justify-between gap-3">
                <div className="flex min-w-0 flex-col gap-0.5">
                    <h2 className="text-lg leading-6 font-black">{formatDate(order.createdAt)}</h2>
                    <span className="text-xs font-normal text-text-secondary tabular-nums">
                        Order {shortOrderId(order.id)}
                        {showCustomer && `, ${order.userEmail}`}
                    </span>
                </div>
                <OrderStatusBadge order={order} />
            </header>

            <div className="flex flex-col gap-2">
                <div className="border-b-4 border-surface-border-strong pb-px">
                    <OrderThumbnails order={order} />
                </div>
                <p className="truncate text-sm font-normal text-text-secondary">{itemsSummary(order)}</p>
            </div>

            {isAbandoned(order.status) ? (
                <p className="text-sm font-normal text-text-secondary">{describeFailure(order) ?? "This order was closed."}</p>
            ) : (
                <OrderProgress stage={order.stage} />
            )}

            <footer className="flex flex-wrap items-center justify-between gap-3 border-t border-surface-border pt-4">
                <div className="flex items-baseline gap-2">
                    <span className="text-2xl leading-7 font-black tabular-nums">{formatPrice(order.totalMinor, order.currency)}</span>
                    <span className="text-xs font-normal text-text-secondary">
                        {units} {units === 1 ? "item" : "items"}
                    </span>
                </div>
                {canPay && order.status === OrderStatuses.PaymentPending ? (
                    <span className="relative z-10">
                        <Button
                            text="Pay now"
                            widthMin
                            icon={<CreditCard className="h-4 w-4" />}
                            href={RoutesConfig.ORDER_PAY.path.replace(":id", order.id)}
                        />
                    </span>
                ) : (
                    <span aria-hidden className="flex items-center gap-1 text-sm text-text-secondary transition-colors group-hover:text-primary">
                        Details
                        <ChevronRight className="h-4 w-4 transition-transform group-hover:translate-x-1" />
                    </span>
                )}
            </footer>
        </article>
    );
};
