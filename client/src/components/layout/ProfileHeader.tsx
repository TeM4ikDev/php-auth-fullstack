import { useStore } from "@/store/root.store";
import { RoutesConfig } from "@/types/pagesConfig";
import { User } from "lucide-react";
import { observer } from "mobx-react-lite";
import { NavLink } from "react-router-dom";

export const ProfileHeader = observer(() => {
    const { userStore: { user } } = useStore();
    const name = user?.name || "User";

    return (
        <NavLink to={RoutesConfig.PROFILE.path} className="flex min-w-0 items-center gap-2.5" aria-label={name}>
            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-surface-border-strong bg-surface-raised">
                <User className="h-4 w-4 text-text-secondary" />
            </span>
            <span className="hidden min-w-0 flex-col sm:flex">
                <span className="truncate text-sm font-bold leading-5">{name}</span>
                {user?.email && <span className="truncate text-xs text-text-secondary">{user.email}</span>}
            </span>
        </NavLink>
    );
});
