import { catalogService } from "@/services/catalog.service";
import { useStore } from "@/store/root.store";
import { getErrorMessage } from "@/utils/handleError";
import { useEffect, useState } from "react";
import { toast } from "react-toastify";

export const useAssistant = () => {
    const { assistantStore, userStore } = useStore();
    const [storeId, setStoreId] = useState<number | null>(null);
    const userId = userStore.user ? Number(userStore.user.id) : null;

    useEffect(() => {
        if (userId !== null) void assistantStore.open(userId);
    }, [assistantStore, userId]);

    useEffect(() => {
        let cancelled = false;

        catalogService
            .getStores()
            .then(([store]) => {
                if (!cancelled && store) setStoreId(store.id);
            })
            .catch((error: unknown) => toast.error(getErrorMessage(error, "Failed to load the store")));

        return () => {
            cancelled = true;
        };
    }, []);

    return { assistant: assistantStore, storeId };
};
