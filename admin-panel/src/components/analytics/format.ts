export const formatCount = (value: number) => value.toLocaleString("en-US");

export const formatMoney = (minor: number, currency: string) =>
  new Intl.NumberFormat("en-US", { style: "currency", currency }).format(minor / 100);

export const formatShare = (share: number | null) => (share === null ? "—" : `${(share * 100).toFixed(1)}%`);

export const formatHours = (hours: number | null) => {
  if (hours === null) return "—";

  return hours < 1 ? `${Math.round(hours * 60)} min` : `${hours.toFixed(1)} h`;
};

export const formatDay = (day: string) =>
  new Date(`${day}T00:00:00Z`).toLocaleDateString("en-US", { month: "short", day: "numeric", year: "numeric", timeZone: "UTC" });
