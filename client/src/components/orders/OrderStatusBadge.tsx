import { Badge, type BadgeTone } from "@/components/ui/Badge";
import { OrderStatuses, type OrderStatus } from "@/types/order";
import { STATUS_LABELS } from "@/utils/orders";

const TONES: Record<OrderStatus, BadgeTone> = {
    [OrderStatuses.Created]: "process",
    [OrderStatuses.StockReserved]: "process",
    [OrderStatuses.PaymentPending]: "warning",
    [OrderStatuses.Paid]: "success",
    [OrderStatuses.Confirmed]: "success",
    [OrderStatuses.Shipped]: "brand",
    [OrderStatuses.Completed]: "success",
    [OrderStatuses.Cancelled]: "neutral",
    [OrderStatuses.PaymentFailed]: "error",
};

export const OrderStatusBadge = ({ status }: { status: OrderStatus }) => (
    <Badge text={STATUS_LABELS[status]} tone={TONES[status]} className="text-xs" />
);
