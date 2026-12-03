import type { IProductRef } from "@/types/productRef";
import { loadProductRefs, saveProductRefs } from "@/utils/productRefStorage";
import { makeAutoObservable, reaction } from "mobx";

const STORAGE_KEY = "recentlyViewed";
const LIMIT = 12;

class ViewedStore {
    items: IProductRef[] = loadProductRefs(STORAGE_KEY);

    constructor() {
        makeAutoObservable(this);
        reaction(
            () => this.items.map((item) => ({ ...item })),
            (items) => saveProductRefs(STORAGE_KEY, items)
        );
    }

    add = (productId: number, storeId: number): void => {
        this.items = [{ productId, storeId }, ...this.items.filter((item) => item.productId !== productId)].slice(0, LIMIT);
    };

    clear = (): void => {
        this.items = [];
    };
}

export default new ViewedStore();
