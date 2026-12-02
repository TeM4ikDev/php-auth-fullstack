export interface ICartItem {
    productId: number;
    storeId: number;
    slug: string;
    name: string;
    priceMinor: number;
    currency: string;
    quantity: number;
    image: string | null;
}

export interface ICartProduct {
    productId: number;
    storeId: number;
    slug: string;
    name: string;
    priceMinor: number;
    currency: string;
    image: string | null;
}
