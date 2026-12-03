import { List, useTable } from "@refinedev/antd";
import type { HttpError } from "@refinedev/core";
import { Segmented, Table, Tag, Typography } from "antd";
import { useState } from "react";
import { Panel } from "../../components/panel";
import { OrderStatusFilters, STAGE_COLORS, STAGE_LABELS, type IOrder, type OrderStage } from "../../types/orders";
import { clickableRow, formatDateTime } from "../../utils";
import { formatMoney, shortOrderId } from "./format";
import { OrderDrawer } from "./OrderDrawer";

const { Text } = Typography;

const ALL = "all";
const PAGE_SIZE = 20;

export const OrderList = () => {
  const [selectedId, setSelectedId] = useState<string | null>(null);
  const [status, setStatus] = useState(ALL);

  const { tableProps, setFilters } = useTable<IOrder, HttpError>({
    resource: "orders",
    dataProviderName: "orders",
    pagination: { pageSize: PAGE_SIZE },
    syncWithLocation: false,
    queryOptions: { staleTime: 0 },
  });

  const filterBy = (value: string) => {
    setStatus(value);
    setFilters([{ field: "status", operator: "eq", value: value === ALL ? undefined : value }], "replace");
  };

  return (
    <List title="Orders">
      <Panel toolbar={<Segmented options={OrderStatusFilters} value={status} onChange={(value) => filterBy(String(value))} style={{ maxWidth: "100%", overflowX: "auto" }} />}>
        <Table<IOrder> {...tableProps} rowKey="id" scroll={{ x: true }} onRow={(order) => clickableRow(() => setSelectedId(order.id))}>
          <Table.Column<IOrder>
            title="Order"
            render={(_, order) => (
              <div className="cell-stack">
                <Text strong>{shortOrderId(order.id)}</Text>
                <Text type="secondary" style={{ fontSize: 12 }}>
                  {formatDateTime(order.createdAt)}
                </Text>
              </div>
            )}
          />
          <Table.Column dataIndex="userEmail" title="Customer" />
          <Table.Column<IOrder> title="Items" render={(_, order) => order.items.reduce((sum, item) => sum + item.quantity, 0)} />
          <Table.Column<IOrder> title="Total" render={(_, order) => formatMoney(order.totalMinor, order.currency)} />
          <Table.Column dataIndex="stage" title="Stage" render={(stage: OrderStage) => <Tag color={STAGE_COLORS[stage]}>{STAGE_LABELS[stage]}</Tag>} />
          <Table.Column dataIndex="trackingNumber" title="Tracking" render={(value: string | null) => value ?? "—"} />
        </Table>
      </Panel>

      <OrderDrawer orderId={selectedId} onClose={() => setSelectedId(null)} />
    </List>
  );
};
