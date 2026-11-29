import { catalogService } from "@/services/catalog.service";
import type { IProductSummary } from "@/types/catalog";
import { getErrorMessage } from "@/utils/handleError";
import { useEffect, useState } from "react";
import { toast } from "react-toastify";

const SHELF_SIZE = 4;

export const useCategoryShelf = (storeId: number, categoryId: number) => {
    const [shelf, setShelf] = useState<{ categoryId: number; products: IProductSummary[] } | null>(null);

    useEffect(() => {
        let cancelled = false;

        catalogService.getProducts(storeId, { categoryIds: [categoryId], perPage: SHELF_SIZE })
            .then(({ data }) => {
                if (!cancelled) setShelf({ categoryId, products: data });
            })
            .catch((error) => {
                if (!cancelled) toast.error(getErrorMessage(error, "Failed to load products"));
            });

        return () => {
            cancelled = true;
        };
    }, [storeId, categoryId]);

    return { products: shelf?.products ?? [], isLoading: !shelf, isRefreshing: !!shelf && shelf.categoryId !== categoryId };
};
