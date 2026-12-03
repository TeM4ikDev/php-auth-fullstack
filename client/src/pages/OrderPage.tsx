import { PageContainer } from "@/components/layout/PageContainer";
import { CancelOrderButton } from "@/components/orders/CancelOrderButton";
import { OrderItems } from "@/components/orders/OrderItems";
import { OrderStatusBadge } from "@/components/orders/OrderStatusBadge";
import { OrderTimeline } from "@/components/orders/OrderTimeline";
import { TrackingNumber } from "@/components/orders/TrackingNumber";
import { Button } from "@/components/ui/Button";
import { useOrderProducts } from "@/hooks/useOrderProducts";
import { useOrderPolling } from "@/hooks/useOrderPolling";
import { useStore } from "@/store/root.store";
import { UserRoles } from "@/types";
import { OrderStatuses } from "@/types/order";
import { RoutesConfig } from "@/types/pagesConfig";
import { describeFailure, describeRefund, isAbandoned, isCancellable, isTransient, shortOrderId } from "@/utils/orders";
import { observer } from "mobx-react-lite";
import { useNavigate, useParams } from "react-router-dom";

export const OrderPage = observer(() => {
    const { id } = useParams<{ id: string }>();
    const navigate = useNavigate();
    const { cartStore, userStore: { user } } = useStore();
    const { order, error, isLoading, reload } = useOrderPolling(id, false);

    const products = useOrderProducts(order?.storeId, order?.items.map((item) => item.productId) ?? []);
    const isOwner = !!order && String(order.userId) === user?.id;
    const isAdmin = user?.role === UserRoles.Admin;

    const orderAgain = () => {
        if (!order) return;

        cartStore.replaceWithOrder(order.storeId, order.currency, order.items, products);
        navigate(RoutesConfig.CART.path);
    };

    const failure = order ? describeFailure(order) : null;
    const refund = order ? describeRefund(order) : null;

    return (
        <PageContainer returnPage loading={isLoading && !error} itemsStart className="mx-auto max-w-2xl gap-6">
            {error && !order && (
                <div className="flex flex-col items-start gap-3">
                    <p role="alert" className="text-sm font-normal text-text-secondary">
                        {error}
                    </p>
                    <Button text="Try again" color="secondary" widthMin onClick={reload} />
                </div>
            )}

            {order && (
                <>
                    <header className="flex flex-col gap-3">
                        <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
                            <h1 className="text-3xl font-black tabular-nums md:text-4xl">Order {shortOrderId(order.id)}</h1>
                            <OrderStatusBadge order={order} />
                        </div>
                        <p className="text-sm font-normal text-text-secondary">
                            Placed {new Date(order.createdAt).toLocaleString("en-US", { dateStyle: "medium", timeStyle: "short" })}
                            {!isOwner && `, ${order.userEmail}`}
                        </p>
                        {isTransient(order.status) && (
                            <p className="text-sm font-normal text-text-secondary">We are reserving the items. This page updates by itself.</p>
                        )}
                        {failure && <p className="text-sm font-normal text-error-soft">{failure}</p>}
                        {refund && <p className="text-sm font-normal text-text-secondary">{refund}</p>}
                    </header>

                    {order.trackingNumber && <TrackingNumber value={order.trackingNumber} />}

                    <OrderTimeline order={order} />

                    <OrderItems order={order} products={products} />

                    <div className="flex flex-wrap items-center gap-3">
                        {isOwner && order.status === OrderStatuses.PaymentPending && (
                            <Button text="Pay now" widthMin href={RoutesConfig.ORDER_PAY.path.replace(":id", order.id)} />
                        )}
                        {(isOwner || isAdmin) && isCancellable(order.status) && <CancelOrderButton orderId={order.id} isPaid={order.status === OrderStatuses.Confirmed} onCancelled={reload} />}
                        {isOwner && isAbandoned(order.status) && <Button text="Order again" color="secondary" widthMin onClick={orderAgain} />}
                    </div>
                </>
            )}
        </PageContainer>
    );
});
