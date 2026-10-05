export const formatPrice = (priceMinor: number, currency: string): string =>
    `${(priceMinor / 100).toFixed(2)} ${currency}`;
