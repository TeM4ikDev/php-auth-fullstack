import { orderService } from "@/services/order.service";
import { getErrorMessage } from "@/utils/handleError";
import { useState } from "react";
import { toast } from "react-toastify";

export const useCancelOrder = (onCancelled: () => void) => {
    const [isCancelling, setIsCancelling] = useState(false);

    const cancel = async (id: string) => {
        setIsCancelling(true);

        try {
            await orderService.cancel(id);
            toast.success("Order cancelled");
            onCancelled();
        } catch (error) {
            toast.error(getErrorMessage(error, "Failed to cancel the order"));
        } finally {
            setIsCancelling(false);
        }
    };

    return { cancel, isCancelling };
};
