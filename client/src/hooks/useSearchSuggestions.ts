import { useDebouncedValue } from "@/hooks/useDebouncedValue";
import { searchService } from "@/services/search.service";
import type { IProductSummary } from "@/types/catalog";
import { useEffect, useState } from "react";

const TYPING_DELAY_MS = 250;
const MIN_LENGTH = 2;
const LIMIT = 5;
const NONE: IProductSummary[] = [];

export const useSearchSuggestions = (storeId: number | null, text: string) => {
    const query = useDebouncedValue(text.trim(), TYPING_DELAY_MS);
    const [loaded, setLoaded] = useState<{ query: string; products: IProductSummary[] }>({ query: "", products: NONE });
    const isEnabled = storeId !== null && query.length >= MIN_LENGTH;

    useEffect(() => {
        if (!isEnabled || storeId === null) return;

        let cancelled = false;

        searchService
            .search(storeId, { search: query, perPage: LIMIT })
            .then((result) => {
                if (!cancelled) setLoaded({ query, products: result.data });
            })
            .catch(() => {
                if (!cancelled) setLoaded({ query, products: NONE });
            });

        return () => {
            cancelled = true;
        };
    }, [storeId, query, isEnabled]);

    const isCurrent = isEnabled && loaded.query === query;

    return { products: isCurrent ? loaded.products : NONE, isEmpty: isCurrent && loaded.products.length === 0 };
};
