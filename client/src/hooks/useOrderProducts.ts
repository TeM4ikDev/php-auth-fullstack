import { catalogService } from "@/services/catalog.service";
import type { IProductSummary } from "@/types/catalog";
import { useEffect, useState } from "react";

export type OrderProducts = Record<number, IProductSummary | null>;

const NO_PRODUCTS: OrderProducts = {};
const KEY_SEPARATOR = ":";
const ID_SEPARATOR = ",";

export const useOrderProducts = (storeId: number | undefined, productIds: number[]): OrderProducts => {
    const uniqueIds = [...new Set(productIds)].sort((a, b) => a - b);
    const key = storeId === undefined || uniqueIds.length === 0 ? "" : `${storeId}${KEY_SEPARATOR}${uniqueIds.join(ID_SEPARATOR)}`;
    const [loaded, setLoaded] = useState<{ key: string; products: OrderProducts }>({ key: "", products: NO_PRODUCTS });

    useEffect(() => {
        if (!key) return;

        let cancelled = false;
        const [store, ids] = key.split(KEY_SEPARATOR);
        const idList = ids.split(ID_SEPARATOR).map(Number);

        Promise.all(idList.map((id) => catalogService.findProduct(Number(store), id))).then((results) => {
            if (cancelled) return;

            setLoaded({ key, products: Object.fromEntries(idList.map((id, index) => [id, results[index]])) });
        });

        return () => {
            cancelled = true;
        };
    }, [key]);

    return loaded.key === key ? loaded.products : NO_PRODUCTS;
};
