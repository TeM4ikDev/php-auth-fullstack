import { useOrderProducts } from "@/hooks/useOrderProducts";
import type { IOrder } from "@/types/order";
import { Package } from "lucide-react";

const VISIBLE = 4;

export const OrderThumbnails = ({ order }: { order: IOrder }) => {
    const visible = order.items.slice(0, VISIBLE);
    const hidden = order.items.length - visible.length;
    const products = useOrderProducts(order.storeId, visible.map((item) => item.productId));

    return (
        <span className="flex items-center gap-2" aria-hidden>
            {visible.map((item) => {
                const image = products[item.productId]?.images[0];

                return (
                    <span key={item.productId} className="bg-spotlight flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-surface-border">
                        {image ? (
                            <img src={image} alt="" loading="lazy" className="h-full w-full object-contain p-1" />
                        ) : (
                            <Package className="h-5 w-5 text-surface-border-strong" />
                        )}
                    </span>
                );
            })}
            {hidden > 0 && <span className="text-xs font-normal text-text-secondary tabular-nums">+{hidden}</span>}
        </span>
    );
};
