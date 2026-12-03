import { AddToCartButton } from "@/components/cart/AddToCartButton";
import { FavoriteButton } from "@/components/catalog/FavoriteButton";
import { ProductImage } from "@/components/catalog/ProductImage";
import { ShelfItem } from "@/components/ui/ShelfItem";
import type { IProductSummary } from "@/types/catalog";
import { RoutesConfig } from "@/types/pagesConfig";
import { formatPrice } from "@/utils/price";
import { Star } from "lucide-react";
import { Link } from "react-router-dom";

interface Props {
    product: IProductSummary;
}

export const ProductCard = ({ product }: Props) => {
    const { name, slug, sku, priceMinor, currency, images, attributes } = product;
    const { brand, rating } = attributes;

    return (
        <div className="group relative h-full">
            <Link to={RoutesConfig.PRODUCT.path.replace(":slug", slug)} className="block h-full rounded-xl">
                <ShelfItem
                    ticket={
                        <div className="flex min-h-30 flex-1 flex-col gap-1 rounded-b-xl border border-t-0 border-surface-border bg-surface-raised px-3 py-2.5 md:px-2 lg:px-3 transition-colors group-hover:border-primary group-focus-within:border-primary">
                            <span className="truncate text-xs font-normal text-text-secondary">{typeof brand === "string" ? brand : sku}</span>
                            <span className="line-clamp-2 text-sm leading-5 text-text-primary">{name}</span>
                            <div className="mt-auto flex flex-wrap items-end justify-between gap-x-2 pt-2">
                                <span className="text-xl leading-6 font-black tabular-nums md:text-base lg:text-xl text-text-primary">{formatPrice(priceMinor, currency)}</span>
                                {typeof rating === "number" && (
                                    <span className="flex items-center gap-1 text-xs text-text-secondary" aria-label={`Rating ${rating} out of 5`}>
                                        <Star aria-hidden className="h-3.5 w-3.5 fill-warning text-warning" />
                                        {rating.toFixed(1)}
                                    </span>
                                )}
                            </div>
                        </div>
                    }
                >
                    <ProductImage src={images[0]} alt={name} sku={sku} className="aspect-4/5 rounded-t-xl" />
                </ShelfItem>
            </Link>
            <FavoriteButton product={product} className="absolute top-2 left-3 md:top-3 md:left-5" />
            <AddToCartButton product={product} variant="icon" className="absolute top-2 right-3 md:top-3 md:right-5" />
        </div>
    );
};
