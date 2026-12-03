import { CartButton } from "@/components/cart/CartButton";
import { Logo } from "@/components/layout/Logo";
import { UserMenu } from "@/components/layout/UserMenu";
import { Button } from "@/components/ui/Button";
import { Skeleton } from "@/components/ui/Skeleton";
import { useRoutes } from "@/hooks/useRoutes";
import { useStore } from "@/store/root.store";
import { isRouteActive, RoutesConfig } from "@/types/pagesConfig";
import { cn } from "@/utils/cn";
import { observer } from "mobx-react-lite";
import { NavLink, useNavigate } from "react-router-dom";
import { toast } from "react-toastify";

const HeaderSkeleton = () => (
    <div role="status" aria-busy="true" className="flex items-center gap-3">
        <Skeleton className="h-10 w-28 rounded-full" />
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
        <header className="sticky top-0 z-40 w-full shrink-0 border-b border-surface-border bg-surface/80 backdrop-blur-md">
            <div className="mx-auto flex h-16 w-full max-w-6xl items-center justify-between gap-4 px-4 md:grid md:grid-cols-[1fr_auto_1fr] md:px-6">
                <div className="flex justify-self-start">
                    <Logo />
                </div>

                <nav className="hidden items-center gap-1 rounded-full border border-surface-border bg-surface-raised/70 p-1 md:flex">
                    {headerRoutes.map(({ path, label }) => (
                        <NavLink
                            key={path}
                            to={path}
                            className={cn(
                                "rounded-full px-4 py-1.5 text-sm font-bold transition-colors",
                                isRouteActive(path, pathname)
                                    ? "bg-primary text-primary-contrast"
                                    : "text-text-secondary hover:bg-surface-overlay hover:text-text-primary"
                            )}
                        >
                            {label}
                        </NavLink>
                    ))}
                </nav>

                <div className="flex min-w-0 items-center gap-2 justify-self-end sm:gap-3">
                    <CartButton />
                    {isLoading ? (
                        <HeaderSkeleton />
                    ) : isAuth ? (
                        <UserMenu onLogout={handleLogout} />
                    ) : (
                        <>
                            <Button text="Sign in" color="ghost" widthMin routeKey="LOGIN" className="rounded-full" />
                            <Button text="Sign up" widthMin routeKey="REGISTER" className="hidden rounded-full sm:flex" />
                        </>
                    )}
                </div>
            </div>
        </header>
    );
});
