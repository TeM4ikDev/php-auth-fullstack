import { CartButton } from "@/components/cart/CartButton";
import { Logo } from "@/components/layout/Logo";
import { ProfileHeader } from "@/components/layout/ProfileHeader";
import { Button } from "@/components/ui/Button";
import { Skeleton } from "@/components/ui/Skeleton";
import { useRoutes } from "@/hooks/useRoutes";
import { useStore } from "@/store/root.store";
import { isRouteActive, RoutesConfig } from "@/types/pagesConfig";
import { cn } from "@/utils/cn";
import { LogOut } from "lucide-react";
import { observer } from "mobx-react-lite";
import { NavLink, useNavigate } from "react-router-dom";
import { toast } from "react-toastify";

const HeaderSkeleton = () => (
    <div role="status" aria-busy="true" className="flex items-center gap-3">
        <Skeleton className="h-9 w-9 rounded-full" />
        <Skeleton className="h-9 w-24 rounded-xl" />
        <span className="sr-only">Loading profile</span>
    </div>
);

export const Header = observer(() => {
    const { userStore } = useStore();
    const { isAuth, isLoading } = userStore;
    const { headerRoutes, pathname } = useRoutes();
    const navigate = useNavigate();

    const handleLogout = async () => {
        await userStore.signOut();
        navigate(RoutesConfig.LOGIN.path, { replace: true });
        toast.success("You have been logged out");
    };

    return (
        <header className="sticky top-0 z-40 w-full shrink-0 border-b border-surface-border bg-surface/90 backdrop-blur-sm">
            <div className="mx-auto flex h-16 w-full max-w-6xl items-center gap-8 px-4 md:px-6">
                <Logo />

                <nav className="hidden items-center gap-1 md:flex">
                    {headerRoutes.map(({ path, label }) => (
                        <NavLink
                            key={path}
                            to={path}
                            className={cn(
                                "rounded-lg px-3 py-2 text-sm font-bold transition-colors hover:bg-surface-overlay hover:text-text-primary",
                                isRouteActive(path, pathname) ? "bg-surface-overlay text-text-primary" : "text-text-secondary"
                            )}
                        >
                            {label}
                        </NavLink>
                    ))}
                </nav>

                <div className="ml-auto flex min-w-0 items-center gap-3">
                    <CartButton />
                    {isLoading ? (
                        <HeaderSkeleton />
                    ) : isAuth ? (
                        <>
                            <ProfileHeader />
                            <Button
                                color="secondary"
                                ariaLabel="Log out"
                                icon={<LogOut className="h-4 w-4" />}
                                onClick={handleLogout}
                            />
                        </>
                    ) : (
                        <>
                            <Button text="Sign in" color="ghost" widthMin routeKey="LOGIN" />
                            <Button text="Sign up" widthMin routeKey="REGISTER" />
                        </>
                    )}
                </div>
            </div>
        </header>
    );
});
