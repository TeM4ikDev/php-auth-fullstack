import { Col, Empty, Flex, Progress, Row, Segmented, Statistic, Typography } from "antd";
import { useMemo, useState } from "react";
import { useReport } from "../../hooks/useReport";
import { getOrderReport } from "../../providers/analytics";
import type { IReportRange } from "../../types/analytics";
import { formatCount, formatHours, formatMoney, formatShare } from "./format";
import { ReportCard } from "./report-card";
import { TimeChart } from "./time-chart";

const { Text, Title } = Typography;

const FUNNEL_STEPS = [
  { key: "created", label: "Created" },
  { key: "paid", label: "Paid" },
  { key: "completed", label: "Completed" },
  { key: "cancelled", label: "Cancelled" },
  { key: "paymentFailed", label: "Payment failed" },
] as const;

export const OrdersReport = ({ range }: { range: IReportRange }) => {
  const { report, error, isLoading } = useReport(getOrderReport, range);
  const [selected, setSelected] = useState<string | null>(null);
  const currencies = report?.revenue.map((entry) => entry.currency) ?? [];
  const currency = selected && currencies.includes(selected) ? selected : (currencies[0] ?? null);
  const revenue = report?.revenue.find((entry) => entry.currency === currency);

  const counts = useMemo(
    () => ({
      periods: report?.series.map((point) => point.period) ?? [],
      lines: [
        { label: "Created", color: "#1677ff", values: report?.series.map((point) => point.created) ?? [] },
        { label: "Paid", color: "#d46b08", values: report?.series.map((point) => point.paid) ?? [] },
      ],
    }),
    [report],
  );

  const money = useMemo(
    () => ({
      periods: report?.series.map((point) => point.period) ?? [],
      lines: [
        {
          label: "Net revenue",
          color: "#1677ff",
          values:
            report?.series.map((point) => {
              const day = point.revenue.find((entry) => entry.currency === currency);

              return ((day?.totalMinor ?? 0) - (day?.refundedMinor ?? 0)) / 100;
            }) ?? [],
        },
      ],
    }),
    [report, currency],
  );

  return (
    <ReportCard title="Orders and revenue" isLoading={isLoading} error={error}>
      <Row gutter={[24, 24]}>
        <Col xs={24} lg={10}>
          <Title level={5}>Funnel of orders created in the period</Title>
          {FUNNEL_STEPS.map((step) => {
            const value = report?.funnel[step.key] ?? 0;
            const created = report?.funnel.created ?? 0;

            return (
              <div key={step.key}>
                <Flex justify="space-between">
                  <Text>{step.label}</Text>
                  <Text strong>
                    {formatCount(value)} · {formatShare(created === 0 ? null : value / created)}
                  </Text>
                </Flex>
                <Progress percent={created === 0 ? 0 : (value / created) * 100} showInfo={false} />
              </div>
            );
          })}
          <Flex vertical>
            <Text type="secondary">Paid to completed: {formatShare(report?.conversion.paidToCompleted ?? null)}</Text>
            <Text type="secondary">Refunded orders: {formatCount(report?.funnel.refunded ?? 0)}</Text>
            <Text type="secondary">
              Paid to shipped: {formatHours(report?.delivery.hoursToShip ?? null)} ({formatCount(report?.delivery.shippedOrders ?? 0)} orders)
            </Text>
            <Text type="secondary">
              Shipped to delivered: {formatHours(report?.delivery.hoursToDeliver ?? null)} ({formatCount(report?.delivery.deliveredOrders ?? 0)} orders)
            </Text>
          </Flex>
        </Col>
        <Col xs={24} lg={14}>
          <TimeChart periods={counts.periods} lines={counts.lines} formatValue={formatCount} />
        </Col>
        <Col span={24}>
          <Flex justify="space-between" align="center" wrap gap={8}>
            <Title level={5} style={{ margin: 0 }}>
              Revenue
            </Title>
            {currencies.length > 1 && <Segmented options={currencies} value={currency ?? undefined} onChange={(value) => setSelected(String(value))} />}
          </Flex>
        </Col>
        {revenue && currency ? (
          <>
            <Col xs={24} md={8}>
              <Statistic title="Net revenue" value={formatMoney(revenue.netMinor, currency)} />
            </Col>
            <Col xs={12} md={8}>
              <Statistic title="Gross revenue" value={formatMoney(revenue.totalMinor, currency)} />
            </Col>
            <Col xs={12} md={8}>
              <Statistic title="Refunded" value={formatMoney(revenue.refundedMinor, currency)} />
            </Col>
            <Col xs={12} md={8}>
              <Statistic title="Paid orders" value={formatCount(revenue.paidOrders)} />
            </Col>
            <Col xs={12} md={8}>
              <Statistic title="Average order" value={formatMoney(revenue.averageMinor, currency)} />
            </Col>
            <Col span={24}>
              <TimeChart periods={money.periods} lines={money.lines} formatValue={(value) => formatMoney(Math.round(value * 100), currency)} />
            </Col>
          </>
        ) : (
          <Col span={24}>
            <Empty description="No paid orders in this period" />
          </Col>
        )}
      </Row>
    </ReportCard>
  );
};
