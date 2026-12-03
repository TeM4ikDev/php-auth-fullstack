import { Skeleton } from "@/components/ui/Skeleton";
import { CHART_AXIS_TEXT_COLOR, CHART_CROSSHAIR_COLOR, CHART_GRID_COLOR, CHART_LINE_COLOR } from "@/utils/chartColors";
import { cn } from "@/utils/cn";
import {
    ColorType,
    CrosshairMode,
    LineType,
    createChart,
    type IChartApi,
    type ISeriesApi,
    type MouseEventParams,
    type Time,
    type UTCTimestamp,
} from "lightweight-charts";
import { useEffect, useRef } from "react";

export interface ChartPoint {
    t: number;
    v: number;
}

interface Props {
    points: ChartPoint[] | null;
    formatValue: (value: number) => string;
    formatTick: (ms: number) => string;
    formatTime: (ms: number) => string;
    height?: number;
    stepped?: boolean;
    onHover?: (ms: number | null) => void;
    emptyText?: string;
    className?: string;
}

const MIN_MOVE = 0.01;
const FILL_OPACITY = "1a";

const toTime = (ms: number) => Math.floor(ms / 1000) as UTCTimestamp;
const fromTime = (time: Time) => (time as number) * 1000;

const byTime = (points: ChartPoint[]) => {
    const unique = new Map<UTCTimestamp, ChartPoint>();
    points.forEach((point) => unique.set(toTime(point.t), point));

    return [...unique.entries()].sort((a, b) => a[0] - b[0]);
};

export const TradingChart = ({
    points,
    formatValue,
    formatTick,
    formatTime,
    height = 200,
    stepped = false,
    onHover,
    emptyText,
    className,
}: Props) => {
    const containerRef = useRef<HTMLDivElement>(null);
    const chartRef = useRef<IChartApi | null>(null);
    const seriesRef = useRef<ISeriesApi<"Area"> | null>(null);
    const hoverRef = useRef(onHover);
    const valueRef = useRef(formatValue);
    const tickRef = useRef(formatTick);
    const timeRef = useRef(formatTime);

    useEffect(() => {
        hoverRef.current = onHover;
        valueRef.current = formatValue;
        tickRef.current = formatTick;
        timeRef.current = formatTime;
    });

    useEffect(() => {
        const container = containerRef.current;
        if (!container) return;

        const chart = createChart(container, {
            autoSize: true,
            layout: {
                background: { type: ColorType.Solid, color: "transparent" },
                textColor: CHART_AXIS_TEXT_COLOR,
                fontSize: 11,
                attributionLogo: false,
            },
            grid: { vertLines: { visible: false }, horzLines: { color: CHART_GRID_COLOR } },
            rightPriceScale: { borderVisible: false },
            timeScale: {
                borderVisible: false,
                rightOffset: 0,
                fixLeftEdge: true,
                fixRightEdge: true,
                tickMarkFormatter: (time: Time) => tickRef.current(fromTime(time)),
            },
            localization: {
                timeFormatter: (time: Time) => timeRef.current(fromTime(time)),
                priceFormatter: (value: number) => valueRef.current(value),
            },
            crosshair: {
                mode: CrosshairMode.Magnet,
                vertLine: { color: CHART_CROSSHAIR_COLOR, labelBackgroundColor: CHART_GRID_COLOR },
                horzLine: { visible: false, labelVisible: false },
            },
            handleScroll: false,
            handleScale: false,
        });
        chartRef.current = chart;

        const onMove = (param: MouseEventParams) => hoverRef.current?.(param.time ? fromTime(param.time) : null);
        chart.subscribeCrosshairMove(onMove);

        return () => {
            chart.unsubscribeCrosshairMove(onMove);
            chart.remove();
            chartRef.current = null;
            seriesRef.current = null;
        };
    }, []);

    useEffect(() => {
        const chart = chartRef.current;
        if (!chart) return;

        if (seriesRef.current) {
            chart.removeSeries(seriesRef.current);
            seriesRef.current = null;
        }

        if (!points || points.length === 0) return;

        const series = chart.addAreaSeries({
            lineColor: CHART_LINE_COLOR,
            topColor: `${CHART_LINE_COLOR}${FILL_OPACITY}`,
            bottomColor: `${CHART_LINE_COLOR}00`,
            lineWidth: 2,
            lineType: stepped ? LineType.WithSteps : LineType.Simple,
            crosshairMarkerRadius: 4,
            priceLineVisible: false,
            priceFormat: { type: "price", precision: 2, minMove: MIN_MOVE },
        });
        series.setData(byTime(points).map(([time, point]) => ({ time, value: point.v })));
        chart.timeScale().fitContent();
        seriesRef.current = series;
    }, [points, stepped]);

    return (
        <div className={cn("relative w-full", className)} style={{ height }}>
            <div ref={containerRef} className="absolute inset-0" />
            {!points && <Skeleton className="absolute inset-0 rounded-2xl" />}
            {points && points.length === 0 && emptyText && (
                <span className="absolute inset-0 flex items-center justify-center px-4 text-center text-xs font-bold text-text-secondary">
                    {emptyText}
                </span>
            )}
        </div>
    );
};
