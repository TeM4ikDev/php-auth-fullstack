import { CategoryIcon } from "@/components/catalog/CategoryIcon";
import { ProductCard } from "@/components/catalog/ProductCard";
import { ProductList } from "@/components/catalog/ProductList";
import { Chip, ChipGroup } from "@/components/ui/Chip";
import { useCategoryShelf } from "@/hooks/useCategoryShelf";
import type { ICategoryNode } from "@/types/catalog";
import { RoutesConfig } from "@/types/pagesConfig";
import { cn } from "@/utils/cn";
import { AnimatePresence, motion } from "framer-motion";
import { useState } from "react";
import { Link } from "react-router-dom";

interface Props {
    storeId: number;
    categories: ICategoryNode[];
}

export const CategoryShelf = ({ storeId, categories }: Props) => {
    const [selectedId, setSelectedId] = useState(categories[0].id);
    const { products, isLoading, isRefreshing } = useCategoryShelf(storeId, selectedId);
    const selected = categories.find((category) => category.id === selectedId);

    return (
        <section className="flex flex-col gap-5">
            <h2 className="text-2xl md:text-3xl">Look through a category</h2>

            <ChipGroup className="w-full py-1">
                {categories.map((category) => (
                    <Chip
                        key={category.id}
                        text={category.name}
                        image={<CategoryIcon slug={category.slug} />}
                        active={category.id === selectedId}
                        onClick={() => setSelectedId(category.id)}
                    />
                ))}
            </ChipGroup>

            {isLoading ? (
                <ProductList items={[]} isLoading />
            ) : products.length === 0 ? (
                <p className="py-10 text-center text-sm font-normal text-text-secondary">Nothing in this category yet.</p>
            ) : (
                <div className={cn("grid w-full grid-cols-2 md:grid-cols-4 transition-opacity", isRefreshing && "opacity-50")}>
                    <AnimatePresence mode="popLayout" initial={false}>
                        {products.map((product, index) => (
                            <motion.div
                                key={product.id}
                                layout
                                className="min-w-0"
                                initial={{ opacity: 0, x: 40 }}
                                animate={{ opacity: 1, x: 0 }}
                                exit={{ opacity: 0, x: -40 }}
                                transition={{ duration: 0.3, delay: index * 0.05 }}
                            >
                                <ProductCard product={product} />
                            </motion.div>
                        ))}
                    </AnimatePresence>
                </div>
            )}

            {selected && (
                <Link to={`${RoutesConfig.CATALOG.path}?category=${selected.id}`} className="w-fit text-sm text-primary hover:underline">
                    See everything in {selected.name}
                </Link>
            )}
        </section>
    );
};
