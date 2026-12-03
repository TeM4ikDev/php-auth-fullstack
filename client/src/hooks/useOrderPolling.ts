import { orderService } from "@/services/order.service";
import { OrderStatuses, type IOrder } from "@/types/order";
import { getErrorMessage } from "@/utils/handleError";
import { isMoving, isTransient } from "@/utils/orders";
import { useEffect, useState } from "react";

const FAST_MS = 1500;
const SLOW_MS = 5000;
const DELIVERY_MS = 7000;
const STALL_MS = 30_000;
const CONFIRMATION_STALL_MS = 60_000;

interface Snapshot {
    id: string;
    order: IOrder | null;
    error: string | null;
    stalled: boolean;
}

const nextDelay = ({ status, stage }: IOrder, awaitingConfirmation: boolean): number | null => {
    if (isTransient(status)) return FAST_MS;
    if (status === OrderStatuses.PaymentPending) return awaitingConfirmation ? FAST_MS : SLOW_MS;
    if (isMoving(stage)) return DELIVERY_MS;

    return null;
};

export const useOrderPolling = (id: string | undefined, awaitingConfirmation: boolean) => {
    const [snapshot, setSnapshot] = useState<Snapshot | null>(null);
    const [attempt, setAttempt] = useState(0);

    useEffect(() => {
        if (!id) return;

        let cancelled = false;
        let timer: ReturnType<typeof setTimeout> | undefined;
        const startedAt = Date.now();
        const stallAfter = awaitingConfirmation ? CONFIRMATION_STALL_MS : STALL_MS;

        const poll = async () => {
            try {
                const order = await orderService.get(id);
                if (cancelled) return;

                const delay = nextDelay(order, awaitingConfirmation);
                const stalled = delay === FAST_MS && Date.now() - startedAt > stallAfter;
                setSnapshot({ id, order, error: null, stalled });

                if (delay !== null && !stalled) timer = setTimeout(poll, delay);
            } catch (error) {
                if (cancelled) return;
                const message = getErrorMessage(error, "Failed to load the order");
                setSnapshot((current) => ({ id, order: current?.id === id ? current.order : null, error: message, stalled: false }));
            }
        };

        poll();

        return () => {
            cancelled = true;
            clearTimeout(timer);
        };
    }, [id, awaitingConfirmation, attempt]);

    const current = snapshot?.id === id ? snapshot : null;

    return {
        order: current?.order ?? null,
        error: current?.error ?? null,
        isStalled: current?.stalled ?? false,
        isLoading: !current,
        reload: () => setAttempt((value) => value + 1),
    };
};
