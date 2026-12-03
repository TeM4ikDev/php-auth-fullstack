import { CartButton } from "@/components/cart/CartButton";
import { CatalogMenu } from "@/components/layout/CatalogMenu";
import { FavoritesLink } from "@/components/layout/FavoritesLink";
import { HeaderSearch } from "@/components/layout/HeaderSearch";
import { Logo } from "@/components/layout/Logo";
import { UserMenu } from "@/components/layout/UserMenu";
import { Button } from "@/components/ui/Button";
import { Skeleton } from "@/components/ui/Skeleton";
import { useCategoryTree } from "@/hooks/useCategoryTree";
import { useDismiss } from "@/hooks/useDismiss";
import { useRoutes } from "@/hooks/useRoutes";
import { useStore } from "@/store/root.store";
import { isRouteActive, RoutesConfig } from "@/types/pagesConfig";
import { categoryLink } from "@/utils/catalogLinks";
import { cn } from "@/utils/cn";
import { AnimatePresence, MotionConfig, motion } from "framer-motion";
import { LayoutGrid, X } from "lucide-react";
import { observer } from "mobx-react-lite";
import { useCallback, useRef, useState } from "react";
import { Link, NavLink, useLocation, useNavigate } from "react-router-dom";
import { toast } from "react-toastify";

const HeaderSkeleton = () => (
    <div role="status" aria-busy="true" className="flex items-center gap-3">
        <Skeleton className="h-10 w-10 rounded-full lg:w-28" />
        <span className="sr-only">Loading profile</span>
    </div>
);

export const Header = observer(() => {
    const { userStore } = useStore();
    const { isAuth, isLoading } = userStore;
    const { headerRoutes, pathname } = useRoutes();
    const { key } = useLocation();
    const navigate = useNavigate();
    const { storeId, categories } = useCategoryTree();
    const [menuOpenedAt, setMenuOpenedAt] = useState<string | null>(null);
    const headerRef = useRef<HTMLElement>(null);
    const isMenuOpen = menuOpenedAt === key;
    const closeMenu = useCallback(() => setMenuOpenedAt(null), []);

    useDismiss(isMenuOpen, headerRef, closeMenu);

    const handleLogout = async () => {
        await userStore.signOut();
        navigate(RoutesConfig.LOGIN.path, { replace: true });
        toast.success("You have been logged out");
    };

    return (
        <MotionConfig reducedMotion="user">
            <header
                ref={headerRef}
                className={cn("sticky top-0 w-full shrink-0 border-b border-surface-border bg-surface/90 backdrop-blur-md", isMenuOpen ? "z-50" : "z-40")}
            >
                <div className="mx-auto flex w-full max-w-6xl flex-wrap items-center gap-x-3 gap-y-2 px-4 py-2.5 md:flex-nowrap md:px-6">
                    <Logo />

                    <div className="order-last flex w-full min-w-0 items-center gap-2 md:order-none md:ml-3 md:w-auto md:flex-1">
                        <button
                            type="button"
                            aria-expanded={isMenuOpen}
                            aria-controls="catalog-menu"
                            onClick={() => setMenuOpenedAt(isMenuOpen ? null : key)}
                            className="flex h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-primary px-3 text-sm text-primary-contrast transition-colors hover:bg-primary-hover md:px-4"
                        >
                            {isMenuOpen ? <X aria-hidden className="h-5 w-5" /> : <LayoutGrid aria-hidden className="h-5 w-5" />}
                            <span className="sr-only md:not-sr-only">Categories</span>
                        </button>
                        <HeaderSearch storeId={storeId} className="flex-1" />
                    </div>

                    <div className="ml-auto flex min-w-0 items-center gap-2">
                        <FavoritesLink />
                        <CartButton />
                        {isLoading ? (
                            <HeaderSkeleton />
                        ) : isAuth ? (
                            <UserMenu onLogout={handleLogout} />
                        ) : (
                            <>
                                <Button text="Sign in" color="ghost" widthMin routeKey="LOGIN" className="rounded-full" />
                                <Button text="Sign up" widthMin routeKey="REGISTER" className="hidden rounded-full lg:flex" />
                            </>
                        )}
                    </div>
                </div>

                <div className="mx-auto hidden h-11 w-full max-w-6xl items-center gap-3 px-6 md:flex">
                    <nav aria-label="Pages" className="flex shrink-0 items-center gap-1">
                        {headerRoutes.map(({ path, label }) => (
                            <NavLink
                                key={path}
                                to={path}
                                className={cn(
                                    "rounded-full px-3 py-1 text-sm transition-colors",
                                    isRouteActive(path, pathname) ? "bg-primary/20 text-primary" : "text-text-primary hover:bg-surface-overlay"
                                )}
                            >
                                {label}
                            </NavLink>
                        ))}
                    </nav>
                    <span aria-hidden className="h-5 w-px shrink-0 bg-surface-border-strong" />
                    <nav aria-label="Categories" className="flex min-w-0 items-center gap-4 overflow-x-auto scrollbar-hide">
                        {categories.map((category) => (
                            <Link
                                key={category.id}
                                to={categoryLink(category)}
                                className="text-sm font-normal whitespace-nowrap text-text-secondary transition-colors hover:text-text-primary"
                            >
                                {category.name}
                            </Link>
                        ))}
                    </nav>
                </div>

                <AnimatePresence>{isMenuOpen && <CatalogMenu categories={categories} onSelect={closeMenu} />}</AnimatePresence>
            </header>

            <AnimatePresence>
                {isMenuOpen && (
                    <motion.div
                        aria-hidden
                        onClick={closeMenu}
                        initial={{ opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={{ opacity: 0 }}
                        transition={{ duration: 0.2 }}
                        className="fixed inset-0 z-45 bg-surface-scrim backdrop-blur-md"
                    />
                )}
            </AnimatePresence>
        </MotionConfig>
    );
});
