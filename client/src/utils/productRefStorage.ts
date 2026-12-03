import type { IProductRef } from "@/types/productRef";

const isProductRef = (value: unknown): value is IProductRef =>
    typeof value === "object" &&
    value !== null &&
    "productId" in value &&
    typeof value.productId === "number" &&
    "storeId" in value &&
    typeof value.storeId === "number";

export const loadProductRefs = (key: string): IProductRef[] => {
    try {
        const parsed: unknown = JSON.parse(localStorage.getItem(key) ?? "[]");

        return Array.isArray(parsed) ? parsed.filter(isProductRef) : [];
    } catch {
        return [];
    }
};

export const saveProductRefs = (key: string, items: IProductRef[]): void => {
    try {
        localStorage.setItem(key, JSON.stringify(items));
    } catch {
        return;
    }
};
