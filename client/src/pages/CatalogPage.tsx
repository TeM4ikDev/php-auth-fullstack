import { CatalogFilters } from "@/components/catalog/CatalogFilters";
import { CatalogSortPicker } from "@/components/catalog/CatalogSortPicker";
import { LoadMoreSentinel } from "@/components/catalog/LoadMoreSentinel";
import { ProductList } from "@/components/catalog/ProductList";
import { PageContainer } from "@/components/layout/PageContainer";
import { Button } from "@/components/ui/Button";
import { useCatalogSearch } from "@/hooks/useCatalogSearch";
import { useDebouncedValue } from "@/hooks/useDebouncedValue";
import { catalogService } from "@/services/catalog.service";
import type { ICatalogFilters, ICatalogStore, ICategoryNode } from "@/types/catalog";
import { getErrorMessage } from "@/utils/handleError";
import { useEffect, useState } from "react";
import { useLocation, useSearchParams } from "react-router-dom";
import { toast } from "react-toastify";

const PER_PAGE = 20;
const SKELETONS_FOR_MORE = 4;
const TYPING_DELAY_MS = 400;

const NO_FILTERS: ICatalogFilters = {
    categoryIds: [],
    minPrice: "",
    maxPrice: "",
    inStock: false,
    search: "",
    sort: "oldest",
    attributes: {},
};

const toMinor = (price: string): number | undefined => (price ? Math.round(Number(price) * 100) : undefined);

export const CatalogPage = () => {
    const { search } = useLocation();

    return <CatalogView key={search} />;
};

const CatalogView = () => {
    const [store, setStore] = useState<ICatalogStore | null>(null);
    const [categories, setCategories] = useState<ICategoryNode[] | null>(null);
    const [searchParams] = useSearchParams();
    const [filters, setFilters] = useState<ICatalogFilters>(() => ({
        ...NO_FILTERS,
        categoryIds: searchParams.getAll("category").map(Number).filter(Boolean),
        search: searchParams.get("search") ?? "",
    }));
    const storeId = store?.id ?? null;

    useEffect(() => {
        catalogService.getStores()
            .then((stores) => setStore(stores[0] ?? null))
            .catch((error) => toast.error(getErrorMessage(error, "Failed to load the catalog")));
    }, []);

    useEffect(() => {
        if (storeId === null) return;

        catalogService.getCategories(storeId).then(setCategories).catch(() => setCategories([]));
    }, [storeId]);

    const search = useDebouncedValue(filters.search.trim(), TYPING_DELAY_MS);
    const minPrice = useDebouncedValue(filters.minPrice, TYPING_DELAY_MS);
    const maxPrice = useDebouncedValue(filters.maxPrice, TYPING_DELAY_MS);
    const isRangeValid = !minPrice || !maxPrice || Number(minPrice) <= Number(maxPrice);

    const { products, total, facets, priceBounds, isLoading, isRefreshing, isLoadingMore, hasMore, hasFailedMore, loadMore, retry } = useCatalogSearch(storeId, {
        categoryIds: filters.categoryIds,
        minPrice: toMinor(minPrice),
        maxPrice: isRangeValid ? toMinor(maxPrice) : undefined,
        inStock: filters.inStock || undefined,
        search,
        sort: filters.sort,
        attr: filters.attributes,
        perPage: PER_PAGE,
    });

    const changeFilters = (changes: Partial<ICatalogFilters>) => {
        setFilters((current) => ({ ...current, ...(changes.categoryIds ? { attributes: {} } : {}), ...changes }));
    };

    return (
        <PageContainer title="Catalog" itemsStart className="gap-4">
            <div className="grid items-start gap-4 md:grid-cols-[15rem_minmax(0,1fr)] md:gap-6 lg:grid-cols-[17rem_minmax(0,1fr)]">
                <aside className="min-w-0 md:sticky md:top-32 md:max-h-[calc(100dvh-9rem)] md:overflow-y-auto md:scrollbar-hide">
                    <CatalogFilters
                        categories={categories ?? []}
                        loading={{ categories: categories === null, price: isLoading, facets: isLoading }}
                        facets={facets}
                        priceBounds={priceBounds}
                        currency={store?.currency ?? "USD"}
                        value={filters}
                        onChange={changeFilters}
                        onReset={() => changeFilters({ ...NO_FILTERS, sort: filters.sort })}
                    />
                </aside>

                <div className="flex min-w-0 flex-col gap-4">
                    <div className="flex flex-wrap items-center justify-between gap-2 px-2">
                        <p className="text-sm text-text-secondary">{isLoading ? "Loading…" : `Found: ${total}`}</p>
                        <CatalogSortPicker value={filters.sort} onChange={(sort) => changeFilters({ sort })} />
                    </div>

                    <ProductList items={products} isLoading={isLoading} isRefreshing={isRefreshing} skeletonCount={PER_PAGE} />

                    {isLoadingMore && <ProductList items={[]} isLoading skeletonCount={SKELETONS_FOR_MORE} />}

                    {hasFailedMore ? (
                        <div className="flex justify-center">
                            <Button text="Try loading more again" color="secondary" widthMin onClick={retry} />
                        </div>
                    ) : (
                        hasMore && !isLoadingMore && <LoadMoreSentinel key={products.length} onVisible={loadMore} />
                    )}

                    {!isLoading && !hasMore && products.length > PER_PAGE && (
                        <p className="py-4 text-center text-sm font-normal text-text-secondary">You have seen all {total} products.</p>
                    )}
                </div>
            </div>
        </PageContainer>
    );
};
