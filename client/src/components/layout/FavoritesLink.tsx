import { Button } from "@/components/ui/Button";
import { useStore } from "@/store/root.store";
import { Heart } from "lucide-react";
import { observer } from "mobx-react-lite";

export const FavoritesLink = observer(() => {
    const { favoritesStore } = useStore();
    const { count } = favoritesStore;

    return (
        <span className="relative flex shrink-0">
            <Button
                color="secondary"
                routeKey="FAVORITES"
                className="!h-10 !w-10 rounded-full !p-0"
                ariaLabel={count > 0 ? `Favorites, ${count} saved` : "Favorites"}
                icon={<Heart className="h-4 w-4" />}
            />
            {count > 0 && (
                <span className="pointer-events-none absolute -top-2 -right-2 z-20 flex h-5 min-w-5 items-center justify-center rounded-full bg-error px-1.5 text-xs leading-none text-primary-contrast ring-2 ring-surface tabular-nums">
                    {count > 99 ? "99+" : count}
                </span>
            )}
        </span>
    );
});
