import { CatalogFilters } from "@/components/catalog/CatalogFilters";
import { ProductList } from "@/components/catalog/ProductList";
import { PageContainer } from "@/components/layout/PageContainer";
import { Button } from "@/components/ui/Button";
import { CatalogService } from "@/services/catalog.service";
import type { ICatalogFilters, ICatalogStore, ICategoryNode, IProductSummary } from "@/types/catalog";
import { getErrorMessage } from "@/utils/handleError";
import { useEffect, useState } from "react";
import { useSearchParams } from "react-router-dom";
import { toast } from "react-toastify";

const PER_PAGE = 20;

export const CatalogPage = () => {
    const [store, setStore] = useState<ICatalogStore | null>(null);
    const [categories, setCategories] = useState<ICategoryNode[]>([]);
    // ссылка с главной открывает каталог с уже выбранной категорией: /catalog?category=3
    const [searchParams] = useSearchParams();
    const [filters, setFilters] = useState<ICatalogFilters>(() => ({
        categoryIds: searchParams.getAll("category").map(Number).filter(Boolean),
        minPrice: "",
        maxPrice: "",
        inStock: false,
    }));
    const { categoryIds, minPrice, maxPrice, inStock } = filters;
    const [page, setPage] = useState(1);

    const [products, setProducts] = useState<IProductSummary[]>([]);
    const [total, setTotal] = useState(0);
    const [isLoading, setIsLoading] = useState(true);
    const [isRefreshing, setIsRefreshing] = useState(false);

    useEffect(() => {
        CatalogService.getStores()
            .then((stores) => setStore(stores[0] ?? null))
            .catch((error) => toast.error(getErrorMessage(error, "Failed to load the catalog")));
    }, []);

    useEffect(() => {
        if (!store) return;

        CatalogService.getCategories(store.id).then(setCategories).catch(() => setCategories([]));
    }, [store]);

    useEffect(() => {
        if (!store) return;

        const isFirstLoad = products.length === 0;
        if (isFirstLoad) setIsLoading(true);
        else setIsRefreshing(true);

        CatalogService.getProducts(store.id, {
            categoryIds,
            minPrice: minPrice ? Math.round(Number(minPrice) * 100) : undefined,
            maxPrice: maxPrice ? Math.round(Number(maxPrice) * 100) : undefined,
            inStock: inStock || undefined,
            page,
            perPage: PER_PAGE,
        })
            .then((result) => {
                setProducts(result.data);
                setTotal(result.total);
            })
            .catch((error) => toast.error(getErrorMessage(error, "Failed to load products")))
            .finally(() => {
                setIsLoading(false);
                setIsRefreshing(false);
            });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [store, categoryIds, minPrice, maxPrice, inStock, page]);

    const totalPages = Math.max(1, Math.ceil(total / PER_PAGE));

    const changeFilters = (changes: Partial<ICatalogFilters>) => {
        setFilters((current) => ({ ...current, ...changes }));
        setPage(1);
    };

    return (
        <PageContainer title="Catalog" itemsStart className="gap-4">
            <div className="grid items-start gap-4 md:grid-cols-[14rem_minmax(0,1fr)] md:gap-6">
                <aside className="min-w-0 md:sticky md:top-20">
                    <CatalogFilters categories={categories} value={filters} onChange={changeFilters} />
                </aside>

                <div className="flex min-w-0 flex-col gap-4">
                    <ProductList items={products} isLoading={isLoading} isRefreshing={isRefreshing} />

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
