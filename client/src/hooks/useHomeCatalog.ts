import { catalogService } from "@/services/catalog.service";
import { searchService } from "@/services/search.service";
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

export const useHomeCatalog = () => {
    const [data, setData] = useState<HomeCatalog>(EMPTY);
    const [isLoading, setIsLoading] = useState(true);

    useEffect(() => {
        const load = async () => {
            const [store] = await catalogService.getStores();
            if (!store) return;

            const [categories, result] = await Promise.all([
                catalogService.getCategories(store.id),
                searchService.search(store.id, { perPage: PRODUCTS_ON_HOME }),
            ]);

            setData({ storeId: store.id, categories, products: result.data, total: result.total, inStockTotal: result.facets.inStock });
        };

        load()
            .catch((error) => toast.error(getErrorMessage(error, "Failed to load the catalog")))
            .finally(() => setIsLoading(false));
    }, []);

    return { ...data, isLoading };
};
