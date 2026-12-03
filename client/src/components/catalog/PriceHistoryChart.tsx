import { ChartRangeTabs } from "@/components/charts/ChartControls";
import { TradingChart } from "@/components/charts/TradingChart";
import { usePriceHistory } from "@/hooks/usePriceHistory";
import { cn } from "@/utils/cn";
import { formatPrice } from "@/utils/price";
import {
    DEFAULT_PRICE_PERIOD,
    PRICE_PERIODS,
    formatLongDate,
    formatShortDate,
    percentChange,
    periodLabel,
    periodName,
    priceAt,
    sampleDaily,
    type PricePeriod,
} from "@/utils/priceHistory";
import { Minus, TrendingDown, TrendingUp } from "lucide-react";
import { useMemo, useState } from "react";

interface Props {
    storeId: number;
    productId: number;
}

const CHART_HEIGHT = 200;

export const PriceHistoryChart = ({ storeId, productId }: Props) => {
    const [period, setPeriod] = useState<PricePeriod>(DEFAULT_PRICE_PERIOD);
    const [hoverMs, setHoverMs] = useState<number | null>(null);
    const { history, isLoading, hasFailed } = usePriceHistory(storeId, productId, Number(period));
    const points = useMemo(() => (history ? sampleDaily(history) : null), [history]);

    if (hasFailed && !history) {
        return <p className="text-sm font-normal text-text-secondary">Price history is unavailable right now.</p>;
    }

    const currency = history?.currency ?? "USD";
    const format = (value: number) => formatPrice(Math.round(value * 100), currency);
    const change = history ? percentChange(history) : 0;
    const shownPrice = history ? priceAt(history, hoverMs ?? Date.parse(history.to)) : null;
    const isFlat = history !== null && history.points.length === 1;
    const tone = change < 0 ? "text-success-soft" : change > 0 ? "text-error-soft" : "text-text-secondary";
    const ChangeIcon = change < 0 ? TrendingDown : change > 0 ? TrendingUp : Minus;

    return (
        <section aria-label="Price history" className="flex w-full flex-col gap-4 rounded-2xl border border-surface-border bg-surface-raised p-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 className="text-base font-black text-text-primary">Price history</h2>
                <ChartRangeTabs
                    className="w-44"
                    ranges={PRICE_PERIODS}
                    value={period}
                    onChange={(next) => {
                        setHoverMs(null);
                        setPeriod(next);
                    }}
                    label={periodLabel}
                />
            </div>

            <div className="flex flex-wrap items-baseline gap-x-4 gap-y-1">
                <span className="min-h-8 text-2xl font-black tabular-nums text-text-primary">
                    {shownPrice !== null ? formatPrice(shownPrice, currency) : " "}
                </span>
                <span className="text-sm font-normal text-text-secondary">
                    {hoverMs !== null ? formatLongDate(hoverMs) : "Now"}
                </span>
                {history && (
                    <span className={cn("flex items-center gap-1 text-sm font-bold tabular-nums", tone)}>
                        <ChangeIcon aria-hidden className="h-4 w-4" />
                        {isFlat ? "No change" : `${change > 0 ? "+" : "−"}${Math.abs(change).toFixed(1)}%`}
                        <span className="font-normal text-text-secondary">over {periodName(period)}</span>
                    </span>
                )}
            </div>

            <div
                role="img"
                aria-label={history ? `Price chart, ${formatLongDate(Date.parse(history.from))} to ${formatLongDate(Date.parse(history.to))}` : "Price chart"}
                className={cn("transition-opacity", isLoading && history && "opacity-60")}
            >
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

            {history && (
                <details className="text-sm">
                    <summary className="cursor-pointer text-text-secondary hover:text-text-primary">
                        {isFlat ? "The price has not changed in this period" : `Price changes (${history.points.length})`}
                    </summary>
                    <ul className="mt-2 flex flex-col">
                        {[...history.points].reverse().map((point) => (
                            <li key={point.recordedAt} className="flex items-center justify-between gap-4 border-b border-surface-border py-2">
                                <span className="font-normal text-text-secondary">{formatLongDate(Date.parse(point.recordedAt))}</span>
                                <span className="font-bold tabular-nums text-text-primary">{formatPrice(point.priceMinor, history.currency)}</span>
                            </li>
                        ))}
                    </ul>
                </details>
            )}
        </section>
    );
};
