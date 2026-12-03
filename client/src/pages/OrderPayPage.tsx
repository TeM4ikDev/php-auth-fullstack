import { AuthLayout } from "@/components/layout/AuthLayout";
import { Loader } from "@/components/layout/Loader";
import { CancelOrderButton } from "@/components/orders/CancelOrderButton";
import { PaymentCountdown } from "@/components/orders/PaymentCountdown";
import { PaymentSection } from "@/components/orders/PaymentSection";
import { Button } from "@/components/ui/Button";
import { useOrderPolling } from "@/hooks/useOrderPolling";
import { useStore } from "@/store/root.store";
import { OrderStatuses, type IOrder } from "@/types/order";
import { RoutesConfig } from "@/types/pagesConfig";
import { describeFailure, isAbandoned, isTransient, shortOrderId } from "@/utils/orders";
import { formatPrice } from "@/utils/price";
import { observer } from "mobx-react-lite";
import { useState, type ReactNode } from "react";
import { Navigate, useNavigate, useParams } from "react-router-dom";

const Notice = ({ children }: { children: ReactNode }) => <p className="text-sm font-normal leading-6 text-text-secondary">{children}</p>;

export const OrderPayPage = observer(() => {
    const { id } = useParams<{ id: string }>();
    const navigate = useNavigate();
    const { cartStore, userStore: { user } } = useStore();
    const [hasPaid, setHasPaid] = useState(false);
    const { order, error, isLoading, isStalled, reload } = useOrderPolling(id, hasPaid);

    const orderPath = id ? RoutesConfig.ORDER.path.replace(":id", id) : RoutesConfig.ORDERS.path;

    const orderAgain = (current: IOrder) => {
        cartStore.replaceWithOrder(current.storeId, current.currency, current.items);
        navigate(RoutesConfig.CART.path);
    };

    const content = (current: IOrder): { title: string; body: ReactNode } => {
        const amount = formatPrice(current.totalMinor, current.currency);
        const isOwner = String(current.userId) === user?.id;

        if (isTransient(current.status) && current.status !== OrderStatuses.Paid) {
            return {
                title: "Reserving your items",
                body: isStalled ? (
                    <>
                        <Notice>This is taking longer than usual. You can leave: the order stays in your order history.</Notice>
                        <Button text="Go to the order" color="secondary" widthMin onClick={() => navigate(orderPath)} />
                    </>
                ) : (
                    <>
                        <Loader />
                        <Notice>We are holding the items for you. The payment form appears in a moment.</Notice>
                    </>
                ),
            };
        }

        if (current.status === OrderStatuses.Paid || current.status === OrderStatuses.Confirmed) {
            return {
                title: "Payment received",
                body: (
                    <>
                        <Notice>Thank you. We confirmed the order and sent you an email.</Notice>
                        <Button text="View the order" widthMin onClick={() => navigate(orderPath)} />
                    </>
                ),
            };
        }

        if (current.status === OrderStatuses.PaymentPending) {
            if (hasPaid) {
                return {
                    title: "Confirming the payment",
                    body: isStalled ? (
                        <>
                            <Notice>The payment went through, but the confirmation is slow. The order page shows the result as soon as it arrives.</Notice>
                            <Button text="Go to the order" color="secondary" widthMin onClick={() => navigate(orderPath)} />
                        </>
                    ) : (
                        <>
                            <Loader />
                            <Notice>The payment went through. We are waiting for the bank to confirm it.</Notice>
                        </>
                    ),
                };
            }

            if (!isOwner || !current.clientSecret) {
                return { title: "Payment", body: <Notice>Only the customer who placed this order can pay for it.</Notice> };
            }

            return {
                title: `Pay ${amount}`,
                body: (
                    <>
                        {current.paymentExpiresAt && <PaymentCountdown expiresAt={current.paymentExpiresAt} />}
                        <PaymentSection clientSecret={current.clientSecret} amountLabel={amount} onPaid={() => setHasPaid(true)} />
                        <CancelOrderButton orderId={current.id} isPaid={false} onCancelled={reload} />
                    </>
                ),
            };
        }

        if (isAbandoned(current.status)) {
            return {
                title: current.status === OrderStatuses.PaymentFailed ? "Payment time ran out" : "Order cancelled",
                body: (
                    <>
                        <Notice>{describeFailure(current) ?? "The order is closed and the items are back on the shelf."}</Notice>
                        {isOwner && <Button text="Order again" widthMin onClick={() => orderAgain(current)} />}
                    </>
                ),
            };
        }

        return { title: "Order", body: null };
    };

    if (order && (order.status === OrderStatuses.Shipped || order.status === OrderStatuses.Completed)) {
        return <Navigate to={orderPath} replace />;
    }

    if (error && !order) {
        return (
            <AuthLayout title="Payment" lead="We could not load the order.">
                <Notice>{error}</Notice>
                <Button text="Try again" color="secondary" widthMin onClick={reload} />
            </AuthLayout>
        );
    }

    if (isLoading || !order) {
        return (
            <AuthLayout title="Payment" lead="Loading the order.">
                <Loader />
            </AuthLayout>
        );
    }

    const { title, body } = content(order);

    return (
        <AuthLayout title={title} lead={`Order ${shortOrderId(order.id)}, ${order.items.length} ${order.items.length === 1 ? "item" : "items"}.`}>
            <div className="flex flex-col items-start gap-4 [&>form]:w-full [&>*]:max-w-full">{body}</div>
        </AuthLayout>
    );
});
