import { useInvalidate, useOne, usePermissions } from "@refinedev/core";
import { Alert, Descriptions, Drawer, List, Space, Spin, Tag, Typography } from "antd";
import { useIsMobile } from "../../hooks/useIsMobile";
import { UserRoles } from "../../types";
import { DELIVERY_PATH, OrderStages, STAGE_COLORS, STAGE_LABELS, type IOrder } from "../../types/orders";
import { formatDateTime } from "../../utils";
import { AdvanceForm } from "./AdvanceForm";
import { formatMoney, shortOrderId } from "./format";
import { OrderHistory } from "./OrderHistory";

const { Text } = Typography;

const REFRESH_MS = 7000;

const isMoving = (order: IOrder | undefined) =>
  !!order && order.stage !== OrderStages.Delivered && DELIVERY_PATH.indexOf(order.stage) > 0;

export const OrderDrawer = ({ orderId, onClose }: { orderId: string | null; onClose: () => void }) => {
  const isMobile = useIsMobile();
  const invalidate = useInvalidate();
  const { data: role } = usePermissions<string>({});

  const { query } = useOne<IOrder>({
    resource: "orders",
    id: orderId ?? "",
    dataProviderName: "orders",
    queryOptions: {
      enabled: !!orderId,
      staleTime: 0,
      refetchInterval: (state) => (isMoving(state.state.data?.data) ? REFRESH_MS : false),
    },
  });

  const order = orderId ? query.data?.data : undefined;
  const refresh = () => invalidate({ resource: "orders", dataProviderName: "orders", id: orderId ?? "", invalidates: ["list", "detail"] });

  return (
    <Drawer
      open={!!orderId}
      onClose={onClose}
      width={isMobile ? "100%" : 560}
      title={orderId ? `Order ${shortOrderId(orderId)}` : "Order"}
      destroyOnClose
    >
      {query.isError && <Alert type="error" showIcon message={query.error?.message ?? "Failed to load the order"} />}
      {!order && !query.isError && <Spin />}

      {order && (
        <Space direction="vertical" size="large" style={{ width: "100%" }}>
          <Tag color={STAGE_COLORS[order.stage]}>{STAGE_LABELS[order.stage]}</Tag>

          <Descriptions column={1} size="small" bordered layout={isMobile ? "vertical" : "horizontal"}>
            <Descriptions.Item label="ID">
              <Text copyable>{order.id}</Text>
            </Descriptions.Item>
            <Descriptions.Item label="Customer">
              <Text copyable>{order.userEmail}</Text>
            </Descriptions.Item>
            <Descriptions.Item label="Placed">{formatDateTime(order.createdAt)}</Descriptions.Item>
            <Descriptions.Item label="Total">{formatMoney(order.totalMinor, order.currency)}</Descriptions.Item>
            {order.trackingNumber && (
              <Descriptions.Item label="Tracking number">
                <Text copyable>{order.trackingNumber}</Text>
              </Descriptions.Item>
            )}
            {order.failureReason && <Descriptions.Item label="Failure reason">{order.failureReason}</Descriptions.Item>}
          </Descriptions>

          <List
            size="small"
            bordered
            header={<Text strong>Items</Text>}
            dataSource={order.items}
            renderItem={(item) => (
              <List.Item key={item.productId} extra={formatMoney(item.priceMinor * item.quantity, order.currency)}>
                <div className="cell-stack">
                  <Text>{item.name}</Text>
                  <Text type="secondary" style={{ fontSize: 12 }}>
                    {item.quantity} × {formatMoney(item.priceMinor, order.currency)}
                  </Text>
                </div>
              </List.Item>
            )}
          />

          {role === UserRoles.Admin && order.nextStage && (
            <AdvanceForm key={order.nextStage} order={order} nextStage={order.nextStage} onChanged={refresh} />
          )}

          <div>
            <Text strong>History</Text>
            <div style={{ marginTop: 12 }}>
              <OrderHistory order={order} />
            </div>
          </div>
        </Space>
      )}
    </Drawer>
  );
};
