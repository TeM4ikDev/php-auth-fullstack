import { DeleteButton, EditButton } from "@refinedev/antd";
import { Button, Descriptions, Drawer, Space, Tag, Typography } from "antd";
import { useIsMobile } from "../../hooks/useIsMobile";
import type { IAttribute } from "../../types/catalog";

const { Text } = Typography;

interface Props {
  attribute: IAttribute | null;
  storeId: number;
  typeName: string;
  onAssign: (attribute: IAttribute) => void;
  onClose: () => void;
}

export const AttributeDrawer = ({ attribute, storeId, typeName, onAssign, onClose }: Props) => {
  const isMobile = useIsMobile();
  const meta = { storeId, dataProviderName: "catalog" };

  return (
    <Drawer open={!!attribute} onClose={onClose} width={isMobile ? "100%" : 560} title={attribute?.name ?? "Attribute"} destroyOnClose>
      {attribute && (
        <Space direction="vertical" size="large" style={{ width: "100%" }}>
          <Descriptions column={1} size="small" bordered layout={isMobile ? "vertical" : "horizontal"}>
            <Descriptions.Item label="ID">
              <Text copyable>{String(attribute.id)}</Text>
            </Descriptions.Item>
            <Descriptions.Item label="Code">
              <Text copyable>{attribute.code}</Text>
            </Descriptions.Item>
            <Descriptions.Item label="Name">{attribute.name}</Descriptions.Item>
            <Descriptions.Item label="Type">{typeName}</Descriptions.Item>
          </Descriptions>

          {attribute.options.length > 0 && (
            <Space direction="vertical">
              <Text strong>Options</Text>
              <Space wrap size={[4, 8]}>
                {attribute.options.map((option) => (
                  <Tag key={option.value}>{option.value}</Tag>
                ))}
              </Space>
            </Space>
          )}

          <Space wrap>
            <EditButton type="primary" resource="attributes" recordItemId={attribute.id} meta={meta}>
              Edit attribute
            </EditButton>
            <Button onClick={() => onAssign(attribute)}>Assign to category</Button>
            <DeleteButton resource="attributes" recordItemId={attribute.id} meta={meta} onSuccess={onClose} />
          </Space>
        </Space>
      )}
    </Drawer>
  );
};
