import { CatalogService } from "@/services/catalog.service";
import type { ICategoryNode, IProductSummary } from "@/types/catalog";
import { getErrorMessage } from "@/utils/handleError";
import { useEffect, useState } from "react";
import { toast } from "react-toastify";

const PRODUCTS_ON_HOME = 12;

interface HomeCatalog {
    storeId: number | null;
    categories: ICategoryNode[];
    products: IProductSummary[];
    total: number;
    inStockTotal: number;
}

const EMPTY: HomeCatalog = { storeId: null, categories: [], products: [], total: 0, inStockTotal: 0 };

/** Всё, что главная показывает о первом сторе: категории, первые товары и два счётчика */
export const useHomeCatalog = () => {
    const [data, setData] = useState<HomeCatalog>(EMPTY);
    const [isLoading, setIsLoading] = useState(true);

    useEffect(() => {
        const load = async () => {
            const [store] = await CatalogService.getStores();
            if (!store) return;

            const [categories, list, inStock] = await Promise.all([
                CatalogService.getCategories(store.id),
                CatalogService.getProducts(store.id, { perPage: PRODUCTS_ON_HOME }),
                CatalogService.getProducts(store.id, { inStock: true, perPage: 1 }),
            ]);

            setData({ storeId: store.id, categories, products: list.data, total: list.total, inStockTotal: inStock.total });
        };

        load()
            .catch((error) => toast.error(getErrorMessage(error, "Failed to load the catalog")))
            .finally(() => setIsLoading(false));
    }, []);

    return { ...data, isLoading };
};
