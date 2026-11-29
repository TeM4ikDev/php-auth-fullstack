import { CategoryBreadcrumbs } from "@/components/catalog/CategoryBreadcrumbs";
import { ProductImage } from "@/components/catalog/ProductImage";
import { PageContainer } from "@/components/layout/PageContainer";
import { CatalogService } from "@/services/catalog.service";
import type { ICatalogStore, ICategoryNode, IProductSummary } from "@/types/catalog";
import { findCategoryPath } from "@/utils/categories";
import { cn } from "@/utils/cn";
import { getErrorMessage } from "@/utils/handleError";
import { formatPrice } from "@/utils/price";
import { useEffect, useState } from "react";
import { useNavigate, useParams } from "react-router-dom";
import { toast } from "react-toastify";

/** storage_gb → Storage gb */
const attributeLabel = (code: string): string => (code.charAt(0).toUpperCase() + code.slice(1)).replaceAll("_", " ");

export const ProductPage = () => {
    const { slug } = useParams<{ slug: string }>();
    const navigate = useNavigate();

    const [store, setStore] = useState<ICatalogStore | null>(null);
    const [product, setProduct] = useState<IProductSummary | null>(null);
    const [categoryPath, setCategoryPath] = useState<ICategoryNode[]>([]);
    const [activeImage, setActiveImage] = useState(0);
    const [isLoading, setIsLoading] = useState(true);

    useEffect(() => {
        CatalogService.getStores()
            .then((stores) => setStore(stores[0] ?? null))
            .catch(() => setStore(null));
    }, []);

    useEffect(() => {
        if (!store || !slug) return;

        setIsLoading(true);
        setActiveImage(0);

        Promise.all([CatalogService.getProduct(store.id, slug), CatalogService.getCategories(store.id)])
            .then(([productData, categories]) => {
                setProduct(productData);
                setCategoryPath(findCategoryPath(categories, productData.categoryId));
            })
            .catch((error) => {
                toast.error(getErrorMessage(error, "Product not found"));
                navigate("/catalog", { replace: true });
            })
            .finally(() => setIsLoading(false));
    }, [store, slug, navigate]);

    return (
        <PageContainer returnPage loading={isLoading} itemsStart className="gap-4">
            {product && <CategoryBreadcrumbs path={categoryPath} />}

            {product && (
                <div className="grid items-start gap-6 md:grid-cols-2 md:gap-10">
                    <div className="flex w-full min-w-0 flex-col gap-2.5">
                        <div>
                            <ProductImage
                                src={product.images[activeImage]}
                                alt={product.name}
                                sku={product.sku}
                                className="aspect-square rounded-t-2xl"
                            />
                            <div aria-hidden className="h-2.5 border-t border-white/25 bg-surface-border-strong" />
                        </div>

                        {product.images.length > 1 && (
                            <div className="flex w-full gap-2 overflow-x-auto">
                                {product.images.map((url, index) => (
                                    <button
                                        key={url}
                                        type="button"
                                        onClick={() => setActiveImage(index)}
                                        className={cn(
                                            "h-16 w-16 shrink-0 overflow-hidden rounded-xl border-2 bg-spotlight p-1",
                                            index === activeImage ? "border-primary" : "border-transparent"
                                        )}
                                    >
                                        <img src={url} alt="" className="h-full w-full object-contain" />
                                    </button>
                                ))}
                            </div>
                        )}
                    </div>

                    <div className="flex min-w-0 flex-col gap-4">
                    <div className="flex w-full flex-col gap-1.5">
                        <h1 className="text-3xl leading-tight font-black text-balance text-text-primary md:text-4xl">{product.name}</h1>
                        <p className="text-sm font-normal text-text-secondary">
                            Article {product.sku}
                        </p>
                    </div>

                    <span className="w-fit rounded-xl border border-surface-border-strong bg-surface-raised px-4 py-2 text-3xl font-black tabular-nums text-text-primary">
                        {formatPrice(product.priceMinor, product.currency)}
                    </span>

                    {product.description && <p className="text-base leading-7 font-normal text-text-secondary">{product.description}</p>}

                    {Object.keys(product.attributes).length > 0 && (
                        <dl className="flex w-full flex-col">
                            {Object.entries(product.attributes).map(([code, value]) => (
                                <div key={code} className="flex items-center justify-between gap-4 border-b border-surface-border py-2.5">
                                    <dt className="text-sm font-normal text-text-secondary">{attributeLabel(code)}</dt>
                                    <dd className="min-w-0 text-right text-sm text-text-primary">{String(value)}</dd>
                                </div>
                            ))}
                        </dl>
                    )}
                    </div>
                </div>
            )}
        </PageContainer>
    );
};
