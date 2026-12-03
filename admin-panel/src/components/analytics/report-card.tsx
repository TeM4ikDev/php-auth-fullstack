import { Alert, Card, Spin } from "antd";
import type { ReactNode } from "react";

interface Props {
  title: string;
  isLoading: boolean;
  error: string | null;
  children: ReactNode;
}

export const ReportCard = ({ title, isLoading, error, children }: Props) => (
  <Card title={title}>
    {error ? <Alert type="error" showIcon message={error} /> : <Spin spinning={isLoading}>{children}</Spin>}
  </Card>
);
