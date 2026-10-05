import { ProductCard } from "@/components/catalog/ProductCard";
import { Block } from "@/components/ui/Block";
import { Skeleton } from "@/components/ui/Skeleton";
import type { IProductSummary } from "@/types/catalog";
import { cn } from "@/utils/cn";
import { useRef } from "react";
import { useNavigate } from "react-router-dom";

interface Props {
    items: IProductSummary[];
    isLoading: boolean;
    /** a filter changed and a new page is loading, but the previous items are still shown — dim the grid, don't swap it for a skeleton */
    isRefreshing?: boolean;
    emptyText?: string;
}

const SKELETON_COUNT = 4;

const ProductCardSkeleton = () => (
    <Block>
        <Skeleton className="aspect-square w-full rounded-3xl" />

        <div className="flex flex-col gap-2.5">
            <div className="flex flex-col gap-1.5">
                <Skeleton className="h-3 w-1/2" />
                <Skeleton className="h-3.5 w-4/5" />
            </div>

            <Skeleton className="h-[1.125rem] w-3/4" />
        </div>
    </Block>
);

export const ProductList = ({ items, isLoading, isRefreshing = false, emptyText = "Nothing found" }: Props) => {
    const navigate = useNavigate();

    const appearedRef = useRef(false);
    const appear = !isLoading && !appearedRef.current;
    if (!isLoading) appearedRef.current = true;

    const isEmpty = !items || items.length === 0;

    return (
        <Block variant="transparent" appear={appear}>
            {isLoading ? (
                <div className="grid w-full grid-cols-2 gap-2.5">
                    {Array.from({ length: SKELETON_COUNT }, (_, index) => <ProductCardSkeleton key={index} />)}
                </div>
            ) : (
                <>
                    <div
                        className={cn(
                            "grid w-full grid-cols-2 gap-2.5 transition-opacity duration-150",
                            isRefreshing ? "opacity-50" : "opacity-100",
                            isEmpty && "hidden"
                        )}
                    >
                        {items.map((item) => (
                            <ProductCard key={item.id} product={item} onClick={() => navigate(`/catalog/${item.slug}`)} />
                        ))}
                    </div>

                    <div className={cn(!isEmpty && "hidden")}>
                        <p className="w-full py-10 text-center text-sm text-text-secondary">{emptyText}</p>
                    </div>
                </>
            )}
        </Block>
    );
};
