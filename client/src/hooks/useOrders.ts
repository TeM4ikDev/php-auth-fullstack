import { orderService } from "@/services/order.service";
import type { IOrder, IOrderListFilter } from "@/types/order";
import { getErrorMessage } from "@/utils/handleError";
import { useEffect, useState } from "react";
import { toast } from "react-toastify";

interface Loaded {
    key: string;
    orders: IOrder[];
    total: number;
}

export const useOrders = (filter: IOrderListFilter) => {
    const [loaded, setLoaded] = useState<Loaded | null>(null);
    const key = JSON.stringify(filter);

    useEffect(() => {
        let cancelled = false;

        orderService
            .list(JSON.parse(key) as IOrderListFilter)
            .then(({ data, total }) => {
                if (!cancelled) setLoaded({ key, orders: data, total });
            })
            .catch((error) => {
                if (cancelled) return;
                toast.error(getErrorMessage(error, "Failed to load the orders"));
                setLoaded({ key, orders: [], total: 0 });
            });

        return () => {
            cancelled = true;
        };
    }, [key]);

    return {
        orders: loaded?.orders ?? [],
        total: loaded?.total ?? 0,
        isLoading: !loaded,
        isRefreshing: !!loaded && loaded.key !== key,
    };
};
