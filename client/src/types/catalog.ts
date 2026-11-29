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

/** Состояние фильтров на странице каталога; цены — в основных единицах валюты, как их вводит пользователь */
export interface ICatalogFilters {
    categoryIds: number[];
    minPrice: string;
    maxPrice: string;
    inStock: boolean;
    search: string;
    sort: CatalogSort;
    /** код атрибута → выбранные значения */
    attributes: Record<string, string[]>;
}

export type CatalogSort = "oldest" | "newest" | "price_asc" | "price_desc" | "name";

/** Атрибут, по которому можно фильтровать, и сколько товаров у каждого значения */
export interface ICatalogFacet {
    code: string;
    name: string;
    values: { value: string; count: number }[];
}

export interface IProductListFilter {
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
