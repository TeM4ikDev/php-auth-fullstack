import { OrderStatuses, type IOrder, type OrderStatus } from "@/types/order";

export const STATUS_LABELS: Record<OrderStatus, string> = {
    [OrderStatuses.Created]: "Reserving items",
    [OrderStatuses.StockReserved]: "Reserving items",
    [OrderStatuses.PaymentPending]: "Awaiting payment",
    [OrderStatuses.Paid]: "Paid",
    [OrderStatuses.Confirmed]: "Paid",
    [OrderStatuses.Shipped]: "Shipped",
    [OrderStatuses.Completed]: "Delivered",
    [OrderStatuses.Cancelled]: "Cancelled",
    [OrderStatuses.PaymentFailed]: "Payment failed",
};

const FAILURE_MESSAGES: Record<string, string> = {
    order_cancelled: "The order was cancelled.",
    insufficient_stock: "Some of the items ran out of stock.",
    reservation_timeout: "The items could not be reserved in time.",
    payment_expired: "The payment time ran out.",
};

const TRANSIENT: OrderStatus[] = [OrderStatuses.Created, OrderStatuses.StockReserved, OrderStatuses.Paid];
const CANCELLABLE: OrderStatus[] = [OrderStatuses.Created, OrderStatuses.StockReserved, OrderStatuses.PaymentPending];
const ABANDONED: OrderStatus[] = [OrderStatuses.Cancelled, OrderStatuses.PaymentFailed];

export const isTransient = (status: OrderStatus): boolean => TRANSIENT.includes(status);

export const isCancellable = (status: OrderStatus): boolean => CANCELLABLE.includes(status);

export const isAbandoned = (status: OrderStatus): boolean => ABANDONED.includes(status);

export const describeFailure = (order: IOrder): string | null => {
    if (!order.failureReason) return null;

    return FAILURE_MESSAGES[order.failureReason] ?? order.failureReason;
};

export const shortOrderId = (id: string): string => id.slice(0, 8);
