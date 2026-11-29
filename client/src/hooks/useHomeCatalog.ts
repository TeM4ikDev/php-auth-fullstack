import { CatalogService } from "@/services/catalog.service";
import type { ICategoryNode, IProductSummary } from "@/types/catalog";
import { getErrorMessage } from "@/utils/handleError";
import { useEffect, useState } from "react";
import { toast } from "react-toastify";

const PRODUCTS_ON_HOME = 8;

/** Категории и первые товары первого стора для главной страницы */
export const useHomeCatalog = () => {
    const [categories, setCategories] = useState<ICategoryNode[]>([]);
    const [products, setProducts] = useState<IProductSummary[]>([]);
    const [isLoading, setIsLoading] = useState(true);

    useEffect(() => {
        const load = async () => {
            const [store] = await CatalogService.getStores();
            if (!store) return;

            const [tree, list] = await Promise.all([
                CatalogService.getCategories(store.id),
                CatalogService.getProducts(store.id, { perPage: PRODUCTS_ON_HOME }),
            ]);

            setCategories(tree);
            setProducts(list.data);
        };

        load()
            .catch((error) => toast.error(getErrorMessage(error, "Failed to load the catalog")))
            .finally(() => setIsLoading(false));
    }, []);

    return { categories, products, isLoading };
};
