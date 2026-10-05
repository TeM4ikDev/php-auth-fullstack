import { PageContainer } from "@/components/layout/PageContainer";
import { CatalogService } from "@/services/catalog.service";
import type { ICatalogStore, ICategoryNode, IProductSummary } from "@/types/catalog";
import { cn } from "@/utils/cn";
import { getErrorMessage } from "@/utils/handleError";
import { formatPrice } from "@/utils/price";
import { useEffect, useState } from "react";
import { useNavigate, useParams } from "react-router-dom";
import { toast } from "react-toastify";

const flatten = (nodes: ICategoryNode[]): ICategoryNode[] => nodes.flatMap((node) => [node, ...flatten(node.children)]);

export const ProductPage = () => {
    const { slug } = useParams<{ slug: string }>();
    const navigate = useNavigate();

    const [store, setStore] = useState<ICatalogStore | null>(null);
    const [product, setProduct] = useState<IProductSummary | null>(null);
    const [categoryName, setCategoryName] = useState<string | null>(null);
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
                setCategoryName(flatten(categories).find((node) => node.id === productData.categoryId)?.name ?? null);
            })
            .catch((error) => {
                toast.error(getErrorMessage(error, "Product not found"));
                navigate("/catalog", { replace: true });
            })
            .finally(() => setIsLoading(false));
    }, [store, slug, navigate]);

    return (
        <PageContainer returnPage loading={isLoading} itemsStart className="gap-4">
            {product && (
                <>
                    <div className="flex w-full flex-col gap-2.5">
                        <div className="flex aspect-square w-full items-center justify-center overflow-hidden rounded-3xl bg-white/[0.04]">
                            {product.images[activeImage] ? (
                                <img src={product.images[activeImage]} alt={product.name} className="h-full w-full object-cover" />
                            ) : (
                                <span className="text-sm text-text-tertiary">No image</span>
                            )}
                        </div>

                        {product.images.length > 1 && (
                            <div className="flex w-full gap-2 overflow-x-auto">
                                {product.images.map((url, index) => (
                                    <button
                                        key={url}
                                        type="button"
                                        onClick={() => setActiveImage(index)}
                                        className={cn(
                                            "h-16 w-16 shrink-0 overflow-hidden rounded-xl border-2",
                                            index === activeImage ? "border-gold-500" : "border-transparent"
                                        )}
                                    >
                                        <img src={url} alt="" className="h-full w-full object-cover" />
                                    </button>
                                ))}
                            </div>
                        )}
                    </div>

                    <div className="flex w-full flex-col gap-1.5">
                        {categoryName && <p className="text-xs text-text-secondary">{categoryName}</p>}
                        <p className="text-xl font-medium text-text-primary">{product.name}</p>
                        <p className="text-xs text-text-tertiary">SKU: {product.sku}</p>
                    </div>

                    <span className="text-lg text-text-primary">{formatPrice(product.priceMinor, product.currency)}</span>

                    {product.description && <p className="text-sm text-text-secondary">{product.description}</p>}

                    {Object.keys(product.attributes).length > 0 && (
                        <div className="flex w-full flex-col gap-2 rounded-2xl border border-pablo-border p-3">
                            {Object.entries(product.attributes).map(([code, value]) => (
                                <div key={code} className="flex items-center justify-between gap-2">
                                    <span className="text-xs text-text-secondary">{code}</span>
                                    <span className="text-sm text-text-primary">{String(value)}</span>
                                </div>
                            ))}
                        </div>
                    )}
                </>
            )}
        </PageContainer>
    );
};
