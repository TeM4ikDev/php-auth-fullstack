import { AddToCartButton } from "@/components/cart/AddToCartButton";
import { AttributeIcon } from "@/components/catalog/AttributeIcon";
import { CategoryBreadcrumbs } from "@/components/catalog/CategoryBreadcrumbs";
import { ProductImage } from "@/components/catalog/ProductImage";
import { PriceHistoryChart } from "@/components/catalog/PriceHistoryChart";
import { RecentlyViewed } from "@/components/catalog/RecentlyViewed";
import { PageContainer } from "@/components/layout/PageContainer";
import { useProduct } from "@/hooks/useProduct";
import { useStore } from "@/store/root.store";
import { cn } from "@/utils/cn";
import { formatPrice } from "@/utils/price";
import { useEffect, useState } from "react";
import { useParams } from "react-router-dom";

const attributeLabel = (code: string): string => (code.charAt(0).toUpperCase() + code.slice(1)).replaceAll("_", " ");

export const ProductPage = () => {
    const { slug } = useParams<{ slug: string }>();
    const { product, categoryPath, isLoading } = useProduct(slug);
    const [gallery, setGallery] = useState({ slug, index: 0 });
    const activeImage = gallery.slug === slug ? gallery.index : 0;
    const { viewedStore } = useStore();
    const productId = product?.id;
    const storeId = product?.storeId;

    useEffect(() => {
        if (productId !== undefined && storeId !== undefined) viewedStore.add(productId, storeId);
    }, [viewedStore, productId, storeId]);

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
                                        onClick={() => setGallery({ slug, index })}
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

                    <AddToCartButton product={product} variant="full" />

                    {product.description && <p className="text-base leading-7 font-normal text-text-secondary">{product.description}</p>}

                    {Object.keys(product.attributes).length > 0 && (
                        <dl className="flex w-full flex-col">
                            {Object.entries(product.attributes).map(([code, value]) => (
                                <div key={code} className="flex items-center justify-between gap-4 border-b border-surface-border py-2.5">
                                    <dt className="flex shrink-0 items-center gap-2 text-sm font-normal text-text-secondary">
                                        <AttributeIcon code={code} />
                                        {attributeLabel(code)}
                                    </dt>
                                    <dd className="min-w-0 text-right text-sm text-text-primary">{String(value)}</dd>
                                </div>
                            ))}
                        </dl>
                    )}
                    </div>
                </div>
            )}
            {product && <PriceHistoryChart storeId={product.storeId} productId={product.id} />}
            {product && <RecentlyViewed excludeId={product.id} />}
        </PageContainer>
    );
};
