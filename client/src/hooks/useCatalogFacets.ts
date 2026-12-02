import { catalogService } from "@/services/catalog.service";
import type { ICatalogFacet } from "@/types/catalog";
import { getErrorMessage } from "@/utils/handleError";
import { useEffect, useState } from "react";
import { toast } from "react-toastify";

const EMPTY: ICatalogFacet[] = [];

interface Loaded {
    key: string | null;
    facets: ICatalogFacet[];
}

export const useCatalogFacets = (storeId: number | null, categoryIds: number[]): { facets: ICatalogFacet[]; isLoading: boolean } => {
    const [loaded, setLoaded] = useState<Loaded>({ key: null, facets: EMPTY });
    const key = categoryIds.join(",");
    const requestKey = storeId === null ? null : `${storeId}:${key}`;

    useEffect(() => {
        if (storeId === null || requestKey === null) return;

        let cancelled = false;

        catalogService.getFilters(storeId, key ? key.split(",").map(Number) : [])
            .then((next) => {
                if (!cancelled) setLoaded({ key: requestKey, facets: next });
            })
            .catch((error) => {
                if (cancelled) return;

                setLoaded({ key: requestKey, facets: EMPTY });
                toast.error(getErrorMessage(error, "Failed to load the filters"));
            });

        return () => {
            cancelled = true;
        };
    }, [storeId, key, requestKey]);

    return { facets: loaded.facets, isLoading: loaded.key !== requestKey };
};
