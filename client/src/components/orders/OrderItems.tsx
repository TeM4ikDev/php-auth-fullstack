import type { IOrder } from "@/types/order";
import { formatPrice } from "@/utils/price";

export const OrderItems = ({ order }: { order: IOrder }) => (
    <div className="flex w-full flex-col">
        <ul>
            {order.items.map((item) => (
                <li key={item.productId} className="flex items-baseline justify-between gap-4 border-b border-surface-border py-3 text-sm">
                    <span className="min-w-0">
                        <span className="line-clamp-2 leading-5">{item.name}</span>
                        <span className="text-xs font-normal text-text-secondary tabular-nums">
                            {item.quantity} × {formatPrice(item.priceMinor, order.currency)}
                        </span>
                    </span>
                    <span className="shrink-0 tabular-nums">{formatPrice(item.priceMinor * item.quantity, order.currency)}</span>
                </li>
            ))}
        </ul>
        <div className="flex items-baseline justify-between gap-4 pt-4">
            <span className="text-sm text-text-secondary">Total</span>
            <span className="text-2xl font-black tabular-nums">{formatPrice(order.totalMinor, order.currency)}</span>
        </div>
    </div>
);
