import type { ICartItem } from "@/types/cart";

const CART_KEY = "cart";

const isCartItem = (value: unknown): value is ICartItem => {
    if (typeof value !== "object" || value === null) return false;

    const item = value as Record<string, unknown>;

    return (
        typeof item.productId === "number" &&
        typeof item.storeId === "number" &&
        typeof item.slug === "string" &&
        typeof item.name === "string" &&
        typeof item.priceMinor === "number" &&
        typeof item.currency === "string" &&
        typeof item.quantity === "number" &&
        (typeof item.image === "string" || item.image === null)
    );
};

export const loadCart = (): ICartItem[] => {
    try {
        const parsed: unknown = JSON.parse(localStorage.getItem(CART_KEY) ?? "[]");

        return Array.isArray(parsed) ? parsed.filter(isCartItem) : [];
    } catch {
        return [];
    }
};

export const saveCart = (items: ICartItem[]): void => {
    try {
        localStorage.setItem(CART_KEY, JSON.stringify(items));
    } catch (error) {
        console.warn("Local storage is unavailable", error);
    }
};
