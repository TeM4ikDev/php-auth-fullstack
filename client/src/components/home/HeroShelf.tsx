import { ProductCard } from "@/components/catalog/ProductCard";
import { ProductList } from "@/components/catalog/ProductList";
import type { IProductSummary } from "@/types/catalog";
import { cn } from "@/utils/cn";
import { motion } from "framer-motion";

const STAGGER_S = 0.12;
const LANDING_S = 0.25;

interface Props {
    products: IProductSummary[];
    isLoading: boolean;
}

/** Первая полка: товары по очереди встают на неё, и ценники качаются от толчка */
export const HeroShelf = ({ products, isLoading }: Props) => {
    if (isLoading || products.length === 0) {
        return <ProductList items={products} isLoading={isLoading} emptyText="The shelves are empty. Add products in the admin panel." />;
    }

    return (
        <div className="grid w-full grid-cols-2 md:grid-cols-4">
            {products.map((product, index) => (
                <motion.div
                    key={product.id}
                    // на телефоне хватает двух рядов по два
                    className={cn("min-w-0", index >= 4 && "hidden")}
                    initial={{ opacity: 0, y: -48 }}
                    animate={{ opacity: 1, y: 0 }}
                    transition={{ type: "spring", stiffness: 260, damping: 18, delay: index * STAGGER_S }}
                >
                    <ProductCard product={product} swingDelay={index * STAGGER_S + LANDING_S} />
                </motion.div>
            ))}
        </div>
    );
};
