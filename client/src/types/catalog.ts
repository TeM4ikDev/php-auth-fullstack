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

export interface IPricePoint {
    priceMinor: number;
    recordedAt: string;
}

export interface IPriceHistory {
    currency: string;
    from: string;
    to: string;
    points: IPricePoint[];
}

export interface ICatalogFilters {
    categoryIds: number[];
    minPrice: string;
    maxPrice: string;
    inStock: boolean;
    search: string;
    sort: CatalogSort;
    attributes: Record<string, string[]>;
}

export type CatalogSort = "oldest" | "newest" | "price_asc" | "price_desc" | "name";

export interface ICatalogFacet {
    code: string;
    name: string;
    values: { value: string; count: number }[];
}

export interface IPriceBounds {
    lower: number;
    upper: number;
}

export interface IProductListFilter {
    categoryIds?: number[];
    page?: number;
    perPage?: number;
}

export interface IProductSearchFilter {
    categoryIds?: number[];
    minPrice?: number;
    maxPrice?: number;
    inStock?: boolean;
    attr?: Record<string, string[]>;
    search?: string;
    sort?: CatalogSort;
    page?: number;
    perPage?: number;
}
