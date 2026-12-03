import type { BaseRecord, CrudFilters, DataProvider } from "@refinedev/core";
import { API_URL } from "./constants";
import { HttpError, request, uploadFile } from "./http";
import type { IAttributeFacet, ICategory, ICategoryAttribute, IPriceHistory, IProduct, IProductImage, IStock } from "../types/catalog";

type ListResponse<TData> = { data: TData[]; total: number };
type TreeResponse<TData> = { data: TData[] };

const RESOURCE_PATH: Record<string, string> = {
  stores: "catalog/admin/stores",
  categories: "catalog/admin/categories",
  attributes: "catalog/admin/attributes",
  products: "catalog/admin/products",
};

const STORE_SCOPED = new Set(["categories", "attributes", "products"]);

const storeQuery = (resource: string, meta?: Record<string, unknown>) =>
  STORE_SCOPED.has(resource) ? { storeId: meta?.storeId as number | string | undefined } : undefined;

const flattenCategories = (nodes: ICategory[]): ICategory[] =>
  nodes.flatMap((node) => [node, ...flattenCategories(node.children ?? [])]);

const filterValue = (filters: CrudFilters | undefined, field: string) => {
  const match = filters?.find((filter) => "field" in filter && filter.field === field);

  return match && "value" in match ? (match.value as string | number) : undefined;
};

export const catalogDataProvider: DataProvider = {
  getApiUrl: () => API_URL,

  getList: async <TData extends BaseRecord = BaseRecord>({
    resource,
    pagination,
    filters,
    meta,
  }: Parameters<NonNullable<DataProvider["getList"]>>[0]) => {
    const path = RESOURCE_PATH[resource];

    if (resource === "categories") {
      const tree = await request<TreeResponse<ICategory>>(path, { query: storeQuery(resource, meta) });

      return { data: tree.data as unknown as TData[], total: flattenCategories(tree.data).length };
    }

    return request<ListResponse<TData>>(path, {
      query: {
        ...storeQuery(resource, meta),
        page: pagination?.currentPage ?? 1,
        perPage: pagination?.pageSize ?? 20,
        categoryId: filterValue(filters, "categoryId"),
        status: filterValue(filters, "status"),
        search: filterValue(filters, "search"),
      },
    });
  },

  getOne: async <TData extends BaseRecord = BaseRecord>({
    resource,
    id,
    meta,
  }: Parameters<NonNullable<DataProvider["getOne"]>>[0]) => {
    if (resource === "categories") {
      const tree = await request<TreeResponse<ICategory>>(RESOURCE_PATH.categories, { query: storeQuery(resource, meta) });
      const record = flattenCategories(tree.data).find((node) => String(node.id) === String(id));

      if (!record) {
        throw new HttpError("Category not found", 404);
      }

      return { data: record as unknown as TData };
    }

    if (resource === "attributes" || resource === "stores") {
      const list = await request<ListResponse<BaseRecord>>(RESOURCE_PATH[resource], { query: storeQuery(resource, meta) });
      const record = list.data.find((row) => String(row.id) === String(id));

      if (!record) {
        throw new HttpError(`${resource} not found`, 404);
      }

      return { data: record as TData };
    }

    const result = await request<{ data: TData }>(`${RESOURCE_PATH.products}/${id}`, { query: storeQuery(resource, meta) });

    return { data: result.data };
  },

  create: async <TData extends BaseRecord = BaseRecord>({
    resource,
    variables,
    meta,
  }: Parameters<NonNullable<DataProvider["create"]>>[0]) => {
    const result = await request<{ data: TData }>(RESOURCE_PATH[resource], {
      method: "POST",
      body: variables,
      query: storeQuery(resource, meta),
    });

    return { data: result.data };
  },

  update: async <TData extends BaseRecord = BaseRecord>({
    resource,
    id,
    variables,
    meta,
  }: Parameters<NonNullable<DataProvider["update"]>>[0]) => {
    const result = await request<{ data: TData }>(`${RESOURCE_PATH[resource]}/${id}`, {
      method: "PATCH",
      body: variables,
      query: storeQuery(resource, meta),
    });

    return { data: result.data };
  },

  deleteOne: async <TData extends BaseRecord = BaseRecord>({
    resource,
    id,
    meta,
  }: Parameters<NonNullable<DataProvider["deleteOne"]>>[0]) => {
    await request(`${RESOURCE_PATH[resource]}/${id}`, { method: "DELETE", query: storeQuery(resource, meta) });

    return { data: { id } as unknown as TData };
  },
};

export const getCategoryAttributes = (storeId: number, categoryId: number) =>
  request<ListResponse<ICategoryAttribute>>(`catalog/admin/categories/${categoryId}/attributes`, {
    query: { storeId },
  });

export const assignAttributeToCategory = (
  storeId: number,
  categoryId: number,
  attributeId: number,
  isRequired: boolean,
  position = 0,
) =>
  request<null>(`catalog/admin/categories/${categoryId}/attributes`, {
    method: "POST",
    body: { attributeId, isRequired, position },
    query: { storeId },
  });

export const getAttributeSuggestions = async (storeId: number, categoryId: number): Promise<Record<string, string[]>> => {
  const { data } = await request<{ data: IAttributeFacet[] }>(`catalog/admin/categories/${categoryId}/attribute-values`, {
    query: { storeId },
  });

  return Object.fromEntries(data.map((facet) => [facet.code, facet.values.map((entry) => entry.value)]));
};

export const getProductStock = (storeId: number, productId: number | string) =>
  request<{ data: IStock }>(`catalog/admin/products/${productId}/stock`, { query: { storeId } });

export const setProductStock = (storeId: number, productId: number | string, quantity: number) =>
  request<{ data: IStock }>(`catalog/admin/products/${productId}/stock`, {
    method: "PUT",
    body: { quantity },
    query: { storeId },
  });

export const getProductPriceHistory = (storeId: number, productId: number | string, days: number) =>
  request<{ data: IPriceHistory }>(`catalog/admin/products/${productId}/price-history`, { query: { storeId, days } });

export const setProductPrice = (storeId: number, productId: number | string, priceMinor: number) =>
  request<{ data: IProduct }>(`catalog/admin/products/${productId}/price`, {
    method: "PUT",
    body: { priceMinor },
    query: { storeId },
  });

export const editProductPricePoint = (storeId: number, productId: number | string, pointId: number, priceMinor: number) =>
  request<null>(`catalog/admin/products/${productId}/price-history/${pointId}`, {
    method: "PATCH",
    body: { priceMinor },
    query: { storeId },
  });

export const deleteProductPricePoint = (storeId: number, productId: number | string, pointId: number) =>
  request<null>(`catalog/admin/products/${productId}/price-history/${pointId}`, {
    method: "DELETE",
    query: { storeId },
  });

export const getProductImages = (storeId: number, productId: number | string) =>
  request<ListResponse<IProductImage>>(`catalog/admin/products/${productId}/images`, { query: { storeId } });

export const uploadProductImage = (storeId: number, productId: number | string, file: File) => {
  const formData = new FormData();
  formData.append("image", file);

  return uploadFile<{ data: IProductImage }>(`catalog/admin/products/${productId}/images`, formData, { storeId });
};

export const deleteProductImage = (storeId: number, productId: number | string, imageId: number) =>
  request<null>(`catalog/admin/products/${productId}/images/${imageId}`, {
    method: "DELETE",
    query: { storeId },
  });
