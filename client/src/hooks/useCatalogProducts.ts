import { CatalogService } from "@/services/catalog.service";
import type { IProductListFilter, IProductSummary } from "@/types/catalog";
import { getErrorMessage } from "@/utils/handleError";
import { useEffect, useState } from "react";
import { toast } from "react-toastify";

interface Loaded {
    key: string;
    products: IProductSummary[];
    total: number;
}

/** Страница товаров по фильтру. Пока грузится новая, остаётся прежняя; устаревшие ответы отбрасываются */
export const useCatalogProducts = (storeId: number | null, filter: IProductListFilter) => {
    const [loaded, setLoaded] = useState<Loaded | null>(null);
    const key = JSON.stringify(filter);

    useEffect(() => {
        if (storeId === null) return;

        let cancelled = false;

        CatalogService.getProducts(storeId, JSON.parse(key) as IProductListFilter)
            .then(({ data, total }) => {
                if (!cancelled) setLoaded({ key, products: data, total });
            })
            .catch((error) => {
                if (cancelled) return;
                toast.error(getErrorMessage(error, "Failed to load products"));
                setLoaded({ key, products: [], total: 0 });
            });

        return () => {
            cancelled = true;
        };
    }, [storeId, key]);

    return {
        products: loaded?.products ?? [],
        total: loaded?.total ?? 0,
        isLoading: !loaded,
        isRefreshing: !!loaded && loaded.key !== key,
    };
};
