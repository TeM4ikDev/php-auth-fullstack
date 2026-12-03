import { Col, Row, Table, Typography } from "antd";
import { useReport } from "../../hooks/useReport";
import { getProductReport } from "../../providers/analytics";
import type { IProductReport, IReportRange } from "../../types/analytics";
import { formatCount, formatMoney } from "./format";
import { ReportCard } from "./report-card";

const { Title } = Typography;

type Seller = IProductReport["topProducts"][number];
type Shortage = IProductReport["runningOut"][number];

export const ProductsReport = ({ range }: { range: IReportRange }) => {
  const { report, error, isLoading } = useReport(getProductReport, range);

  return (
    <ReportCard title="Products" isLoading={isLoading} error={error}>
      <Row gutter={[24, 24]}>
        <Col xs={24} xl={12}>
          <Title level={5}>Best sellers in the period</Title>
          <Table<Seller> dataSource={report?.topProducts ?? []} rowKey={(row) => `${row.productId}-${row.currency}`} size="small" pagination={false} scroll={{ x: "max-content", y: 320 }}>
            <Table.Column<Seller> dataIndex="name" title="Product" />
            <Table.Column<Seller> dataIndex="units" title="Units" align="right" render={formatCount} />
            <Table.Column<Seller> title="Revenue" align="right" render={(_, row) => formatMoney(row.revenueMinor, row.currency)} />
          </Table>
        </Col>
        <Col xs={24} xl={12}>
          <Title level={5}>Running out, by sales of the last {report?.salesWindowDays ?? 30} days</Title>
          <Table<Shortage> dataSource={report?.runningOut ?? []} rowKey="productId" size="small" pagination={false} scroll={{ x: "max-content", y: 320 }}>
            <Table.Column<Shortage> dataIndex="name" title="Product" />
            <Table.Column<Shortage> dataIndex="available" title="In stock" align="right" render={formatCount} />
            <Table.Column<Shortage> dataIndex="soldLastDays" title="Sold" align="right" render={formatCount} />
            <Table.Column<Shortage> dataIndex="daysLeft" title="Days left" align="right" render={(days: number) => Math.round(days)} />
          </Table>
        </Col>
      </Row>
    </ReportCard>
  );
};
