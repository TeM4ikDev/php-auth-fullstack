import { Button } from "@/components/ui/Button";
import { Modal } from "@/components/ui/Modal";
import { useCancelOrder } from "@/hooks/useCancelOrder";
import { useState } from "react";

interface Props {
    orderId: string;
    isPaid?: boolean;
    onCancelled: () => void;
}

export const CancelOrderButton = ({ orderId, isPaid = false, onCancelled }: Props) => {
    const [isOpen, setIsOpen] = useState(false);
    const { cancel, isCancelling } = useCancelOrder(() => {
        setIsOpen(false);
        onCancelled();
    });

    return (
        <>
            <Button text="Cancel order" color="ghost" widthMin onClick={() => setIsOpen(true)} />

            <Modal
                isOpen={isOpen}
                setIsOpen={setIsOpen}
                title="Cancel this order?"
                description={
                    isPaid
                        ? "Your payment will be refunded in full. This cannot be undone."
                        : "The reserved items go back on the shelf. This cannot be undone."
                }
            >
                <Button text="Cancel order" color="danger" loading={isCancelling} onClick={() => cancel(orderId)} />
                <Button text="Keep order" color="ghost" onClick={() => setIsOpen(false)} />
            </Modal>
        </>
    );
};
