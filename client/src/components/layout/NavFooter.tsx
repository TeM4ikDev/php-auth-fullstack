import { useRoutes } from "@/hooks/useRoutes";
import { isRouteActive } from "@/types/pagesConfig";
import { cn } from "@/utils/cn";
import { NavLink } from "react-router-dom";

/** Нижняя навигация только для телефонов — на широких экранах ссылки находятся в шапке */
export const NavFooter = () => {
    const { headerRoutes, pathname } = useRoutes();

    return (
        <nav
            className="sticky bottom-0 z-40 flex w-full border-t border-surface-border bg-surface/95 backdrop-blur-sm md:hidden"
            style={{ paddingBottom: "var(--safe-area-inset-bottom)" }}
        >
            {headerRoutes.map(({ path, icon: Icon, label }) => (
                <NavLink
                    key={path}
                    to={path}
                    className={cn(
                        "flex min-w-0 flex-1 flex-col items-center gap-1 py-2.5 text-xs font-bold",
                        isRouteActive(path, pathname) ? "text-primary" : "text-text-secondary"
                    )}
                >
                    {Icon && <Icon className="h-5 w-5" />}
                    <span className="max-w-full truncate">{label}</span>
                </NavLink>
            ))}
        </nav>
    );
};
