export const formatPrice = (priceMinor: number, currency: string): string =>
    new Intl.NumberFormat("en-US", {
        style: "currency",
        currency,
        minimumFractionDigits: priceMinor % 100 === 0 ? 0 : 2,
    }).format(priceMinor / 100);
