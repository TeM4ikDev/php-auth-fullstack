import { Col, Row, Statistic, Table, Typography } from "antd";
import { useMemo } from "react";
import { useReport } from "../../hooks/useReport";
import { getSearchReport } from "../../providers/analytics";
import type { IQueryStat, IReportRange } from "../../types/analytics";
import { formatCount, formatShare } from "./format";
import { ReportCard } from "./report-card";
import { TimeChart } from "./time-chart";

const { Title } = Typography;

const QueryTable = ({ title, rows, showResults }: { title: string; rows: IQueryStat[]; showResults?: boolean }) => (
  <>
    <Title level={5}>{title}</Title>
    <Table<IQueryStat> dataSource={rows} rowKey="query" size="small" pagination={false} scroll={{ y: 320 }}>
      <Table.Column<IQueryStat> dataIndex="query" title="Query" />
      <Table.Column<IQueryStat> dataIndex="searches" title="Searches" align="right" render={formatCount} />
      {showResults && <Table.Column<IQueryStat> dataIndex="averageResults" title="Results on average" align="right" />}
    </Table>
  </>
);

export const SearchReport = ({ range }: { range: IReportRange }) => {
  const { report, error, isLoading } = useReport(getSearchReport, range);
  const chart = useMemo(
    () => ({
      periods: report?.series.map((point) => point.period) ?? [],
      lines: [
        { label: "Searches", color: "#1677ff", values: report?.series.map((point) => point.searches) ?? [] },
        { label: "Without results", color: "#d46b08", values: report?.series.map((point) => point.withoutResults) ?? [] },
      ],
    }),
    [report],
  );

  return (
    <ReportCard title="Search" isLoading={isLoading} error={error}>
      <Row gutter={[24, 24]}>
        <Col xs={12} md={6}>
          <Statistic title="Searches" value={formatCount(report?.searches ?? 0)} />
        </Col>
        <Col xs={12} md={6}>
          <Statistic title="Without results" value={formatCount(report?.withoutResults ?? 0)} />
        </Col>
        <Col xs={12} md={6}>
          <Statistic title="Share without results" value={formatShare(report?.withoutResultsShare ?? null)} />
        </Col>
        <Col span={24}>
          <TimeChart periods={chart.periods} lines={chart.lines} formatValue={formatCount} />
        </Col>
        <Col xs={24} lg={12}>
          <QueryTable title="Popular queries" rows={report?.topQueries ?? []} showResults />
        </Col>
        <Col xs={24} lg={12}>
          <QueryTable title="Queries without results" rows={report?.queriesWithoutResults ?? []} />
        </Col>
      </Row>
    </ReportCard>
  );
};
