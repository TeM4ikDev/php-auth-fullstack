import { ProductImage } from "@/components/catalog/ProductImage";
import { ShelfItem } from "@/components/ui/ShelfItem";
import type { IProductSummary } from "@/types/catalog";
import { RoutesConfig } from "@/types/pagesConfig";
import { cn } from "@/utils/cn";
import { formatPrice } from "@/utils/price";
import { Link } from "react-router-dom";

interface Props {
    product: IProductSummary;
    /** секунды до того, как ценник качнётся при появлении; без значения качается только под курсором */
    swingDelay?: number;
}

export const ProductCard = ({ product, swingDelay }: Props) => {
    const { name, slug, sku, priceMinor, currency, images } = product;

    return (
        <Link to={RoutesConfig.PRODUCT.path.replace(":slug", slug)} className="group block h-full rounded-xl">
            <ShelfItem
                ticket={
                    <div
                        className={cn(
                            "flex flex-1 origin-top flex-col gap-1 rounded-b-xl bg-paper px-3 py-2.5 text-ink motion-reduce:animate-none",
                            swingDelay === undefined ? "group-hover:animate-swing" : "animate-swing"
                        )}
                        style={swingDelay === undefined ? undefined : { animationDelay: `${swingDelay}s` }}
                    >
                        <span className="line-clamp-2 text-sm leading-5 group-hover:underline">{name}</span>
                        <span className="text-xs font-normal text-ink/60">{sku}</span>
                        <span className="mt-auto pt-1 text-xl leading-6 font-black tabular-nums">{formatPrice(priceMinor, currency)}</span>
                    </div>
                }
            >
                <ProductImage src={images[0]} alt={name} sku={sku} className="aspect-4/5 rounded-t-xl" />
            </ShelfItem>
        </Link>
    );
};
