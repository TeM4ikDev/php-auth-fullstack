import { DeleteButton, EditButton, List, useTable } from "@refinedev/antd";
import type { HttpError } from "@refinedev/core";
import { Button, Form, InputNumber, Modal, Select, Space, Switch, Table, Tag, Typography, message } from "antd";
import { useContext, useState } from "react";
import { StoreSwitcher } from "../../components";
import { StoreScopeContext } from "../../contexts/store-scope/context";
import { assignAttributeToCategory } from "../../providers/catalog";
import { request } from "../../providers/http";
import { AttributeTypeOptions, type IAttribute, type ICategory } from "../../types/catalog";

const { Text } = Typography;

const typeLabel = (type: string) => AttributeTypeOptions.find((option) => option.value === type)?.label ?? type;

const flatten = (nodes: ICategory[]): ICategory[] => nodes.flatMap((node) => [node, ...flatten(node.children ?? [])]);

export const AttributeList = () => {
  const { storeId } = useContext(StoreScopeContext);

  const { tableProps } = useTable<IAttribute, HttpError>({
    resource: "attributes",
    meta: { storeId, dataProviderName: "catalog" },
    queryOptions: { enabled: storeId != null },
    pagination: { mode: "off" },
  });

  const [categories, setCategories] = useState<ICategory[]>([]);
  const [assigning, setAssigning] = useState<IAttribute | null>(null);
  const [form] = Form.useForm();
  const [submitting, setSubmitting] = useState(false);

  const openAssign = async (attribute: IAttribute) => {
    if (storeId == null) return;

    const tree = await request<{ data: ICategory[] }>("catalog/admin/categories", { query: { storeId } });
    setCategories(flatten(tree.data));
    setAssigning(attribute);
    form.resetFields();
  };

  const submitAssign = async () => {
    if (!assigning || storeId == null) return;

    const values = await form.validateFields();
    setSubmitting(true);

    try {
      await assignAttributeToCategory(storeId, values.categoryId, assigning.id, !!values.isRequired, values.position ?? 0);
      message.success(`Attribute "${assigning.name}" assigned to category`);
      setAssigning(null);
    } catch (error) {
      message.error(error instanceof Error ? error.message : "Failed to assign attribute");
    } finally {
      setSubmitting(false);
    }
  };

  if (storeId == null) {
    return (
      <List>
        <StoreSwitcher />
        <Text type="secondary">Select a store first.</Text>
      </List>
    );
  }

  return (
    <List>
      <StoreSwitcher />
      <Table {...tableProps} rowKey="id" scroll={{ x: true }}>
        <Table.Column dataIndex="code" title="Code" />
        <Table.Column dataIndex="name" title="Name" />
        <Table.Column dataIndex="type" title="Type" render={(value: string) => <Tag>{typeLabel(value)}</Tag>} />
        <Table.Column
          dataIndex="options"
          title="Options"
          render={(options: IAttribute["options"]) => options.map((option) => option.value).join(", ") || "—"}
        />
        <Table.Column
          title="Actions"
          dataIndex="actions"
          render={(_, record: IAttribute) => (
            <Space>
              <Button size="small" onClick={() => openAssign(record)}>
                Assign to category
              </Button>
              <EditButton hideText size="small" recordItemId={record.id} meta={{ storeId, dataProviderName: "catalog" }} />
              <DeleteButton
                hideText
                size="small"
                recordItemId={record.id}
                resource="attributes"
                meta={{ storeId, dataProviderName: "catalog" }}
              />
            </Space>
          )}
        />
      </Table>

      <Modal
        open={!!assigning}
        title={assigning ? `Assign "${assigning.name}" to a category` : ""}
        onCancel={() => setAssigning(null)}
        onOk={submitAssign}
        confirmLoading={submitting}
      >
        <Form form={form} layout="vertical">
          <Form.Item label="Category" name="categoryId" rules={[{ required: true }]}>
            <Select options={categories.map((category) => ({ label: category.name, value: category.id }))} />
          </Form.Item>
          <Form.Item label="Required" name="isRequired" valuePropName="checked">
            <Switch />
          </Form.Item>
          <Form.Item label="Position" name="position" initialValue={0}>
            <InputNumber min={0} style={{ width: "100%" }} />
          </Form.Item>
        </Form>
      </Modal>
    </List>
  );
};
