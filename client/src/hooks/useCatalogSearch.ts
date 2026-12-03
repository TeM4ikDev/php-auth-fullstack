import { searchService } from "@/services/search.service";
import type { ICatalogFacet, IPriceBounds, IProductSearchFilter, IProductSummary } from "@/types/catalog";
import type { ISearchFacets } from "@/types/search";
import { getErrorMessage } from "@/utils/handleError";
import { useCallback, useEffect, useMemo, useState } from "react";
import { toast } from "react-toastify";

interface Loaded {
    key: string;
    page: number;
    products: IProductSummary[];
    total: number;
    facets: ISearchFacets | null;
}

interface Request {
    key: string;
    page: number;
    attempt: number;
}

const FIRST_PAGE = 1;
const NO_PRODUCTS: IProductSummary[] = [];
const NO_FACETS: ICatalogFacet[] = [];

const append = (known: IProductSummary[], next: IProductSummary[]): IProductSummary[] => {
    const ids = new Set(known.map((product) => product.id));

    return [...known, ...next.filter((product) => !ids.has(product.id))];
};

export const useCatalogSearch = (storeId: number | null, filter: Omit<IProductSearchFilter, "page">) => {
    const key = JSON.stringify(filter);
    const [request, setRequest] = useState<Request>({ key, page: FIRST_PAGE, attempt: 0 });
    const [loaded, setLoaded] = useState<Loaded | null>(null);
    const [failedAt, setFailedAt] = useState<string | null>(null);

    if (request.key !== key) {
        setRequest({ key, page: FIRST_PAGE, attempt: 0 });
        setFailedAt(null);
    }

    const page = request.key === key ? request.page : FIRST_PAGE;
    const attempt = request.key === key ? request.attempt : 0;
    const requestId = `${key}:${page}:${attempt}`;

    useEffect(() => {
        if (storeId === null) return;

        let cancelled = false;

        searchService
            .search(storeId, { ...(JSON.parse(key) as IProductSearchFilter), page })
            .then((result) => {
                if (cancelled) return;

                setFailedAt(null);
                setLoaded((previous) => {
                    const isNextPage = page > FIRST_PAGE && previous?.key === key;

                    return {
                        key,
                        page,
                        products: isNextPage ? append(previous.products, result.data) : result.data,
                        total: result.data.length === 0 && isNextPage ? previous.products.length : result.total,
                        facets: isNextPage ? previous.facets : result.facets,
                    };
                });
            })
            .catch((error) => {
                if (cancelled) return;

                toast.error(getErrorMessage(error, "Failed to search the catalog"));
                setFailedAt(requestId);

                if (page === FIRST_PAGE) {
                    setLoaded({ key, page, products: NO_PRODUCTS, total: 0, facets: null });
                }
            });

        return () => {
            cancelled = true;
        };
    }, [storeId, key, page, requestId]);

    const isCurrent = loaded?.key === key;
    const hasFailed = failedAt === requestId;
    const hasMore = isCurrent && loaded.products.length < loaded.total;
    const isLoadingMore = hasMore && page > loaded.page && !hasFailed;
    const canLoadMore = hasMore && page === loaded.page;

    const loadMore = useCallback(() => {
        if (canLoadMore) setRequest({ key, page: page + 1, attempt: 0 });
    }, [canLoadMore, key, page]);

    const retry = () => setRequest({ key, page, attempt: attempt + 1 });

    const price = loaded?.facets?.price;
    const priceBounds = useMemo<IPriceBounds | null>(
        () => (price ? { lower: Math.floor(price.min / 100), upper: Math.ceil(price.max / 100) } : null),
        [price]
    );

    return {
        products: loaded?.products ?? NO_PRODUCTS,
        total: loaded?.total ?? 0,
        facets: loaded?.facets?.attributes ?? NO_FACETS,
        priceBounds,
        isLoading: !loaded,
        isRefreshing: !!loaded && !isCurrent,
        isLoadingMore,
        hasMore,
        hasFailedMore: hasFailed && page > FIRST_PAGE,
        loadMore,
        retry,
    };
};
