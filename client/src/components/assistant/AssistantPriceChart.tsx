import { TradingChart } from "@/components/charts/TradingChart";
import type { IPriceTrend } from "@/types/assistant";
import { formatPrice } from "@/utils/price";
import { formatLongDate, formatShortDate, sampleDaily } from "@/utils/priceHistory";
import { useMemo, useState } from "react";

const CHART_HEIGHT = 140;
const DAY_MS = 86_400_000;

export const AssistantPriceChart = ({ trend, currency }: { trend: IPriceTrend; currency: string }) => {
    const [hoverMs, setHoverMs] = useState<number | null>(null);
    const points = useMemo(() => {
        const until = Date.parse(trend.until);
        const from = Math.max(until - trend.days * DAY_MS, Date.parse(trend.points[0].recordedAt));

        return sampleDaily({ currency, from: new Date(from).toISOString(), to: trend.until, points: trend.points });
    }, [trend, currency]);
    const hovered = hoverMs === null ? null : points.find((point) => Math.floor(point.t / 1000) === Math.floor(hoverMs / 1000));
    const format = (value: number) => formatPrice(Math.round(value * 100), currency);

    return (
        <div className="flex flex-col gap-1">
            <span className="min-h-4 text-xs tabular-nums text-text-secondary">
                {hovered ? `${formatLongDate(hovered.t)}: ${format(hovered.v)}` : ""}
            </span>
            <div role="img" aria-label={`Price chart over ${trend.days} days`}>
                <TradingChart
                    points={points}
                    height={CHART_HEIGHT}
                    stepped
                    formatValue={format}
                    formatTick={formatShortDate}
                    formatTime={formatLongDate}
                    onHover={setHoverMs}
                />
            </div>
        </div>
    );
};
