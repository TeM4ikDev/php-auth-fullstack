export const formatMoney = (minor: number, currency: string) => `${(minor / 100).toFixed(2)} ${currency}`;

export const shortOrderId = (id: string) => id.slice(0, 8);
