export const OrderStatuses = {
    Created: "created",
    StockReserved: "stock_reserved",
    PaymentPending: "payment_pending",
    Paid: "paid",
    Confirmed: "confirmed",
    Shipped: "shipped",
    Completed: "completed",
    Cancelled: "cancelled",
    PaymentFailed: "payment_failed",
} as const;

export type OrderStatus = (typeof OrderStatuses)[keyof typeof OrderStatuses];

export interface IOrderItem {
    productId: number;
    name: string;
    priceMinor: number;
    quantity: number;
}

export interface IOrder {
    id: string;
    userId: number;
    userEmail: string;
    storeId: number;
    status: OrderStatus;
    totalMinor: number;
    currency: string;
    items: IOrderItem[];
    clientSecret: string | null;
    paymentExpiresAt: string | null;
    failureReason: string | null;
    createdAt: string;
}

export interface IOrderList {
    data: IOrder[];
    total: number;
}

export interface ICreateOrderPayload {
    items: { productId: number; quantity: number }[];
}

export interface IOrderListFilter {
    page?: number;
    perPage?: number;
    status?: OrderStatus;
}
