import { Flex, Segmented, Typography } from "antd";
import { useMemo, useState } from "react";
import { OrdersReport } from "../../components/analytics/orders-report";
import { ProductsReport } from "../../components/analytics/products-report";
import { SearchReport } from "../../components/analytics/search-report";
import { UsersReport } from "../../components/analytics/users-report";
import type { IReportRange, ReportInterval } from "../../types/analytics";

const { Title } = Typography;

const DAY_MS = 86_400_000;

const PERIODS: { label: string; value: number; interval: ReportInterval }[] = [
  { label: "7D", value: 7, interval: "day" },
  { label: "30D", value: 30, interval: "day" },
  { label: "90D", value: 90, interval: "week" },
  { label: "1Y", value: 365, interval: "month" },
];

const DEFAULT_DAYS = 30;

const toDay = (ms: number) => new Date(ms).toISOString().slice(0, 10);

export const AnalyticsDashboard = () => {
  const [days, setDays] = useState(DEFAULT_DAYS);
  const range = useMemo<IReportRange>(
    () => ({
      from: toDay(Date.now() - (days - 1) * DAY_MS),
      to: toDay(Date.now()),
      interval: PERIODS.find((period) => period.value === days)?.interval ?? "day",
    }),
    [days],
  );

  return (
    <Flex vertical gap={16}>
      <Flex justify="space-between" align="center" wrap gap={8}>
        <Title level={3} style={{ margin: 0 }}>
          Analytics
        </Title>
        <Segmented options={PERIODS.map(({ label, value }) => ({ label, value }))} value={days} onChange={(value) => setDays(Number(value))} />
      </Flex>
      <UsersReport range={range} />
      <OrdersReport range={range} />
      <ProductsReport range={range} />
      <SearchReport range={range} />
    </Flex>
  );
};
