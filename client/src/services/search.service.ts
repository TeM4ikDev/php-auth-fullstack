import type { IProductSearchFilter } from "@/types/catalog";
import { apiConfig } from "@/types/pagesConfig";
import type { ISearchResult } from "@/types/search";

const attrParams = (attr?: Record<string, string[]>): Record<string, string[]> =>
    Object.fromEntries(Object.entries(attr ?? {}).map(([code, values]) => [`attr[${code}]`, values]));

class SearchService {
    private instance = apiConfig.search.baseInstance;

    async search(storeId: number, filter: IProductSearchFilter = {}): Promise<ISearchResult> {
        const { data } = await this.instance.get<ISearchResult>(apiConfig.search.root, {
            params: {
                storeId,
                q: filter.search || undefined,
                categoryIds: filter.categoryIds,
                minPrice: filter.minPrice,
                maxPrice: filter.maxPrice,
                inStock: filter.inStock ? 1 : undefined,
                sort: filter.sort === "oldest" ? undefined : filter.sort,
                page: filter.page,
                perPage: filter.perPage,
                ...attrParams(filter.attr),
            },
        });
        return data;
    }
}

export const searchService = new SearchService();
