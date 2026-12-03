import { ProductCard } from "@/components/catalog/ProductCard";
import { useOrderProducts } from "@/hooks/useOrderProducts";
import { useStore } from "@/store/root.store";
import type { IProductSummary } from "@/types/catalog";
import { observer } from "mobx-react-lite";

export const RecentlyViewed = observer(({ excludeId }: { excludeId?: number }) => {
    const { viewedStore } = useStore();
    const storeId = viewedStore.items[0]?.storeId;
    const ids = viewedStore.items.filter((item) => item.storeId === storeId && item.productId !== excludeId).map((item) => item.productId);
    const found = useOrderProducts(storeId, ids);
    const products = ids.map((id) => found[id]).filter((product): product is IProductSummary => !!product);

    if (products.length === 0) return null;

    return (
        <section aria-labelledby="recently-viewed" className="flex w-full min-w-0 flex-col gap-4">
            <div className="flex items-baseline justify-between gap-3">
                <h2 id="recently-viewed" className="text-2xl md:text-3xl">
                    Recently viewed
                </h2>
                <button type="button" onClick={viewedStore.clear} className="text-sm text-text-secondary hover:text-text-primary">
                    Clear
                </button>
            </div>
            <ul className="flex snap-x gap-1 overflow-x-auto pb-2 scrollbar-hide">
                {products.map((product) => (
                    <li key={product.id} className="w-44 shrink-0 snap-start md:w-56">
                        <ProductCard product={product} />
                    </li>
                ))}
            </ul>
        </section>
    );
});
