import { catalogService } from "@/services/catalog.service";
import type { CatalogSort, IPriceBounds } from "@/types/catalog";
import { getErrorMessage } from "@/utils/handleError";
import { useEffect, useState } from "react";
import { toast } from "react-toastify";

export const usePriceBounds = (storeId: number | null, categoryIds: number[]): { bounds: IPriceBounds | null; isLoading: boolean } => {
    const [bounds, setBounds] = useState<IPriceBounds | null>(null);
    const [hasLoaded, setHasLoaded] = useState(false);
    const key = categoryIds.join(",");

    useEffect(() => {
        if (storeId === null) return;

        let cancelled = false;
        const ids = key ? key.split(",").map(Number) : [];
        const firstPrice = (sort: CatalogSort) =>
            catalogService.getProducts(storeId, { categoryIds: ids, sort, perPage: 1 }).then(({ data }) => data[0]?.priceMinor);

        Promise.all([firstPrice("price_asc"), firstPrice("price_desc")])
            .then(([lowest, highest]) => {
                if (cancelled) return;

                setBounds(
                    lowest === undefined || highest === undefined
                        ? null
                        : { lower: Math.floor(lowest / 100), upper: Math.ceil(highest / 100) }
                );
                setHasLoaded(true);
            })
            .catch((error) => {
                if (cancelled) return;

                setHasLoaded(true);
                toast.error(getErrorMessage(error, "Failed to load the price range"));
            });

        return () => {
            cancelled = true;
        };
    }, [storeId, key]);

    return { bounds, isLoading: !hasLoaded };
};
