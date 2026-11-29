import type { ICatalogFacet } from "@/types/catalog";

/**
 * Оставляет только те выбранные значения, что есть в текущих фильтрах (после смены категории часть пропадает).
 * Если убирать нечего, возвращает тот же объект, чтобы не перезапрашивать товары.
 */
export const pruneAttributes = (selected: Record<string, string[]>, facets: ICatalogFacet[]): Record<string, string[]> => {
    const kept = Object.entries(selected).flatMap(([code, values]) => {
        const available = new Set(facets.find((facet) => facet.code === code)?.values.map((item) => item.value));
        const remaining = values.filter((value) => available.has(value));

        return remaining.length > 0 ? [[code, remaining] as const] : [];
    });

    const unchanged =
        kept.length === Object.keys(selected).length && kept.every(([code, values]) => values.length === selected[code].length);

    return unchanged ? selected : Object.fromEntries(kept);
};
