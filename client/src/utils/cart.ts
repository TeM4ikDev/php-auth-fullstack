import type { ICartProduct } from "@/types/cart";
import type { IProductSummary } from "@/types/catalog";

export const toCartProduct = (product: IProductSummary): ICartProduct => ({
    productId: product.id,
    storeId: product.storeId,
    slug: product.slug,
    name: product.name,
    priceMinor: product.priceMinor,
    currency: product.currency,
    image: product.images[0] ?? null,
});
