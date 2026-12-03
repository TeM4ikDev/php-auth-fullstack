import { useStore } from "@/store/root.store";
import type { IProductSummary } from "@/types/catalog";
import { cn } from "@/utils/cn";
import { motion } from "framer-motion";
import { Heart } from "lucide-react";
import { observer } from "mobx-react-lite";

export const FavoriteButton = observer(({ product, className }: { product: IProductSummary; className?: string }) => {
    const { favoritesStore } = useStore();
    const isSaved = favoritesStore.has(product.id);

    return (
        <motion.button
            type="button"
            aria-pressed={isSaved}
            aria-label={isSaved ? `Remove ${product.name} from favorites` : `Add ${product.name} to favorites`}
            whileTap={{ scale: 0.8 }}
            onClick={() => favoritesStore.toggle({ productId: product.id, storeId: product.storeId })}
            className={cn(
                "flex h-9 w-9 items-center justify-center rounded-full border border-surface-border-strong bg-surface/80 shadow-lg backdrop-blur-sm transition-colors hover:border-error",
                className
            )}
        >
            <motion.span
                key={String(isSaved)}
                className="flex"
                initial={{ scale: 0.5 }}
                animate={{ scale: 1 }}
                transition={{ type: "spring", stiffness: 500, damping: 15 }}
            >
                <Heart aria-hidden className={cn("h-4 w-4", isSaved ? "fill-error text-error" : "text-text-primary")} />
            </motion.span>
        </motion.button>
    );
});
