import { CatalogService } from "@/services/catalog.service";
import type { ICatalogFacet } from "@/types/catalog";
import { getErrorMessage } from "@/utils/handleError";
import { useEffect, useState } from "react";
import { toast } from "react-toastify";

const EMPTY: ICatalogFacet[] = [];

/** Значения атрибутов, которые есть у товаров выбранных категорий */
export const useCatalogFacets = (storeId: number | null, categoryIds: number[]): ICatalogFacet[] => {
    const [facets, setFacets] = useState<ICatalogFacet[]>(EMPTY);
    const key = categoryIds.join(",");

    useEffect(() => {
        if (storeId === null) return;

        let cancelled = false;

        CatalogService.getFilters(storeId, key ? key.split(",").map(Number) : [])
            .then((next) => {
                if (!cancelled) setFacets(next);
            })
            .catch((error) => {
                if (!cancelled) toast.error(getErrorMessage(error, "Failed to load the filters"));
            });

        return () => {
            cancelled = true;
        };
    }, [storeId, key]);

    return facets;
};
