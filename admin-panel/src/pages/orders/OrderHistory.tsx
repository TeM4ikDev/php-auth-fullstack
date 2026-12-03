import { Steps, Typography } from "antd";
import { DELIVERY_PATH, OrderStages, STAGE_LABELS, type IOrder } from "../../types/orders";
import { formatDateTime } from "../../utils";

const { Text } = Typography;

const describe = (order: IOrder, index: number) => {
  const entry = order.history[index];

  return entry ? (
    <div className="cell-stack">
      <Text type="secondary" style={{ fontSize: 12 }}>
        {formatDateTime(entry.occurredAt)}
      </Text>
      {entry.note && <Text type="secondary">{entry.note}</Text>}
    </div>
  ) : undefined;
};

export const OrderHistory = ({ order }: { order: IOrder }) => {
  const reached = DELIVERY_PATH.indexOf(order.stage);

  if (reached < 0) {
    return (
      <Steps
        direction="vertical"
        size="small"
        status="error"
        current={order.history.length - 1}
        items={order.history.map((entry, index) => ({ title: STAGE_LABELS[entry.stage], description: describe(order, index) }))}
      />
    );
  }

  return (
    <Steps
      direction="vertical"
      size="small"
      current={order.stage === OrderStages.Delivered ? DELIVERY_PATH.length : reached}
      items={DELIVERY_PATH.map((stage) => ({
        title: STAGE_LABELS[stage],
        description: describe(
          order,
          order.history.findIndex((entry) => entry.stage === stage),
        ),
      }))}
    />
  );
};
