import { Flex, Typography } from "antd";
import { ColorType, CrosshairMode, createChart, type MouseEventParams, type Time, type UTCTimestamp } from "lightweight-charts";
import { useContext, useEffect, useRef, useState } from "react";
import { ColorModeContext } from "../../contexts/color-mode/context";
import { formatDay } from "./format";

const { Text } = Typography;

export interface ChartLine {
  label: string;
  color: string;
  values: number[];
}

interface Props {
  periods: string[];
  lines: ChartLine[];
  formatValue: (value: number) => string;
  height?: number;
}

const PALETTE = {
  dark: { grid: "#303030", text: "#a6a6a6", crosshair: "#595959" },
  light: { grid: "#f0f0f0", text: "#595959", crosshair: "#bfbfbf" },
};

const toTime = (day: string) => (Date.parse(`${day}T00:00:00Z`) / 1000) as UTCTimestamp;
const toDay = (time: Time) => new Date((time as number) * 1000).toISOString().slice(0, 10);

export const TimeChart = ({ periods, lines, formatValue, height = 220 }: Props) => {
  const { mode } = useContext(ColorModeContext);
  const containerRef = useRef<HTMLDivElement>(null);
  const formatRef = useRef(formatValue);
  const [hovered, setHovered] = useState<string | null>(null);

  useEffect(() => {
    formatRef.current = formatValue;
  });

  useEffect(() => {
    const container = containerRef.current;

    if (!container || periods.length === 0) return;

    const colors = mode === "dark" ? PALETTE.dark : PALETTE.light;
    const chart = createChart(container, {
      autoSize: true,
      layout: { background: { type: ColorType.Solid, color: "transparent" }, textColor: colors.text, fontSize: 11, attributionLogo: false },
      grid: { vertLines: { visible: false }, horzLines: { color: colors.grid } },
      rightPriceScale: { borderVisible: false },
      timeScale: { borderVisible: false, fixLeftEdge: true, fixRightEdge: true },
      localization: {
        timeFormatter: (time: Time) => formatDay(toDay(time)),
        priceFormatter: (value: number) => formatRef.current(value),
      },
      crosshair: {
        mode: CrosshairMode.Magnet,
        vertLine: { color: colors.crosshair, labelBackgroundColor: colors.grid },
        horzLine: { visible: false, labelVisible: false },
      },
      handleScroll: false,
      handleScale: false,
    });

    lines.forEach((line) => {
      const series = chart.addLineSeries({
        color: line.color,
        lineWidth: 2,
        priceLineVisible: false,
        lastValueVisible: false,
        priceFormat: { type: "custom", minMove: 1, formatter: (value: number) => formatRef.current(value) },
        autoscaleInfoProvider: () => ({
          priceRange: { minValue: 0, maxValue: Math.max(1, ...lines.flatMap((entry) => entry.values)) },
        }),
      });

      series.setData(periods.map((period, index) => ({ time: toTime(period), value: line.values[index] ?? 0 })));
    });

    chart.timeScale().fitContent();

    const onMove = (param: MouseEventParams) => setHovered(param.time ? toDay(param.time) : null);
    chart.subscribeCrosshairMove(onMove);

    return () => {
      chart.unsubscribeCrosshairMove(onMove);
      chart.remove();
    };
  }, [periods, lines, mode]);

  const index = hovered === null ? -1 : periods.indexOf(hovered);

  return (
    <div>
      <Flex gap={16} wrap align="center" style={{ marginBottom: 8, minHeight: 22 }}>
        {lines.map((line) => (
          <Flex key={line.label} gap={6} align="center">
            <span style={{ width: 10, height: 10, borderRadius: 5, background: line.color }} />
            <Text>
              {line.label}
              {index >= 0 && `: ${formatValue(line.values[index] ?? 0)}`}
            </Text>
          </Flex>
        ))}
        <Text type="secondary">{index >= 0 ? formatDay(periods[index]) : ""}</Text>
      </Flex>
      <div ref={containerRef} style={{ width: "100%", height }} />
    </div>
  );
};
