import { catalogService } from "@/services/catalog.service";
import type { IPriceHistory } from "@/types/catalog";
import { useEffect, useState } from "react";

interface Loaded {
    key: string;
    history: IPriceHistory;
}

export const usePriceHistory = (storeId: number, productId: number, days: number) => {
    const scope = `${storeId}:${productId}`;
    const key = `${scope}:${days}`;
    const [loaded, setLoaded] = useState<Loaded | null>(null);
    const [failedKey, setFailedKey] = useState<string | null>(null);

    useEffect(() => {
        let cancelled = false;

        catalogService
            .getPriceHistory(storeId, productId, days)
            .then((history) => {
                if (!cancelled) setLoaded({ key, history });
            })
            .catch(() => {
                if (!cancelled) setFailedKey(key);
            });

        return () => {
            cancelled = true;
        };
    }, [storeId, productId, days, key]);

    const history = loaded?.key.startsWith(`${scope}:`) ? loaded.history : null;

    return { history, isLoading: loaded?.key !== key && failedKey !== key, hasFailed: failedKey === key };
};
