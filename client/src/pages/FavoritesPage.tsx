import { ProductList } from "@/components/catalog/ProductList";
import { PageContainer } from "@/components/layout/PageContainer";
import { Button } from "@/components/ui/Button";
import { EmptyState } from "@/components/ui/EmptyState";
import { useOrderProducts } from "@/hooks/useOrderProducts";
import { useStore } from "@/store/root.store";
import type { IProductSummary } from "@/types/catalog";
import { Heart } from "lucide-react";
import { observer } from "mobx-react-lite";

export const FavoritesPage = observer(() => {
    const { favoritesStore } = useStore();
    const storeId = favoritesStore.items[0]?.storeId;
    const saved = favoritesStore.items.filter((item) => item.storeId === storeId);
    const found = useOrderProducts(storeId, saved.map((item) => item.productId));
    const products = saved.map((item) => found[item.productId]).filter((product): product is IProductSummary => !!product);
    const isLoading = products.length === 0 && saved.some((item) => found[item.productId] === undefined);

    if (saved.length === 0) {
        return (
            <PageContainer>
                <EmptyState
                    icon={Heart}
                    title="No favorites yet"
                    description="Tap the heart on a product and it will wait for you here."
                    action={<Button text="Open the catalog" routeKey="CATALOG" widthMin />}
                />
            </PageContainer>
        );
    }

    return (
        <PageContainer title="Favorites" itemsStart className="gap-4">
            <ProductList items={products} isLoading={isLoading} skeletonCount={saved.length} emptyText="Your saved products are no longer in the catalog." />
        </PageContainer>
    );
});
