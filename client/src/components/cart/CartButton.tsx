import { Button } from "@/components/ui/Button";
import { useCanOrder } from "@/hooks/useCanOrder";
import { useStore } from "@/store/root.store";
import { ShoppingCart } from "lucide-react";
import { AnimatePresence, motion } from "framer-motion";
import { observer } from "mobx-react-lite";

export const CartButton = observer(() => {
    const { cartStore } = useStore();
    const canOrder = useCanOrder();
    const { count } = cartStore;

    if (!canOrder) return null;

    return (
        <span className="relative flex shrink-0">
            <Button
                color="secondary"
                routeKey="CART"
                className="!h-10 !w-10 rounded-full !p-0"
                ariaLabel={count > 0 ? `Cart, ${count} items` : "Cart"}
                icon={<ShoppingCart className="h-4 w-4" />}
            />
            <AnimatePresence initial={false}>
                {count > 0 && (
                    <motion.span
                        key={count}
                        initial={{ scale: 0.4, opacity: 0 }}
                        animate={{ scale: 1, opacity: 1 }}
                        exit={{ scale: 0.4, opacity: 0 }}
                        transition={{ type: "spring", stiffness: 500, damping: 22 }}
                        className="pointer-events-none absolute -top-2 -right-2 flex h-5 min-w-5 items-center justify-center rounded-full bg-primary px-1.5 text-xs leading-none text-primary-contrast ring-2 ring-surface tabular-nums"
                    >
                        {count > 99 ? "99+" : count}
                    </motion.span>
                )}
            </AnimatePresence>
        </span>
    );
});
