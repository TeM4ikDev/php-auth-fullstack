import type { ICatalogFacet, IProductSummary } from "@/types/catalog";

export interface ISearchCategoryCount {
    id: number;
    parentId: number | null;
    name: string;
    count: number;
}

export interface ISearchFacets {
    categories: ISearchCategoryCount[];
    attributes: ICatalogFacet[];
    price: { min: number; max: number } | null;
    inStock: number;
}

export interface ISearchResult {
    data: IProductSummary[];
    total: number;
    facets: ISearchFacets;
}
