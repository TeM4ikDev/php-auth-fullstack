import { searchService } from "@/services/search.service";
import type { ICatalogFacet, IPriceBounds, IProductSearchFilter, IProductSummary } from "@/types/catalog";
import type { ISearchResult } from "@/types/search";
import { getErrorMessage } from "@/utils/handleError";
import { useEffect, useMemo, useState } from "react";
import { toast } from "react-toastify";

interface Loaded {
    key: string;
    result: ISearchResult | null;
}

const NO_PRODUCTS: IProductSummary[] = [];
const NO_FACETS: ICatalogFacet[] = [];

export const useCatalogSearch = (storeId: number | null, filter: IProductSearchFilter) => {
    const [loaded, setLoaded] = useState<Loaded | null>(null);
    const key = JSON.stringify(filter);

    useEffect(() => {
        if (storeId === null) return;

        let cancelled = false;

        searchService
            .search(storeId, JSON.parse(key) as IProductSearchFilter)
            .then((result) => {
                if (!cancelled) setLoaded({ key, result });
            })
            .catch((error) => {
                if (cancelled) return;
                toast.error(getErrorMessage(error, "Failed to search the catalog"));
                setLoaded({ key, result: null });
            });

        return () => {
            cancelled = true;
        };
    }, [storeId, key]);

    const price = loaded?.result?.facets.price;
    const priceBounds = useMemo<IPriceBounds | null>(
        () => (price ? { lower: Math.floor(price.min / 100), upper: Math.ceil(price.max / 100) } : null),
        [price]
    );

    return {
        products: loaded?.result?.data ?? NO_PRODUCTS,
        total: loaded?.result?.total ?? 0,
        facets: loaded?.result?.facets.attributes ?? NO_FACETS,
        priceBounds,
        isLoading: !loaded,
        isRefreshing: !!loaded && loaded.key !== key,
    };
};
