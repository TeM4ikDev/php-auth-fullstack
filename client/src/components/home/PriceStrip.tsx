import type { IProductSummary } from "@/types/catalog";
import { RoutesConfig } from "@/types/pagesConfig";
import { formatPrice } from "@/utils/price";
import { Link } from "react-router-dom";

/** Бегущая лента ценников. Останавливается под курсором и при фокусе с клавиатуры */
export const PriceStrip = ({ products }: { products: IProductSummary[] }) => (
    <div className="group w-full overflow-hidden border-y border-surface-border py-3">
        <div className="flex w-max animate-marquee group-focus-within:[animation-play-state:paused] group-hover:[animation-play-state:paused] motion-reduce:animate-none">
            {/* вторая копия нужна только для бесшовного круга — скринридер и клавиатура её не видят */}
            {[false, true].map((isCopy) => (
                <ul key={String(isCopy)} aria-hidden={isCopy} className="flex shrink-0 gap-3 pr-3">
                    {products.map((product) => (
                        <li key={product.id}>
                            <Link
                                to={RoutesConfig.PRODUCT.path.replace(":slug", product.slug)}
                                tabIndex={isCopy ? -1 : undefined}
                                className="flex items-baseline gap-3 rounded-lg border border-surface-border bg-surface-raised px-4 py-2 whitespace-nowrap text-text-primary hover:border-primary"
                            >
                                <span className="text-sm">{product.name}</span>
                                <span className="text-base font-black tabular-nums">{formatPrice(product.priceMinor, product.currency)}</span>
                            </Link>
                        </li>
                    ))}
                </ul>
            ))}
        </div>
    </div>
);
