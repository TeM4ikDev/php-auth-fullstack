import { ProductImage } from "@/components/catalog/ProductImage";
import { QuantityStepper } from "@/components/cart/QuantityStepper";
import { MAX_QUANTITY } from "@/store/cart.store";
import type { ICartItem } from "@/types/cart";
import { RoutesConfig } from "@/types/pagesConfig";
import { formatPrice } from "@/utils/price";
import { Trash2 } from "lucide-react";
import { Link } from "react-router-dom";

interface Props {
    item: ICartItem;
    onQuantityChange: (quantity: number) => void;
    onRemove: () => void;
}

export const CartRow = ({ item, onQuantityChange, onRemove }: Props) => (
    <li className="grid grid-cols-[5rem_1fr] gap-x-4 gap-y-3 border-b border-surface-border py-4 sm:grid-cols-[6rem_1fr_auto] sm:items-center">
        <Link to={RoutesConfig.PRODUCT.path.replace(":slug", item.slug)} className="block overflow-hidden rounded-xl">
            <ProductImage src={item.image ?? undefined} alt={item.name} sku={String(item.productId)} className="aspect-square rounded-xl" />
        </Link>

        <div className="flex min-w-0 flex-col gap-1">
            <Link to={RoutesConfig.PRODUCT.path.replace(":slug", item.slug)} className="line-clamp-2 text-sm leading-5 hover:underline">
                {item.name}
            </Link>
            <span className="text-xs font-normal text-text-secondary tabular-nums">{formatPrice(item.priceMinor, item.currency)} each</span>
        </div>

        <div className="col-span-2 flex items-center justify-between gap-3 sm:col-span-1 sm:justify-end sm:gap-5">
            <QuantityStepper value={item.quantity} max={MAX_QUANTITY} onChange={onQuantityChange} />
            <span className="min-w-20 text-right text-base tabular-nums">{formatPrice(item.priceMinor * item.quantity, item.currency)}</span>
            <button
                type="button"
                onClick={onRemove}
                aria-label={`Remove ${item.name} from the cart`}
                className="flex h-9 w-9 items-center justify-center rounded-xl text-text-secondary transition-colors hover:bg-surface-overlay hover:text-error-soft"
            >
                <Trash2 aria-hidden className="h-4 w-4" />
            </button>
        </div>
    </li>
);
