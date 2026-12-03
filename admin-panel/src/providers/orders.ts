import type { BaseRecord, DataProvider } from "@refinedev/core";
import type { IDeliveryAdvance, IOrder } from "../types/orders";
import { API_URL } from "./constants";
import { request } from "./http";

const DEFAULT_PAGE_SIZE = 20;

const unsupported = (operation: string) => () => {
  throw new Error(`[ordersDataProvider] ${operation} is not supported by this API.`);
};

export const ordersDataProvider: DataProvider = {
  getApiUrl: () => API_URL,

  getList: async <TData extends BaseRecord = BaseRecord>({
    pagination,
    filters,
  }: Parameters<NonNullable<DataProvider["getList"]>>[0]) => {
    const status = filters?.find((filter) => "field" in filter && filter.field === "status");

    return request<{ data: TData[]; total: number }>("orders", {
      query: {
        page: pagination?.currentPage ?? 1,
        perPage: pagination?.pageSize ?? DEFAULT_PAGE_SIZE,
        status: status && "value" in status ? (status.value as string | undefined) : undefined,
      },
    });
  },

  getOne: async <TData extends BaseRecord = BaseRecord>({ id }: Parameters<NonNullable<DataProvider["getOne"]>>[0]) => {
    return request<{ data: TData }>(`orders/${id}`);
  },

  create: unsupported("create"),
  update: unsupported("update"),
  deleteOne: unsupported("deleteOne"),
};

export const advanceDelivery = (orderId: string, body: IDeliveryAdvance) =>
  request<{ data: IOrder }>(`orders/${orderId}/delivery`, { method: "POST", body });
