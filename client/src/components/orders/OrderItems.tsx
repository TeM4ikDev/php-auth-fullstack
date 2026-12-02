import { ProductImage } from "@/components/catalog/ProductImage";
import type { OrderProducts } from "@/hooks/useOrderProducts";
import type { IOrder } from "@/types/order";
import { RoutesConfig } from "@/types/pagesConfig";
import { formatPrice } from "@/utils/price";
import { Link } from "react-router-dom";

interface Props {
    order: IOrder;
    products: OrderProducts;
}

export const OrderItems = ({ order, products }: Props) => (
    <div className="flex w-full flex-col">
        <ul>
            {order.items.map((item) => {
                const product = products[item.productId];
                const href = product ? RoutesConfig.PRODUCT.path.replace(":slug", product.slug) : null;
                const picture = (
                    <ProductImage
                        src={product?.images[0]}
                        alt={item.name}
                        sku={product?.sku ?? String(item.productId)}
                        className="aspect-square rounded-xl"
                    />
                );

                return (
                    <li key={item.productId} className="grid grid-cols-[4rem_1fr_auto] items-center gap-x-4 border-b border-surface-border py-3 text-sm sm:grid-cols-[5rem_1fr_auto]">
                        {href ? (
                            <Link to={href} aria-label={item.name} tabIndex={-1} className="block overflow-hidden rounded-xl">
                                {picture}
                            </Link>
                        ) : (
                            <div className="overflow-hidden rounded-xl">{picture}</div>
                        )}
                        <span className="flex min-w-0 flex-col gap-0.5">
                            {href ? (
                                <Link to={href} className="line-clamp-2 leading-5 hover:underline">
                                    {item.name}
                                </Link>
                            ) : (
                                <span className="line-clamp-2 leading-5">{item.name}</span>
                            )}
                            <span className="text-xs font-normal text-text-secondary tabular-nums">
                                {item.quantity} × {formatPrice(item.priceMinor, order.currency)}
                            </span>
                            {product === null && <span className="text-xs font-normal text-text-secondary">No longer in the catalog</span>}
                        </span>
                        <span className="shrink-0 tabular-nums">{formatPrice(item.priceMinor * item.quantity, order.currency)}</span>
                    </li>
                );
            })}
        </ul>
        <div className="flex items-baseline justify-between gap-4 pt-4">
            <span className="text-sm text-text-secondary">Total</span>
            <span className="text-2xl font-black tabular-nums">{formatPrice(order.totalMinor, order.currency)}</span>
        </div>
    </div>
);
