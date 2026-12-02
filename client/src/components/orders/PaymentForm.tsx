import { Button } from "@/components/ui/Button";
import { PaymentElement, useElements, useStripe } from "@stripe/react-stripe-js";
import { useState, type FormEvent } from "react";

interface Props {
    amountLabel: string;
    onPaid: () => void;
}

export const PaymentForm = ({ amountLabel, onPaid }: Props) => {
    const stripe = useStripe();
    const elements = useElements();
    const [error, setError] = useState<string | null>(null);
    const [isPaying, setIsPaying] = useState(false);

    const submit = async (event: FormEvent) => {
        event.preventDefault();
        if (!stripe || !elements) return;

        setIsPaying(true);
        setError(null);

        const result = await stripe.confirmPayment({ elements, redirect: "if_required" });

        setIsPaying(false);

        if (result.error) {
            setError(result.error.message ?? "The payment failed. Try again.");

            return;
        }

        onPaid();
    };

    return (
        <form onSubmit={submit} className="flex flex-col gap-4">
            <PaymentElement />
            {error && (
                <p role="alert" className="text-sm text-error-soft">
                    {error}
                </p>
            )}
            <Button text={`Pay ${amountLabel}`} formSubmit loading={isPaying} disabled={!stripe || !elements} />
        </form>
    );
};
