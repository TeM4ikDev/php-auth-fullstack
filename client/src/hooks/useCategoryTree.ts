import { catalogService } from "@/services/catalog.service";
import type { ICategoryNode } from "@/types/catalog";
import { useEffect, useState } from "react";

interface CategoryTree {
    storeId: number | null;
    categories: ICategoryNode[];
}

const EMPTY: CategoryTree = { storeId: null, categories: [] };

export const useCategoryTree = (): CategoryTree => {
    const [tree, setTree] = useState<CategoryTree>(EMPTY);

    useEffect(() => {
        let cancelled = false;

        const load = async () => {
            const [store] = await catalogService.getStores();
            if (!store) return;

            const categories = await catalogService.getCategories(store.id);
            if (!cancelled) setTree({ storeId: store.id, categories });
        };

        load().catch(() => {
            if (!cancelled) setTree(EMPTY);
        });

        return () => {
            cancelled = true;
        };
    }, []);

    return tree;
};
