import { DeleteButton, List, useTable } from "@refinedev/antd";
import type { HttpError } from "@refinedev/core";
import { LinkOutlined, SearchOutlined } from "@ant-design/icons";
import { Button, Flex, Form, Input, InputNumber, Modal, Segmented, Select, Space, Switch, Table, Tag, Tooltip, Typography, message } from "antd";
import { useContext, useState } from "react";
import { StoreSwitcher } from "../../components";
import { AttributeIcon } from "../../components/attribute-icon";
import { StoreScopeContext } from "../../contexts/store-scope/context";
import { assignAttributeToCategory } from "../../providers/catalog";
import { request } from "../../providers/http";
import { AttributeTypeOptions, type IAttribute, type ICategory } from "../../types/catalog";
import { Panel } from "../../components/panel";
import { clickableRow } from "../../utils";
import { AttributeDrawer } from "./AttributeDrawer";

const { Text } = Typography;

const typeLabel = (type: string) => AttributeTypeOptions.find((option) => option.value === type)?.label ?? type;

const flatten = (nodes: ICategory[]): ICategory[] => nodes.flatMap((node) => [node, ...flatten(node.children ?? [])]);

const ALL_TYPES = "all";
const VISIBLE_OPTIONS = 5;
const TYPE_COLORS: Record<string, string> = { string: "blue", number: "purple", bool: "cyan", enum: "gold" };
const TYPE_FILTERS = [{ label: "All", value: ALL_TYPES }, ...AttributeTypeOptions.map((option) => ({ label: option.label.split(" (")[0], value: option.value as string }))];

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
  const [selected, setSelected] = useState<IAttribute | null>(null);
  const [search, setSearch] = useState("");
  const [typeFilter, setTypeFilter] = useState(ALL_TYPES);
  const query = search.trim().toLowerCase();
  const visible = (tableProps.dataSource ?? []).filter(
    (attribute) =>
      (typeFilter === ALL_TYPES || attribute.type === typeFilter) &&
      (!query || attribute.name.toLowerCase().includes(query) || attribute.code.toLowerCase().includes(query)),
  );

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
      <Panel
        toolbar={
          <>
            <StoreSwitcher />
            <Input
              allowClear
              prefix={<SearchOutlined />}
              placeholder="Search by name or code"
              style={{ width: 260 }}
              value={search}
              onChange={(event) => setSearch(event.target.value)}
            />
            <Segmented options={TYPE_FILTERS} value={typeFilter} onChange={(value) => setTypeFilter(String(value))} />
          </>
        }
      >
        <Table<IAttribute>
          {...tableProps}
          dataSource={visible}
          rowKey="id"
          pagination={false}
          scroll={{ x: true }}
          onRow={(record) => clickableRow(() => setSelected(record))}
        >
          <Table.Column
            title="Attribute"
            render={(_, record: IAttribute) => (
              <Flex align="center" gap={12} style={{ minWidth: 200 }}>
                <span className="category-icon">
                  <AttributeIcon code={record.code} />
                </span>
                <div className="cell-stack">
                  <Text strong>{record.name}</Text>
                  <Text type="secondary" style={{ fontSize: 12 }}>
                    {record.code}
                  </Text>
                </div>
              </Flex>
            )}
          />
          <Table.Column dataIndex="type" title="Type" width={160} render={(value: string) => <Tag color={TYPE_COLORS[value]}>{typeLabel(value)}</Tag>} />
          <Table.Column
            dataIndex="options"
            title="Options"
            render={(options: IAttribute["options"]) =>
              options.length === 0 ? (
                <Text type="secondary">Free value</Text>
              ) : (
                <Flex wrap gap={6} align="center">
                  {options.slice(0, VISIBLE_OPTIONS).map((option) => (
                    <Tag key={option.value} style={{ marginInlineEnd: 0 }}>
                      {option.value}
                    </Tag>
                  ))}
                  {options.length > VISIBLE_OPTIONS && <Text type="secondary">+{options.length - VISIBLE_OPTIONS}</Text>}
                </Flex>
              )
            }
          />
          <Table.Column
            title=""
            width={110}
            render={(_, record: IAttribute) => (
              <span onClick={(event) => event.stopPropagation()}>
                <Space>
                  <Tooltip title="Assign to category">
                    <Button
                      size="small"
                      icon={<LinkOutlined />}
                      aria-label={`Assign ${record.name} to a category`}
                      onClick={() => openAssign(record)}
                    />
                  </Tooltip>
                  <DeleteButton
                    hideText
                    size="small"
                    recordItemId={record.id}
                    resource="attributes"
                    meta={{ storeId, dataProviderName: "catalog" }}
                  />
                </Space>
              </span>
            )}
          />
        </Table>
      </Panel>

      <AttributeDrawer
        attribute={selected}
        storeId={storeId}
        typeName={typeLabel(selected?.type ?? "")}
        onAssign={openAssign}
        onClose={() => setSelected(null)}
      />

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
