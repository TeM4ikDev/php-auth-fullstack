import { loadStripe, type Stripe } from "@stripe/stripe-js";

const publishableKey: string | undefined = import.meta.env.VITE_STRIPE_PUBLISHABLE_KEY;

let stripe: Promise<Stripe | null> | null = null;

export const isStripeConfigured = Boolean(publishableKey);

export const getStripe = (): Promise<Stripe | null> | null => {
    if (!publishableKey) return null;

    stripe ??= loadStripe(publishableKey);

    return stripe;
};
