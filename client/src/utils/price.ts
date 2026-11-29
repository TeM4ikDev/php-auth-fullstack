/** Копейки показываются только когда они есть: $2,999 и $12.50 */
export const formatPrice = (priceMinor: number, currency: string): string =>
    new Intl.NumberFormat("en-US", {
        style: "currency",
        currency,
        minimumFractionDigits: priceMinor % 100 === 0 ? 0 : 2,
    }).format(priceMinor / 100);
