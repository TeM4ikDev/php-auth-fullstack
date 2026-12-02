import { QuantityStepper } from "@/components/cart/QuantityStepper";
import { Button } from "@/components/ui/Button";
import { showToast } from "@/components/ui/Toast";
import { useCanOrder } from "@/hooks/useCanOrder";
import { MAX_QUANTITY } from "@/store/cart.store";
import { useStore } from "@/store/root.store";
import type { IProductSummary } from "@/types/catalog";
import { RoutesConfig } from "@/types/pagesConfig";
import { cn } from "@/utils/cn";
import { toCartProduct } from "@/utils/cart";
import { AnimatePresence, motion } from "framer-motion";
import { Minus, Plus, ShoppingCart, Trash2 } from "lucide-react";
import { observer } from "mobx-react-lite";
import { Link } from "react-router-dom";

const ICON_TRANSITION = { type: "spring", stiffness: 500, damping: 30 } as const;

interface Props {
    product: IProductSummary;
    variant: "icon" | "full";
    className?: string;
}

export const AddToCartButton = observer(({ product, variant, className }: Props) => {
    const { cartStore } = useStore();
    const canOrder = useCanOrder();
    const quantity = cartStore.quantityOf(product.id);

    if (!canOrder) return null;

    const add = () => {
        if (cartStore.add(toCartProduct(product))) {
            if (variant === "full" && quantity === 0) {
                showToast("Added to cart");
            }
        } else {
            showToast("The cart is full", "error");
        }
    };

    if (variant === "icon") {
        return (
            <div className={cn("flex h-9 items-center justify-end", className)}>
                <AnimatePresence mode="wait" initial={false}>
                    {quantity === 0 ? (
                        <motion.button
                            key="add"
                            type="button"
                            onClick={add}
                            aria-label={`Add ${product.name} to the cart`}
                            initial={{ opacity: 0, scale: 0.6 }}
                            animate={{ opacity: 1, scale: 1 }}
                            exit={{ opacity: 0, scale: 0.6 }}
                            whileTap={{ scale: 0.9 }}
                            transition={ICON_TRANSITION}
                            className="flex h-9 w-9 items-center justify-center rounded-full border border-surface-border-strong bg-surface/80 text-text-primary shadow-lg backdrop-blur-sm transition-colors hover:border-primary hover:bg-primary hover:text-primary-contrast"
                        >
                            <Plus aria-hidden className="h-4 w-4" />
                        </motion.button>
                    ) : (
                        <motion.div
                            key="stepper"
                            initial={{ opacity: 0, scale: 0.6 }}
                            animate={{ opacity: 1, scale: 1 }}
                            exit={{ opacity: 0, scale: 0.6 }}
                            transition={ICON_TRANSITION}
                            className="flex h-9 items-center overflow-hidden rounded-full border border-primary bg-primary text-primary-contrast shadow-lg"
                        >
                            <button
                                type="button"
                                onClick={() => cartStore.setQuantity(product.id, quantity - 1)}
                                aria-label={quantity === 1 ? `Remove ${product.name} from the cart` : `Remove one ${product.name} from the cart`}
                                className="flex h-9 w-8 items-center justify-center transition-colors hover:bg-black/20 active:bg-black/30"
                            >
                                {quantity === 1 ? <Trash2 aria-hidden className="h-4 w-4" /> : <Minus aria-hidden className="h-4 w-4" />}
                            </button>
                            <span aria-live="polite" className="relative flex h-9 min-w-6 items-center justify-center overflow-hidden text-sm tabular-nums">
                                <AnimatePresence mode="popLayout" initial={false}>
                                    <motion.span
                                        key={quantity}
                                        initial={{ y: 10, opacity: 0 }}
                                        animate={{ y: 0, opacity: 1 }}
                                        exit={{ y: -10, opacity: 0 }}
                                        transition={{ duration: 0.15 }}
                                    >
                                        {quantity}
                                    </motion.span>
                                </AnimatePresence>
                            </span>
                            <button
                                type="button"
                                onClick={add}
                                disabled={quantity >= MAX_QUANTITY}
                                aria-label={`Add another ${product.name} to the cart`}
                                className="flex h-9 w-8 items-center justify-center transition-colors hover:bg-black/20 active:bg-black/30 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <Plus aria-hidden className="h-4 w-4" />
                            </button>
                        </motion.div>
                    )}
                </AnimatePresence>
            </div>
        );
    }

    if (quantity === 0) {
        return <Button text="Add to cart" icon={<ShoppingCart className="h-4 w-4" />} widthMin className={className} onClick={add} />;
    }

    return (
        <div className={cn("flex flex-wrap items-center gap-3", className)}>
            <QuantityStepper value={quantity} max={MAX_QUANTITY} onChange={(next) => cartStore.setQuantity(product.id, next)} />
            <span className="text-sm text-text-secondary">in the cart</span>
            <Link to={RoutesConfig.CART.path} className="text-sm text-primary hover:underline">
                Go to cart
            </Link>
        </div>
    );
});
