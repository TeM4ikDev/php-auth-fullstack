import type { ChartPoint } from "@/components/charts/TradingChart";
import type { IPriceHistory } from "@/types/catalog";

export const PRICE_PERIODS = ["30", "90", "365"] as const;

export type PricePeriod = (typeof PRICE_PERIODS)[number];

export const DEFAULT_PRICE_PERIOD: PricePeriod = "90";

const PERIOD_LABELS: Record<PricePeriod, string> = { "30": "1M", "90": "3M", "365": "1Y" };

const PERIOD_NAMES: Record<PricePeriod, string> = { "30": "30 days", "90": "90 days", "365": "year" };

const DAY_MS = 86_400_000;

export const periodLabel = (period: PricePeriod): string => PERIOD_LABELS[period];

export const periodName = (period: PricePeriod): string => PERIOD_NAMES[period];

export const priceAt = (history: IPriceHistory, ms: number): number => {
    let price = history.points[0].priceMinor;

    for (const point of history.points) {
        if (Date.parse(point.recordedAt) > ms) break;
        price = point.priceMinor;
    }

    return price;
};

export const sampleDaily = (history: IPriceHistory): ChartPoint[] => {
    const from = Date.parse(history.from);
    const to = Date.parse(history.to);
    const samples: ChartPoint[] = [];

    for (let t = from; t < to; t += DAY_MS) {
        samples.push({ t, v: priceAt(history, t) / 100 });
    }

    samples.push({ t: to, v: priceAt(history, to) / 100 });

    return samples;
};

export const percentChange = (history: IPriceHistory): number => {
    const first = history.points[0].priceMinor;
    const last = history.points[history.points.length - 1].priceMinor;

    return first === 0 ? 0 : ((last - first) / first) * 100;
};

export const formatShortDate = (ms: number): string =>
    new Date(ms).toLocaleDateString("en-US", { month: "short", day: "numeric" });

export const formatLongDate = (ms: number): string =>
    new Date(ms).toLocaleDateString("en-US", { year: "numeric", month: "short", day: "numeric" });
