import { useStore } from "@/store/root.store";
import { UserRoles } from "@/types";

export const useCanOrder = (): boolean => {
    const { userStore: { user } } = useStore();

    return !user || user.role === UserRoles.Customer;
};
