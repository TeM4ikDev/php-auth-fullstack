import { AssistantPriceChart } from "@/components/assistant/AssistantPriceChart";
import { ProductImage } from "@/components/catalog/ProductImage";
import type { IAssistantProduct, IPriceTrend } from "@/types/assistant";
import { cn } from "@/utils/cn";
import { formatPrice } from "@/utils/price";
import { motion } from "framer-motion";
import { Minus, TrendingDown, TrendingUp } from "lucide-react";
import { Link } from "react-router-dom";

const STAGGER_S = 0.08;

const Trend = ({ trend, currency }: { trend: IPriceTrend; currency: string }) => {
    const change = trend.changePercent ?? 0;
    const Icon = change < 0 ? TrendingDown : change > 0 ? TrendingUp : Minus;

    return (
        <div className="flex min-w-0 flex-1 flex-col gap-2 text-xs">
            <span
                className={cn(
                    "flex w-fit items-center gap-1.5 rounded-full bg-surface-overlay px-2.5 py-1 tabular-nums",
                    change < 0 && "bg-success/15 text-success-soft",
                    change > 0 && "bg-error/15 text-error-soft"
                )}
            >
                <Icon aria-hidden className="h-3.5 w-3.5" />
                {change > 0 ? "+" : ""}
                {change}% over {trend.days} days
            </span>
            <span className="font-normal tabular-nums text-text-secondary">
                From {formatPrice(trend.startPriceMinor, currency)}, low {formatPrice(trend.minPriceMinor, currency)}, high{" "}
                {formatPrice(trend.maxPriceMinor, currency)}
            </span>
            {trend.points?.length > 0 && <AssistantPriceChart trend={trend} currency={currency} />}
        </div>
    );
};

export const AssistantProductCard = ({ product, index }: { product: IAssistantProduct; index: number }) => (
    <motion.li
        initial={{ opacity: 0, y: -18 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ type: "spring", stiffness: 260, damping: 20, delay: 0.15 + index * STAGGER_S }}
        className={cn(
            "flex min-w-0 flex-col gap-3 rounded-2xl border border-surface-border bg-surface-raised p-3 transition-colors hover:border-primary",
            product.priceTrend && "col-span-full sm:flex-row"
        )}
    >
        <Link to={product.url} className={cn("group flex min-w-0 flex-col gap-2 rounded-xl", product.priceTrend && "sm:w-40 sm:shrink-0")}>
            <span className="block overflow-hidden rounded-xl border-b-4 border-surface-border-strong">
                <ProductImage
                    src={product.image ?? undefined}
                    alt={product.name}
                    sku={String(product.id)}
                    className="aspect-square transition-transform duration-300 group-hover:scale-105"
                />
            </span>
            <span className="line-clamp-2 text-sm leading-5 transition-colors group-hover:text-primary">{product.name}</span>
            <span className="text-lg leading-6 font-black tabular-nums">{formatPrice(product.priceMinor, product.currency)}</span>
            {!product.inStock && <span className="text-xs text-error-soft">Out of stock</span>}
        </Link>
        {product.priceTrend && <Trend trend={product.priceTrend} currency={product.currency} />}
    </motion.li>
);
