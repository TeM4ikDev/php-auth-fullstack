import type { ICategoryNode } from "@/types/catalog";
import { RoutesConfig } from "@/types/pagesConfig";

export const categoryLink = (category: ICategoryNode): string => {
    const ids = category.children.length > 0 ? category.children.map((child) => child.id) : [category.id];
    const params = new URLSearchParams(ids.map((id) => ["category", String(id)]));

    return `${RoutesConfig.CATALOG.path}?${params.toString()}`;
};

export const searchLink = (query: string): string => `${RoutesConfig.CATALOG.path}?${new URLSearchParams({ search: query }).toString()}`;
