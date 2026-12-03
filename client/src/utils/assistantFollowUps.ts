import type { IAssistantProduct } from "@/types/assistant";
import { formatPrice } from "@/utils/price";

const FOLLOW_UP_COUNT = 2;
const SHORT_NAME_WORDS = 4;

const FALLBACK = ["Show me phones under $500", "What gifts do you have under $50?"];

const shortName = (name: string): string => name.split(/\s+/).slice(0, SHORT_NAME_WORDS).join(" ");

export const buildFollowUps = (products: IAssistantProduct[]): string[] => {
    const [first, second] = products;

    if (!first) return FALLBACK;

    const cheapest = products.reduce((low, product) => (product.priceMinor < low.priceMinor ? product : low), first);
    const candidates = [
        second ? `Compare ${shortName(first.name)} and ${shortName(second.name)}` : null,
        first.priceTrend ? null : `How did the price of ${shortName(first.name)} change this year?`,
        `Show something cheaper than ${formatPrice(cheapest.priceMinor, cheapest.currency)}`,
        products.some((product) => !product.inStock) ? "Show only what is in stock" : null,
    ];

    return candidates.filter((text): text is string => text !== null).slice(0, FOLLOW_UP_COUNT);
};

export const pickFollowUps = (fromServer: string[] | undefined, products: IAssistantProduct[]): string[] => {
    const usable = (fromServer ?? []).map((text) => text.trim()).filter(Boolean);

    return usable.length > 0 ? usable.slice(0, FOLLOW_UP_COUNT) : buildFollowUps(products);
};
