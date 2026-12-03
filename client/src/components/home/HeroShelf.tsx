import { ProductCard } from "@/components/catalog/ProductCard";
import { ProductSkeleton } from "@/components/catalog/ProductList";
import { SkeletonLoading } from "@/components/layout/SkeletonLoading";
import type { IProductSummary } from "@/types/catalog";
import { cn } from "@/utils/cn";
import { motion } from "framer-motion";

const STAGGER_S = 0.12;
const SKELETON_COUNT = 3;

interface Props {
    products: IProductSummary[];
    isLoading: boolean;
}

export const HeroShelf = ({ products, isLoading }: Props) => {
    if (isLoading) {
        return (
            <SkeletonLoading label="Loading products">
                <div className="grid w-full grid-cols-2 gap-2 md:gap-3 lg:grid-cols-3">
                    {Array.from({ length: SKELETON_COUNT }, (_, index) => (
                        <div key={index} className={cn("min-w-0", index === 1 && "lg:mt-10", index === 2 && "hidden lg:block")}>
                            <ProductSkeleton />
                        </div>
                    ))}
                </div>
            </SkeletonLoading>
        );
    }

    if (products.length === 0) {
        return <p className="w-full py-10 text-center text-sm font-normal text-text-secondary">The shelves are empty. Add products in the admin panel.</p>;
    }

    return (
        <div className="grid w-full grid-cols-2 gap-2 md:gap-3 lg:grid-cols-3">
            {products.map((product, index) => (
                <motion.div
                    key={product.id}
                    className={cn("min-w-0", index === 1 && "lg:mt-10", index === 2 && "hidden lg:block")}
                    initial={{ opacity: 0, y: -48 }}
                    animate={{ opacity: 1, y: 0 }}
                    transition={{ type: "spring", stiffness: 260, damping: 18, delay: index * STAGGER_S }}
                >
                    <ProductCard product={product} />
                </motion.div>
            ))}
        </div>
    );
};
