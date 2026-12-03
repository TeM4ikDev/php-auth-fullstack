import { useStore } from "@/store/root.store";
import { RoutesConfig } from "@/types/pagesConfig";
import { cn } from "@/utils/cn";
import { AnimatePresence, motion } from "framer-motion";
import { ChevronDown, LogOut, Receipt, User } from "lucide-react";
import { observer } from "mobx-react-lite";
import { useEffect, useRef, useState, type ReactNode } from "react";
import { NavLink } from "react-router-dom";

interface Props {
    onLogout: () => void;
}

const itemClass = "flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm transition-colors hover:bg-surface-overlay";

const MenuLink = ({ to, icon, children, onSelect }: { to: string; icon: ReactNode; children: ReactNode; onSelect: () => void }) => (
    <NavLink to={to} role="menuitem" onClick={onSelect} className={itemClass}>
        <span className="flex text-text-secondary">{icon}</span>
        {children}
    </NavLink>
);

export const UserMenu = observer(({ onLogout }: Props) => {
    const { userStore: { user } } = useStore();
    const [isOpen, setIsOpen] = useState(false);
    const rootRef = useRef<HTMLDivElement>(null);
    const name = user?.name || "User";

    useEffect(() => {
        if (!isOpen) return;

        const onPointerDown = (event: PointerEvent) => {
            if (!rootRef.current?.contains(event.target as Node)) setIsOpen(false);
        };
        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === "Escape") setIsOpen(false);
        };

        document.addEventListener("pointerdown", onPointerDown);
        document.addEventListener("keydown", onKeyDown);

        return () => {
            document.removeEventListener("pointerdown", onPointerDown);
            document.removeEventListener("keydown", onKeyDown);
        };
    }, [isOpen]);

    const close = () => setIsOpen(false);

    return (
        <div ref={rootRef} className="relative min-w-0">
            <button
                type="button"
                onClick={() => setIsOpen((current) => !current)}
                aria-haspopup="menu"
                aria-expanded={isOpen}
                aria-label={name}
                className={cn(
                    "flex h-10 min-w-0 items-center gap-2 rounded-full border border-surface-border-strong bg-surface-overlay py-1 pr-1 pl-1 transition-colors hover:bg-surface-border sm:pr-3",
                    isOpen && "bg-surface-border"
                )}
            >
                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary text-sm text-primary-contrast">
                    {name.charAt(0).toUpperCase()}
                </span>
                <span className="hidden max-w-32 truncate text-sm sm:block">{name}</span>
                <ChevronDown aria-hidden className={cn("hidden h-4 w-4 shrink-0 text-text-secondary transition-transform sm:block", isOpen && "rotate-180")} />
            </button>

            <AnimatePresence>
                {isOpen && (
                    <motion.div
                        role="menu"
                        initial={{ opacity: 0, y: -6, scale: 0.97 }}
                        animate={{ opacity: 1, y: 0, scale: 1 }}
                        exit={{ opacity: 0, y: -6, scale: 0.97 }}
                        transition={{ duration: 0.14 }}
                        className="absolute top-full right-0 z-50 mt-2 w-64 origin-top-right rounded-2xl border border-surface-border-strong bg-surface-raised p-1.5 shadow-2xl"
                    >
                        <div className="flex flex-col gap-0.5 px-3 pt-2 pb-3">
                            <span className="truncate text-sm">{name}</span>
                            {user?.email && <span className="truncate text-xs font-normal text-text-secondary">{user.email}</span>}
                        </div>
                        <div className="flex flex-col gap-0.5 border-t border-surface-border pt-1.5">
                            <MenuLink to={RoutesConfig.PROFILE.path} icon={<User className="h-4 w-4" />} onSelect={close}>
                                Profile
                            </MenuLink>
                            <MenuLink to={RoutesConfig.ORDERS.path} icon={<Receipt className="h-4 w-4" />} onSelect={close}>
                                Orders
                            </MenuLink>
                            <button
                                type="button"
                                role="menuitem"
                                onClick={() => {
                                    close();
                                    onLogout();
                                }}
                                className={cn(itemClass, "text-error-soft")}
                            >
                                <LogOut aria-hidden className="h-4 w-4" />
                                Log out
                            </button>
                        </div>
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
});
