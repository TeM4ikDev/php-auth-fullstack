import type { OrderProducts } from "@/hooks/useOrderProducts";
import type { ICartItem, ICartProduct } from "@/types/cart";
import type { ICreateOrderPayload, IOrderItem } from "@/types/order";
import { loadCart, saveCart } from "@/utils/cartStorage";
import { makeAutoObservable, reaction } from "mobx";

export const MAX_DISTINCT_PRODUCTS = 50;
export const MAX_QUANTITY = 100;

const clampQuantity = (quantity: number): number => Math.min(Math.max(Math.trunc(quantity), 1), MAX_QUANTITY);

class CartStore {
    items: ICartItem[] = loadCart();
    private keyed: { signature: string; key: string } | null = null;

    constructor() {
        makeAutoObservable<CartStore, "keyed">(this, { keyed: false });
        reaction(() => this.items.map((item) => ({ ...item })), saveCart);
    }

    get count(): number {
        return this.items.reduce((sum, item) => sum + item.quantity, 0);
    }

    get totalMinor(): number {
        return this.items.reduce((sum, item) => sum + item.priceMinor * item.quantity, 0);
    }

    get currency(): string {
        return this.items[0]?.currency ?? "USD";
    }

    get storeId(): number | null {
        return this.items[0]?.storeId ?? null;
    }

    quantityOf(productId: number): number {
        return this.items.find((item) => item.productId === productId)?.quantity ?? 0;
    }

    add(product: ICartProduct, quantity = 1): boolean {
        if (this.storeId !== null && this.storeId !== product.storeId) {
            this.items = [];
        }

        const existing = this.items.find((item) => item.productId === product.productId);

        if (existing) {
            existing.quantity = clampQuantity(existing.quantity + quantity);

            return true;
        }

        if (this.items.length >= MAX_DISTINCT_PRODUCTS) {
            return false;
        }

        this.items.push({ ...product, quantity: clampQuantity(quantity) });

        return true;
    }

    setQuantity(productId: number, quantity: number): void {
        if (quantity < 1) {
            this.remove(productId);

            return;
        }

        const item = this.items.find((candidate) => candidate.productId === productId);

        if (item) {
            item.quantity = clampQuantity(quantity);
        }
    }

    remove(productId: number): void {
        this.items = this.items.filter((item) => item.productId !== productId);
    }

    clear(): void {
        this.items = [];
    }

    replaceWithOrder(storeId: number, currency: string, items: IOrderItem[], products: OrderProducts = {}): void {
        this.items = items.slice(0, MAX_DISTINCT_PRODUCTS).map((item) => ({
            productId: item.productId,
            storeId,
            slug: products[item.productId]?.slug ?? String(item.productId),
            name: item.name,
            priceMinor: item.priceMinor,
            currency,
            quantity: clampQuantity(item.quantity),
            image: products[item.productId]?.images[0] ?? null,
        }));
    }

    checkoutPayload(): ICreateOrderPayload {
        return { items: this.items.map((item) => ({ productId: item.productId, quantity: item.quantity })) };
    }

    checkoutKey(): string {
        const signature = this.items.map((item) => `${item.productId}:${item.quantity}`).join(",");

        if (this.keyed?.signature !== signature) {
            this.keyed = { signature, key: crypto.randomUUID() };
        }

        return this.keyed.key;
    }
}

export default new CartStore();
