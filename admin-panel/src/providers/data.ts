import type { BaseRecord, DataProvider } from "@refinedev/core";
import { API_URL } from "./constants";
import { request } from "./http";
import type { IUser } from "../types";

type ListResponse<TData> = { data: TData[]; total: number };

const unsupported = (operation: string) => () => {
  throw new Error(`[dataProvider] ${operation} is not supported by this API.`);
};

export const dataProvider: DataProvider = {
  getApiUrl: () => API_URL,

  getList: async <TData extends BaseRecord = BaseRecord>({
    pagination,
    filters,
  }: Parameters<NonNullable<DataProvider["getList"]>>[0]) => {
    const search = filters?.find((filter) => "field" in filter && filter.field === "search");

    return request<ListResponse<TData>>("admin/users", {
      query: {
        page: pagination?.currentPage ?? 1,
        perPage: pagination?.pageSize ?? 20,
        search: search && "value" in search ? (search.value as string) : undefined,
      },
    });
  },

  getOne: async <TData extends BaseRecord = BaseRecord>({
    id,
  }: Parameters<NonNullable<DataProvider["getOne"]>>[0]) => {
    return { data: await request<TData>(`admin/users/${id}`) };
  },

  update: async <TData extends BaseRecord = BaseRecord>({
    id,
    variables,
  }: Parameters<NonNullable<DataProvider["update"]>>[0]) => {
    return { data: await request<TData>(`admin/users/${id}`, { method: "PATCH", body: variables }) };
  },

  create: unsupported("create"),
  deleteOne: unsupported("deleteOne"),
};

export const setUserBanned = (id: string, banned: boolean) =>
  request<IUser>(`admin/users/${id}/ban`, { method: "POST", body: { banned } });

export const setUserRole = (id: string, role: string) =>
  request<IUser>(`admin/users/${id}/role`, { method: "POST", body: { role } });

export const notificationsDataProvider: DataProvider = {
  getApiUrl: () => API_URL,

  getList: async <TData extends BaseRecord = BaseRecord>({
    pagination,
  }: Parameters<NonNullable<DataProvider["getList"]>>[0]) => {
    return request<ListResponse<TData>>("notifications", {
      query: {
        page: pagination?.currentPage ?? 1,
        perPage: pagination?.pageSize ?? 20,
      },
    });
  },

  getOne: async <TData extends BaseRecord = BaseRecord>({
    id,
  }: Parameters<NonNullable<DataProvider["getOne"]>>[0]) => {
    return { data: await request<TData>(`notifications/${id}`) };
  },

  create: unsupported("create"),
  update: unsupported("update"),
  deleteOne: unsupported("deleteOne"),
};
