import { orderService } from "@/services/order.service";
import { useStore } from "@/store/root.store";
import { RoutesConfig } from "@/types/pagesConfig";
import { getErrorMessage } from "@/utils/handleError";
import { useState } from "react";
import { useNavigate } from "react-router-dom";
import { toast } from "react-toastify";

export const useCheckout = () => {
    const { cartStore } = useStore();
    const navigate = useNavigate();
    const [isSubmitting, setIsSubmitting] = useState(false);

    const submit = async () => {
        setIsSubmitting(true);

        try {
            const order = await orderService.create(cartStore.checkoutPayload(), cartStore.checkoutKey());
            cartStore.clear();
            navigate(RoutesConfig.ORDER_PAY.path.replace(":id", order.id));
        } catch (error) {
            toast.error(getErrorMessage(error, "Failed to place the order"));
        } finally {
            setIsSubmitting(false);
        }
    };

    return { submit, isSubmitting };
};
