import { ProductList } from "@/components/catalog/ProductList";
import { PageContainer } from "@/components/layout/PageContainer";
import { Button } from "@/components/ui/Button";
import { Chip, ChipGroup } from "@/components/ui/Chip";
import { Input } from "@/components/ui/Input";
import { Switch } from "@/components/ui/Switch";
import { CatalogService } from "@/services/catalog.service";
import type { ICatalogStore, ICategoryNode, IProductSummary } from "@/types/catalog";
import { getErrorMessage } from "@/utils/handleError";
import { useEffect, useState } from "react";
import { toast } from "react-toastify";

const PER_PAGE = 20;

export const CatalogPage = () => {
    const [store, setStore] = useState<ICatalogStore | null>(null);
    const [categories, setCategories] = useState<ICategoryNode[]>([]);
    const [categoryId, setCategoryId] = useState<number | null>(null);
    const [minPrice, setMinPrice] = useState("");
    const [maxPrice, setMaxPrice] = useState("");
    const [inStock, setInStock] = useState(false);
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
            categoryId: categoryId ?? undefined,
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
    }, [store, categoryId, minPrice, maxPrice, inStock, page]);

    const totalPages = Math.max(1, Math.ceil(total / PER_PAGE));

    const selectCategory = (id: number | null) => {
        setCategoryId(id);
        setPage(1);
    };

    return (
        <PageContainer title="Catalog" itemsStart className="gap-4">
            {categories.length > 0 && (
                <ChipGroup>
                    <Chip text="All" active={categoryId === null} onClick={() => selectCategory(null)} />
                    {categories.map((category) => (
                        <Chip
                            key={category.id}
                            text={category.name}
                            active={categoryId === category.id}
                            onClick={() => selectCategory(category.id)}
                        />
                    ))}
                </ChipGroup>
            )}

            <div className="flex w-full items-center gap-2">
                <Input
                    type="number"
                    placeholder="Min price"
                    value={minPrice}
                    onChange={(e) => {
                        setMinPrice(e.target.value);
                        setPage(1);
                    }}
                />
                <Input
                    type="number"
                    placeholder="Max price"
                    value={maxPrice}
                    onChange={(e) => {
                        setMaxPrice(e.target.value);
                        setPage(1);
                    }}
                />
            </div>

            <Switch
                value={inStock}
                onToggle={() => {
                    setInStock((value) => !value);
                    setPage(1);
                }}
                text1="In stock only"
                text2="All products"
            />

            <ProductList items={products} isLoading={isLoading} isRefreshing={isRefreshing} />

            {!isLoading && totalPages > 1 && (
                <div className="flex w-full items-center justify-between gap-2">
                    <Button text="Prev" color="gray" widthMin disabled={page <= 1} onClick={() => setPage((p) => p - 1)} />
                    <span className="text-xs text-text-secondary">
                        Page {page} / {totalPages}
                    </span>
                    <Button text="Next" color="gray" widthMin disabled={page >= totalPages} onClick={() => setPage((p) => p + 1)} />
                </div>
            )}
        </PageContainer>
    );
};
