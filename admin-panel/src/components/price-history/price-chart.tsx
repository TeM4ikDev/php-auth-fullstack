import { ColorType, CrosshairMode, LineType, createChart, type MouseEventParams, type Time, type UTCTimestamp } from "lightweight-charts";
import { useContext, useEffect, useRef } from "react";
import { ColorModeContext } from "../../contexts/color-mode/context";

export interface ChartPoint {
  t: number;
  v: number;
}

interface Props {
  points: ChartPoint[];
  formatValue: (value: number) => string;
  formatTick: (ms: number) => string;
  formatTime: (ms: number) => string;
  onHover: (ms: number | null) => void;
  height?: number;
}

const LINE_COLOR = "#1677ff";
const FILL_OPACITY = "1a";

const PALETTE = {
  dark: { grid: "#303030", text: "#a6a6a6", crosshair: "#595959" },
  light: { grid: "#f0f0f0", text: "#595959", crosshair: "#bfbfbf" },
};

const toTime = (ms: number) => Math.floor(ms / 1000) as UTCTimestamp;
const fromTime = (time: Time) => (time as number) * 1000;

export const PriceChart = ({ points, formatValue, formatTick, formatTime, onHover, height = 220 }: Props) => {
  const { mode } = useContext(ColorModeContext);
  const containerRef = useRef<HTMLDivElement>(null);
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

    if (!container || points.length === 0) return;

    const colors = mode === "dark" ? PALETTE.dark : PALETTE.light;
    const chart = createChart(container, {
      autoSize: true,
      layout: { background: { type: ColorType.Solid, color: "transparent" }, textColor: colors.text, fontSize: 11, attributionLogo: false },
      grid: { vertLines: { visible: false }, horzLines: { color: colors.grid } },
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
        vertLine: { color: colors.crosshair, labelBackgroundColor: colors.grid },
        horzLine: { visible: false, labelVisible: false },
      },
      handleScroll: false,
      handleScale: false,
    });

    const series = chart.addAreaSeries({
      lineColor: LINE_COLOR,
      topColor: `${LINE_COLOR}${FILL_OPACITY}`,
      bottomColor: `${LINE_COLOR}00`,
      lineWidth: 2,
      lineType: LineType.WithSteps,
      crosshairMarkerRadius: 4,
      priceLineVisible: false,
      priceFormat: { type: "price", precision: 2, minMove: 0.01 },
    });

    const unique = new Map<UTCTimestamp, ChartPoint>();
    points.forEach((point) => unique.set(toTime(point.t), point));
    series.setData([...unique.entries()].sort((a, b) => a[0] - b[0]).map(([time, point]) => ({ time, value: point.v })));
    chart.timeScale().fitContent();

    const onMove = (param: MouseEventParams) => hoverRef.current(param.time ? fromTime(param.time) : null);
    chart.subscribeCrosshairMove(onMove);

    return () => {
      chart.unsubscribeCrosshairMove(onMove);
      chart.remove();
    };
  }, [points, mode]);

  return <div ref={containerRef} style={{ width: "100%", height }} />;
};
