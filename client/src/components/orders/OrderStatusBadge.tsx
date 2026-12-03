import { Badge, type BadgeTone } from "@/components/ui/Badge";
import { OrderStages, OrderStatuses, type IOrder, type OrderStage } from "@/types/order";
import { STAGE_LABELS, STATUS_LABELS } from "@/utils/orders";

const TONES: Record<OrderStage, BadgeTone> = {
    [OrderStages.Placed]: "warning",
    [OrderStages.Paid]: "success",
    [OrderStages.Packing]: "brand",
    [OrderStages.Shipped]: "brand",
    [OrderStages.InTransit]: "brand",
    [OrderStages.OutForDelivery]: "brand",
    [OrderStages.Delivered]: "success",
    [OrderStages.Cancelled]: "neutral",
    [OrderStages.PaymentFailed]: "error",
};

export const OrderStatusBadge = ({ order }: { order: IOrder }) => {
    const isPlaced = order.stage === OrderStages.Placed;
    const isReserving = isPlaced && order.status !== OrderStatuses.PaymentPending;

    return (
        <Badge
            text={isPlaced ? STATUS_LABELS[order.status] : STAGE_LABELS[order.stage]}
            tone={isReserving ? "process" : TONES[order.stage]}
            className="text-xs"
        />
    );
};
