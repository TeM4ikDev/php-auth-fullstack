import { CatalogFilters } from "@/components/catalog/CatalogFilters";
import { CatalogSortPicker } from "@/components/catalog/CatalogSortPicker";
import { ProductList } from "@/components/catalog/ProductList";
import { PageContainer } from "@/components/layout/PageContainer";
import { Button } from "@/components/ui/Button";
import { useCatalogFacets } from "@/hooks/useCatalogFacets";
import { useCatalogProducts } from "@/hooks/useCatalogProducts";
import { useDebouncedValue } from "@/hooks/useDebouncedValue";
import { usePriceBounds } from "@/hooks/usePriceBounds";
import { catalogService } from "@/services/catalog.service";
import type { ICatalogFilters, ICatalogStore, ICategoryNode } from "@/types/catalog";
import { pruneAttributes } from "@/utils/facets";
import { getErrorMessage } from "@/utils/handleError";
import { useEffect, useMemo, useState } from "react";
import { useSearchParams } from "react-router-dom";
import { toast } from "react-toastify";

const PER_PAGE = 20;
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
    const [store, setStore] = useState<ICatalogStore | null>(null);
    const [categories, setCategories] = useState<ICategoryNode[] | null>(null);
    const [searchParams] = useSearchParams();
    const [filters, setFilters] = useState<ICatalogFilters>(() => ({
        ...NO_FILTERS,
        categoryIds: searchParams.getAll("category").map(Number).filter(Boolean),
    }));
    const [page, setPage] = useState(1);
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

    const { facets, isLoading: areFacetsLoading } = useCatalogFacets(storeId, filters.categoryIds);
    const attributes = useMemo(() => pruneAttributes(filters.attributes, facets), [filters.attributes, facets]);
    const search = useDebouncedValue(filters.search.trim(), TYPING_DELAY_MS);
    const minPrice = useDebouncedValue(filters.minPrice, TYPING_DELAY_MS);
    const maxPrice = useDebouncedValue(filters.maxPrice, TYPING_DELAY_MS);
    const isRangeValid = !minPrice || !maxPrice || Number(minPrice) <= Number(maxPrice);
    const { bounds: priceBounds, isLoading: arePriceBoundsLoading } = usePriceBounds(storeId, filters.categoryIds);

    const { products, total, isLoading, isRefreshing } = useCatalogProducts(storeId, {
        categoryIds: filters.categoryIds,
        minPrice: toMinor(minPrice),
        maxPrice: isRangeValid ? toMinor(maxPrice) : undefined,
        inStock: filters.inStock || undefined,
        search,
        sort: filters.sort,
        attr: attributes,
        page,
        perPage: PER_PAGE,
    });

    const totalPages = Math.max(1, Math.ceil(total / PER_PAGE));

    const changeFilters = (changes: Partial<ICatalogFilters>) => {
        setFilters((current) => ({ ...current, ...changes }));
        setPage(1);
    };

    return (
        <PageContainer title="Catalog" itemsStart className="gap-4">
            <div className="grid items-start gap-4 md:grid-cols-[15rem_minmax(0,1fr)] md:gap-6 lg:grid-cols-[17rem_minmax(0,1fr)]">
                <aside className="min-w-0 md:sticky md:top-20 md:max-h-[calc(100dvh-6rem)] md:overflow-y-auto md:scrollbar-hide">
                    <CatalogFilters
                        categories={categories ?? []}
                        loading={{ categories: categories === null, price: arePriceBoundsLoading, facets: areFacetsLoading }}
                        facets={facets}
                        priceBounds={priceBounds}
                        currency={store?.currency ?? "USD"}
                        value={{ ...filters, attributes }}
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

                    {!isLoading && totalPages > 1 && (
                        <div className="flex w-full items-center justify-between gap-2">
                            <Button text="Prev" color="secondary" widthMin disabled={page <= 1} onClick={() => setPage((p) => p - 1)} />
                            <span className="text-xs text-text-secondary">
                                Page {page} / {totalPages}
                            </span>
                            <Button text="Next" color="secondary" widthMin disabled={page >= totalPages} onClick={() => setPage((p) => p + 1)} />
                        </div>
                    )}
                </div>
            </div>
        </PageContainer>
    );
};
