import { DeleteOutlined, EditOutlined, PlusOutlined } from "@ant-design/icons";
import { List, useModalForm } from "@refinedev/antd";
import { useDelete, useList } from "@refinedev/core";
import { Button, Form, Input, InputNumber, Modal, Popconfirm, Select, Space, Tree, Typography } from "antd";
import type { DataNode } from "antd/es/tree";
import { useContext } from "react";
import { StoreSwitcher } from "../../components";
import { StoreScopeContext } from "../../contexts/store-scope/context";
import type { ICategory } from "../../types/catalog";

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

  const toTreeData = (nodes: ICategory[]): DataNode[] =>
    nodes
      .slice()
      .sort((a, b) => a.position - b.position)
      .map((node) => ({
        key: node.id,
        title: (
          <Space>
            <Text>{node.name}</Text>
            <Text type="secondary">{node.slug}</Text>
            <Button size="small" type="text" icon={<PlusOutlined />} onClick={() => openCreate(node.id)} title="Add subcategory" />
            <Button size="small" type="text" icon={<EditOutlined />} onClick={() => editModal.show(node.id)} title="Edit" />
            <Popconfirm title="Delete this category?" onConfirm={() => removeCategory(node.id)}>
              <Button size="small" type="text" danger icon={<DeleteOutlined />} title="Delete" />
            </Popconfirm>
          </Space>
        ),
        children: toTreeData(node.children ?? []),
      }));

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
      <StoreSwitcher />
      {!isLoading && tree.length === 0 && <Text type="secondary">No categories yet in this store.</Text>}
      <Tree treeData={toTreeData(tree)} defaultExpandAll showLine style={{ marginTop: 16 }} />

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
