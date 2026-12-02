import { CartRow } from "@/components/cart/CartRow";
import { PageContainer } from "@/components/layout/PageContainer";
import { Block } from "@/components/ui/Block";
import { Button } from "@/components/ui/Button";
import { EmptyState } from "@/components/ui/EmptyState";
import { useCanOrder } from "@/hooks/useCanOrder";
import { useCheckout } from "@/hooks/useCheckout";
import { useStore } from "@/store/root.store";
import { RoutesConfig } from "@/types/pagesConfig";
import { formatPrice } from "@/utils/price";
import { ShieldAlert, ShoppingCart } from "lucide-react";
import { observer } from "mobx-react-lite";
import { useNavigate } from "react-router-dom";

export const CartPage = observer(() => {
    const { cartStore, userStore } = useStore();
    const canOrder = useCanOrder();
    const { submit, isSubmitting } = useCheckout();
    const navigate = useNavigate();
    const { items, count, totalMinor, currency } = cartStore;

    if (!canOrder) {
        return (
            <PageContainer>
                <EmptyState
                    icon={ShieldAlert}
                    title="Orders are for customers"
                    description="Admin and analyst accounts cannot place orders."
                    action={<Button text="Back to the catalog" routeKey="CATALOG" widthMin />}
                />
            </PageContainer>
        );
    }

    if (items.length === 0) {
        return (
            <PageContainer>
                <EmptyState
                    icon={ShoppingCart}
                    title="Your cart is empty"
                    description="Add something from the catalog and it will wait for you here."
                    action={<Button text="Open the catalog" routeKey="CATALOG" widthMin />}
                />
            </PageContainer>
        );
    }

    const placeOrder = () => {
        if (!userStore.isAuth) {
            navigate(RoutesConfig.LOGIN.path, { state: { from: RoutesConfig.CART.path } });

            return;
        }

        submit();
    };

    return (
        <PageContainer title="Cart" itemsStart className="gap-6">
            <div className="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <ul className="border-t border-surface-border">
                    {items.map((item) => (
                        <CartRow
                            key={item.productId}
                            item={item}
                            onQuantityChange={(quantity) => cartStore.setQuantity(item.productId, quantity)}
                            onRemove={() => cartStore.remove(item.productId)}
                        />
                    ))}
                </ul>

                <Block className="gap-4 p-5 lg:sticky lg:top-20">
                    <div className="flex items-baseline justify-between gap-3">
                        <span className="text-sm text-text-secondary">Estimated total, {count} items</span>
                        <span className="text-2xl font-black tabular-nums">{formatPrice(totalMinor, currency)}</span>
                    </div>
                    <p className="text-xs font-normal leading-5 text-text-secondary">
                        The final price is set when the order is created. You pay for it on the next step.
                    </p>
                    <Button
                        text={userStore.isAuth ? "Place order" : "Sign in to place the order"}
                        loading={isSubmitting}
                        onClick={placeOrder}
                    />
                </Block>
            </div>
        </PageContainer>
    );
});
