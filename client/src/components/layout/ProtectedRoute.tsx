import { Loader } from "@/components/layout/Loader";
import { useStore } from "@/store/root.store";
import { RoutesConfig } from "@/types/pagesConfig";
import type { UserRoles } from "@/types";
import { observer } from "mobx-react-lite";
import { useEffect, type ReactNode } from "react";
import { Navigate, useLocation } from "react-router-dom";
import { toast } from "react-toastify";

interface Props {
    children: ReactNode;
    allowedRoles: UserRoles[];
}

export const ProtectedRoute = observer(({ children, allowedRoles }: Props) => {
    const { userStore: { isLoading, userRole } } = useStore();
    const allowed = !!userRole && allowedRoles.includes(userRole);
    const { pathname } = useLocation();

    // Toast in an effect, not in the render body — otherwise StrictMode shows it twice
    useEffect(() => {
        if (!isLoading && userRole && !allowed) {
            toast.error('Insufficient permissions');
        }
    }, [isLoading, userRole, allowed]);

    if (isLoading) {
        return <Loader />;
    }

    if (!allowed) {
        // An unauthenticated visitor is sent to sign in; a signed-in one without the
        // required role goes home, since signing in again would not help.
        return userRole
            ? <Navigate to={RoutesConfig.HOME.path} replace />
            : <Navigate to={RoutesConfig.LOGIN.path} state={{ from: pathname }} replace />;
    }

    return <>{children}</>;
});
