import { ProductCard } from "@/components/catalog/ProductCard";
import { ShelfItem } from "@/components/ui/ShelfItem";
import { Skeleton } from "@/components/ui/Skeleton";
import type { IProductSummary } from "@/types/catalog";
import { cn } from "@/utils/cn";

interface Props {
    items: IProductSummary[];
    isLoading: boolean;
    isRefreshing?: boolean;
    emptyText?: string;
    skeletonCount?: number;
}

const DEFAULT_SKELETON_COUNT = 4;
const GRID = "grid w-full grid-cols-2 md:grid-cols-3 xl:grid-cols-4";

const ProductSkeleton = () => (
    <ShelfItem ticket={<Skeleton className="h-24 w-full rounded-t-none rounded-b-xl" />}>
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
            <div className={GRID}>
                {Array.from({ length: skeletonCount }, (_, index) => <ProductSkeleton key={index} />)}
            </div>
        );
    }

    if (items.length === 0) {
        return <p className="w-full py-10 text-center text-sm font-normal text-text-secondary">{emptyText}</p>;
    }

    return (
        <div className={cn(GRID, "transition-opacity duration-150", isRefreshing && "opacity-50")}>
            {items.map((item) => (
                <ProductCard key={item.id} product={item} />
            ))}
        </div>
    );
};
