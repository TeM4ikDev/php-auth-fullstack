export const OrderStages = {
  Placed: "placed",
  Paid: "paid",
  Packing: "packing",
  Shipped: "shipped",
  InTransit: "in_transit",
  OutForDelivery: "out_for_delivery",
  Delivered: "delivered",
  Cancelled: "cancelled",
  PaymentFailed: "payment_failed",
} as const;

export type OrderStage = (typeof OrderStages)[keyof typeof OrderStages];

export const STAGE_LABELS: Record<OrderStage, string> = {
  [OrderStages.Placed]: "Placed",
  [OrderStages.Paid]: "Paid",
  [OrderStages.Packing]: "Packing",
  [OrderStages.Shipped]: "Shipped",
  [OrderStages.InTransit]: "In transit",
  [OrderStages.OutForDelivery]: "Out for delivery",
  [OrderStages.Delivered]: "Delivered",
  [OrderStages.Cancelled]: "Cancelled",
  [OrderStages.PaymentFailed]: "Payment failed",
};

export const STAGE_COLORS: Record<OrderStage, string> = {
  [OrderStages.Placed]: "gold",
  [OrderStages.Paid]: "cyan",
  [OrderStages.Packing]: "geekblue",
  [OrderStages.Shipped]: "blue",
  [OrderStages.InTransit]: "blue",
  [OrderStages.OutForDelivery]: "purple",
  [OrderStages.Delivered]: "green",
  [OrderStages.Cancelled]: "default",
  [OrderStages.PaymentFailed]: "red",
};

export const DELIVERY_PATH: OrderStage[] = [
  OrderStages.Placed,
  OrderStages.Paid,
  OrderStages.Packing,
  OrderStages.Shipped,
  OrderStages.InTransit,
  OrderStages.OutForDelivery,
  OrderStages.Delivered,
];

export const OrderStatusFilters: { label: string; value: string }[] = [
  { label: "All", value: "all" },
  { label: "Awaiting payment", value: "payment_pending" },
  { label: "Paid", value: "confirmed" },
  { label: "Shipped", value: "shipped" },
  { label: "Delivered", value: "completed" },
  { label: "Cancelled", value: "cancelled" },
  { label: "Payment failed", value: "payment_failed" },
];

export interface IOrderItem {
  productId: number;
  name: string;
  priceMinor: number;
  quantity: number;
}

export interface IOrderHistoryEntry {
  stage: OrderStage;
  note: string | null;
  occurredAt: string;
}

export interface IOrder {
  id: string;
  userId: number;
  userEmail: string;
  storeId: number;
  status: string;
  totalMinor: number;
  currency: string;
  items: IOrderItem[];
  failureReason: string | null;
  createdAt: string;
  stage: OrderStage;
  nextStage: OrderStage | null;
  trackingNumber: string | null;
  history: IOrderHistoryEntry[];
}

export interface IDeliveryAdvance {
  stage: OrderStage;
  note?: string;
  trackingNumber?: string;
}
