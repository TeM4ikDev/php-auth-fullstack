import type { IProductRef } from "@/types/productRef";
import { loadProductRefs, saveProductRefs } from "@/utils/productRefStorage";
import { makeAutoObservable, reaction } from "mobx";

const STORAGE_KEY = "favorites";

class FavoritesStore {
    items: IProductRef[] = loadProductRefs(STORAGE_KEY);

    constructor() {
        makeAutoObservable(this);
        reaction(
            () => this.items.map((item) => ({ ...item })),
            (items) => saveProductRefs(STORAGE_KEY, items)
        );
    }

    get count(): number {
        return this.items.length;
    }

    has(productId: number): boolean {
        return this.items.some((item) => item.productId === productId);
    }

    toggle(favorite: IProductRef): void {
        this.items = this.has(favorite.productId)
            ? this.items.filter((item) => item.productId !== favorite.productId)
            : [favorite, ...this.items];
    }
}

export default new FavoritesStore();
