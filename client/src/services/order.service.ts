import type { ICreateOrderPayload, IOrder, IOrderList, IOrderListFilter } from "@/types/order";
import { apiConfig } from "@/types/pagesConfig";

class OrderService {
    private instance = apiConfig.orders.baseInstance;

    async create(payload: ICreateOrderPayload, idempotencyKey: string): Promise<IOrder> {
        const { data } = await this.instance.post<{ data: IOrder }>(apiConfig.orders.root, payload, {
            headers: { "Idempotency-Key": idempotencyKey },
        });
        return data.data;
    }

    async list(filter: IOrderListFilter = {}): Promise<IOrderList> {
        const { data } = await this.instance.get<IOrderList>(apiConfig.orders.root, {
            params: { page: filter.page, perPage: filter.perPage, status: filter.status },
        });
        return data;
    }

    async get(id: string): Promise<IOrder> {
        const { data } = await this.instance.get<{ data: IOrder }>(`${apiConfig.orders.root}/${id}`);
        return data.data;
    }

    async cancel(id: string): Promise<IOrder> {
        const { data } = await this.instance.post<{ data: IOrder }>(`${apiConfig.orders.root}/${id}/cancel`);
        return data.data;
    }
}

export const orderService = new OrderService();
