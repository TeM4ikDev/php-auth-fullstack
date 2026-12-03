import { Col, Row, Statistic } from "antd";
import { useMemo } from "react";
import { useReport } from "../../hooks/useReport";
import { getUserReport } from "../../providers/analytics";
import type { IReportRange } from "../../types/analytics";
import { formatCount } from "./format";
import { ReportCard } from "./report-card";
import { TimeChart } from "./time-chart";

export const UsersReport = ({ range }: { range: IReportRange }) => {
  const { report, error, isLoading } = useReport(getUserReport, range);
  const chart = useMemo(
    () => ({
      periods: report?.series.map((point) => point.period) ?? [],
      lines: [{ label: "Registrations", color: "#1677ff", values: report?.series.map((point) => point.registrations) ?? [] }],
    }),
    [report],
  );

  return (
    <ReportCard title="Users" isLoading={isLoading} error={error}>
      <Row gutter={[16, 16]}>
        <Col xs={12} md={6}>
          <Statistic title="New in the period" value={formatCount(report?.registrations ?? 0)} />
        </Col>
        <Col xs={12} md={6}>
          <Statistic title="Registered in total" value={formatCount(report?.usersTotal ?? 0)} />
        </Col>
        <Col span={24}>
          <TimeChart periods={chart.periods} lines={chart.lines} formatValue={formatCount} />
        </Col>
      </Row>
    </ReportCard>
  );
};
