import { Card } from "antd";
import type { ReactNode } from "react";

interface Props {
  toolbar?: ReactNode;
  children: ReactNode;
}

export const Panel = ({ toolbar, children }: Props) => (
  <Card className="panel" styles={{ body: { padding: 0 } }}>
    {toolbar && <div className="panel-toolbar">{toolbar}</div>}
    <div className="panel-body">{children}</div>
  </Card>
);
