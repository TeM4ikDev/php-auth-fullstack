import { App as AntdApp, Button, Card, Form, Input } from "antd";
import { useState } from "react";
import { HttpError } from "../../providers/http";
import { advanceDelivery } from "../../providers/orders";
import { OrderStages, STAGE_LABELS, type IOrder, type OrderStage } from "../../types/orders";

const NOTE_LIMIT = 300;
const TRACKING_LIMIT = 64;
const CONFLICT = 409;

interface Values {
  note?: string;
  trackingNumber?: string;
}

interface Props {
  order: IOrder;
  nextStage: OrderStage;
  onChanged: () => Promise<unknown>;
}

export const AdvanceForm = ({ order, nextStage, onChanged }: Props) => {
  const { message } = AntdApp.useApp();
  const [form] = Form.useForm<Values>();
  const [isSaving, setIsSaving] = useState(false);

  const submit = async (values: Values) => {
    setIsSaving(true);

    try {
      await advanceDelivery(order.id, {
        stage: nextStage,
        note: values.note?.trim() || undefined,
        trackingNumber: nextStage === OrderStages.Shipped ? values.trackingNumber?.trim() || undefined : undefined,
      });
      message.success(`Order marked as ${STAGE_LABELS[nextStage]}`);
      form.resetFields();
      await onChanged();
    } catch (error) {
      if (error instanceof HttpError && error.statusCode === CONFLICT) {
        message.warning("The order has already moved. The details are refreshed.");
        await onChanged();
      } else {
        message.error(error instanceof Error ? error.message : "Failed to move the order");
      }
    } finally {
      setIsSaving(false);
    }
  };

  return (
    <Card size="small" title="Next step">
      <Form form={form} layout="vertical" onFinish={submit}>
        {nextStage === OrderStages.Shipped && (
          <Form.Item
            label="Tracking number"
            name="trackingNumber"
            extra="Generated automatically when left empty."
            rules={[{ pattern: /^[A-Za-z0-9-]*$/, message: "Letters, digits and dashes only" }]}
          >
            <Input maxLength={TRACKING_LIMIT} />
          </Form.Item>
        )}
        <Form.Item label="Note for the history" name="note">
          <Input.TextArea rows={2} maxLength={NOTE_LIMIT} showCount placeholder="Optional" />
        </Form.Item>
        <Button type="primary" htmlType="submit" loading={isSaving} block>
          Mark as {STAGE_LABELS[nextStage]}
        </Button>
      </Form>
    </Card>
  );
};
