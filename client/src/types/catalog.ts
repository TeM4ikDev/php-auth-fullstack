export interface ICatalogStore {
    id: number;
    name: string;
    slug: string;
    currency: string;
    status: string;
}

export interface ICategoryNode {
    id: number;
    storeId: number;
    parentId: number | null;
    name: string;
    slug: string;
    position: number;
    children: ICategoryNode[];
}

export interface IProductSummary {
    id: number;
    storeId: number;
    categoryId: number;
    sku: string;
    slug: string;
    name: string;
    description: string | null;
    priceMinor: number;
    currency: string;
    status: string;
    attributes: Record<string, string | number | boolean>;
    images: string[];
}

export interface IProductListFilter {
    categoryId?: number;
    minPrice?: number;
    maxPrice?: number;
    inStock?: boolean;
    attr?: Record<string, string>;
    page?: number;
    perPage?: number;
}
