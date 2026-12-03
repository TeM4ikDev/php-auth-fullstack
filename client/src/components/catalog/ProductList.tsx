import { ProductCard } from "@/components/catalog/ProductCard";
import { SkeletonLoading } from "@/components/layout/SkeletonLoading";
import { ShelfItem } from "@/components/ui/ShelfItem";
import { Skeleton } from "@/components/ui/Skeleton";
import type { IProductSummary } from "@/types/catalog";
import { cn } from "@/utils/cn";
import { motion } from "framer-motion";

interface Props {
    items: IProductSummary[];
    isLoading: boolean;
    isRefreshing?: boolean;
    emptyText?: string;
    skeletonCount?: number;
}

const DEFAULT_SKELETON_COUNT = 4;
const STAGGER_LIMIT = 11;
const STAGGER_S = 0.04;
const GRID = "grid w-full grid-cols-2 md:grid-cols-3 xl:grid-cols-4";

export const ProductSkeleton = () => (
    <ShelfItem ticket={<Skeleton className="h-30 w-full rounded-t-none rounded-b-xl" />}>
        <Skeleton className="aspect-4/5 w-full rounded-t-xl rounded-b-none" />
    </ShelfItem>
);

export const ProductList = ({
    items,
    isLoading,
    isRefreshing = false,
    emptyText = "No products match these filters. Remove a filter to see more.",
    skeletonCount = DEFAULT_SKELETON_COUNT,
}: Props) => {
    if (isLoading) {
        return (
            <SkeletonLoading label="Loading products">
                <div className={GRID}>
                    {Array.from({ length: skeletonCount }, (_, index) => <ProductSkeleton key={index} />)}
                </div>
            </SkeletonLoading>
        );
    }

    if (items.length === 0) {
        return <p className="w-full py-10 text-center text-sm font-normal text-text-secondary">{emptyText}</p>;
    }

    return (
        <div className={cn(GRID, "transition-opacity duration-150", isRefreshing && "opacity-50")}>
            {items.map((item, index) => (
                <motion.div
                    key={item.id}
                    className="min-w-0"
                    initial={{ opacity: 0, y: 16 }}
                    animate={{ opacity: 1, y: 0 }}
                    transition={{ duration: 0.35, ease: "easeOut", delay: Math.min(index, STAGGER_LIMIT) * STAGGER_S }}
                >
                    <ProductCard product={item} />
                </motion.div>
            ))}
        </div>
    );
};
