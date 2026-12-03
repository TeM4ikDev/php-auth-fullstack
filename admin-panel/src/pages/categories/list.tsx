import { PlusOutlined } from "@ant-design/icons";
import { List, useModalForm } from "@refinedev/antd";
import { useDelete, useList } from "@refinedev/core";
import { Button, Card, Empty, Form, Input, InputNumber, Modal, Select, Space, Typography } from "antd";
import { useContext } from "react";
import { StoreSwitcher } from "../../components";
import { StoreScopeContext } from "../../contexts/store-scope/context";
import type { ICategory } from "../../types/catalog";
import { sortByPosition } from "../../utils";
import { CategoryGroup } from "./CategoryGroup";

const { Text } = Typography;

const flatten = (nodes: ICategory[]): ICategory[] => nodes.flatMap((node) => [node, ...flatten(node.children ?? [])]);

export const CategoryList = () => {
  const { storeId } = useContext(StoreScopeContext);

  const { query, result } = useList<ICategory>({
    resource: "categories",
    meta: { storeId, dataProviderName: "catalog" },
    queryOptions: { enabled: storeId != null },
  });
  const { isLoading, refetch } = query;

  const tree = result.data ?? [];
  const flat = flatten(tree);

  const createModal = useModalForm<ICategory>({
    resource: "categories",
    action: "create",
    meta: { storeId, dataProviderName: "catalog" },
    onMutationSuccess: () => refetch(),
  });

  const editModal = useModalForm<ICategory>({
    resource: "categories",
    action: "edit",
    meta: { storeId, dataProviderName: "catalog" },
    onMutationSuccess: () => refetch(),
  });

  const { mutate: deleteCategory } = useDelete();

  const removeCategory = (id: number) => {
    deleteCategory(
      { resource: "categories", id, meta: { storeId, dataProviderName: "catalog" } },
      { onSuccess: () => refetch() },
    );
  };

  const openCreate = (parentId: number | null) => {
    createModal.show();
    createModal.formProps.form?.setFieldsValue({ parentId, position: 0 });
  };

  if (storeId == null) {
    return (
      <List title="Categories">
        <StoreSwitcher />
        <Text type="secondary">Select a store first.</Text>
      </List>
    );
  }

  return (
    <List
      title="Categories"
      headerButtons={
        <Button type="primary" icon={<PlusOutlined />} onClick={() => openCreate(null)}>
          Add root category
        </Button>
      }
    >
      <Space direction="vertical" size="large" style={{ width: "100%" }}>
        <StoreSwitcher />
        {isLoading ? (
          <Card loading />
        ) : tree.length === 0 ? (
          <Card>
            <Empty description="No categories yet. Add the first root category." />
          </Card>
        ) : (
          <div className="category-grid">
            {sortByPosition(tree).map((node) => (
              <CategoryGroup key={node.id} node={node} onAdd={openCreate} onEdit={editModal.show} onRemove={removeCategory} />
            ))}
          </div>
        )}
      </Space>

      <Modal {...createModal.modalProps} title="Create category">
        <Form {...createModal.formProps} layout="vertical">
          <Form.Item label="Parent" name="parentId">
            <Select
              allowClear
              placeholder="No parent (root category)"
              options={flat.map((category) => ({ label: category.name, value: category.id }))}
            />
          </Form.Item>
          <Form.Item label="Name" name="name" rules={[{ required: true }]}>
            <Input />
          </Form.Item>
          <Form.Item
            label="Slug"
            name="slug"
            rules={[{ required: true, pattern: /^[a-z0-9-]+$/, message: "Lowercase letters, digits and dashes only" }]}
          >
            <Input />
          </Form.Item>
          <Form.Item label="Position" name="position" initialValue={0}>
            <InputNumber min={0} style={{ width: "100%" }} />
          </Form.Item>
        </Form>
      </Modal>

      <Modal {...editModal.modalProps} title="Edit category">
        <Form {...editModal.formProps} layout="vertical">
          <Form.Item label="Parent" name="parentId" normalize={(value: number | undefined) => value ?? null}>
            <Select
              allowClear
              placeholder="No parent (root category)"
              options={flat.filter((category) => category.id !== editModal.id).map((category) => ({ label: category.name, value: category.id }))}
            />
          </Form.Item>
          <Form.Item label="Name" name="name" rules={[{ required: true }]}>
            <Input />
          </Form.Item>
          <Form.Item
            label="Slug"
            name="slug"
            rules={[{ required: true, pattern: /^[a-z0-9-]+$/, message: "Lowercase letters, digits and dashes only" }]}
          >
            <Input />
          </Form.Item>
        </Form>
      </Modal>
    </List>
  );
};
