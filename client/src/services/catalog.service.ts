import { apiConfig } from "@/types/pagesConfig";
import type { ICatalogStore, ICategoryNode, IPriceHistory, IProductListFilter, IProductSummary } from "@/types/catalog";

type ListResponse<T> = { data: T[]; total: number };

class CatalogService {
    private instance = apiConfig.catalog.baseInstance;
    private lookups = new Map<string, Promise<IProductSummary | null>>();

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
            params: { storeId, categoryIds: filter.categoryIds, page: filter.page, perPage: filter.perPage },
        });
        return data;
    }

    async getProduct(storeId: number, idOrSlug: string): Promise<IProductSummary> {
        const { data } = await this.instance.get<{ data: IProductSummary }>(`${apiConfig.catalog.products}/${idOrSlug}`, {
            params: { storeId },
        });
        return data.data;
    }

    async getPriceHistory(storeId: number, productId: number, days: number): Promise<IPriceHistory> {
        const { data } = await this.instance.get<{ data: IPriceHistory }>(
            `${apiConfig.catalog.products}/${productId}/${apiConfig.catalog.priceHistory}`,
            { params: { storeId, days } },
        );
        return data.data;
    }

    findProduct(storeId: number, id: number): Promise<IProductSummary | null> {
        const key = `${storeId}:${id}`;
        const cached = this.lookups.get(key);

        if (cached) return cached;

        const lookup = this.getProduct(storeId, String(id)).catch(() => {
            this.lookups.delete(key);

            return null;
        });
        this.lookups.set(key, lookup);

        return lookup;
    }
}

export const catalogService = new CatalogService();
