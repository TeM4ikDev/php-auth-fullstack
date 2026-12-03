import { Card } from "antd";
import type { ReactNode } from "react";

export const FormCard = ({ title, children }: { title: string; children: ReactNode }) => (
  <Card title={title} className="form-card">
    {children}
  </Card>
);
