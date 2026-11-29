import { apiConfig } from "@/types/pagesConfig";
import type { ICatalogFacet, ICatalogStore, ICategoryNode, IProductListFilter, IProductSummary } from "@/types/catalog";

type ListResponse<T> = { data: T[]; total: number };

const attrParams = (attr?: Record<string, string[]>): Record<string, string[]> =>
    Object.fromEntries(Object.entries(attr ?? {}).map(([code, values]) => [`attr[${code}]`, values]));

class catalogService {
    private instance = apiConfig.catalog.baseInstance;

    async getStores(): Promise<ICatalogStore[]> {
        const { data } = await this.instance.get<ListResponse<ICatalogStore>>(apiConfig.catalog.stores);
        return data.data;
    }

    async getCategories(storeId: number): Promise<ICategoryNode[]> {
        const { data } = await this.instance.get<{ data: ICategoryNode[] }>(apiConfig.catalog.categories, {
            params: { storeId },
        });
        return data.data;
    }

    async getProducts(storeId: number, filter: IProductListFilter = {}): Promise<ListResponse<IProductSummary>> {
        const { data } = await this.instance.get<ListResponse<IProductSummary>>(apiConfig.catalog.products, {
            params: {
                storeId,
                categoryIds: filter.categoryIds,
                minPrice: filter.minPrice,
                maxPrice: filter.maxPrice,
                // Laravel's `boolean` rule only accepts 1/0/"1"/"0" — not the "true"/"false" strings axios would send for a JS boolean
                inStock: filter.inStock === undefined ? undefined : filter.inStock ? 1 : 0,
                search: filter.search || undefined,
                sort: filter.sort,
                page: filter.page,
                perPage: filter.perPage,
                ...attrParams(filter.attr),
            },
        });
        return data;
    }

    async getFilters(storeId: number, categoryIds: number[]): Promise<ICatalogFacet[]> {
        const { data } = await this.instance.get<{ data: ICatalogFacet[] }>(apiConfig.catalog.filters, {
            params: { storeId, categoryIds },
        });
        return data.data;
    }

    async getProduct(storeId: number, idOrSlug: string): Promise<IProductSummary> {
        const { data } = await this.instance.get<{ data: IProductSummary }>(`${apiConfig.catalog.products}/${idOrSlug}`, {
            params: { storeId },
        });
        return data.data;
    }
}

export const CatalogService = new catalogService();
