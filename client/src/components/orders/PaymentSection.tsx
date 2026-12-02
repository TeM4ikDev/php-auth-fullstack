import { PaymentForm } from "@/components/orders/PaymentForm";
import { getStripe } from "@/utils/stripe";
import { Elements } from "@stripe/react-stripe-js";
import type { Appearance } from "@stripe/stripe-js";

const APPEARANCE: Appearance = {
    theme: "night",
    variables: {
        colorPrimary: "#3b82f6",
        colorBackground: "#1a1b1e",
        colorText: "#ffffff",
        borderRadius: "12px",
        fontFamily: "Golos Text Variable, Arial, sans-serif",
    },
};

interface Props {
    clientSecret: string;
    amountLabel: string;
    onPaid: () => void;
}

export const PaymentSection = ({ clientSecret, amountLabel, onPaid }: Props) => {
    const stripe = getStripe();

    if (!stripe) {
        return (
            <p role="alert" className="text-sm font-normal text-text-secondary">
                Payments are not set up on this site yet: the Stripe publishable key is missing.
            </p>
        );
    }

    return (
        <Elements stripe={stripe} options={{ clientSecret, appearance: APPEARANCE }}>
            <PaymentForm amountLabel={amountLabel} onPaid={onPaid} />
        </Elements>
    );
};
