import { DeleteButton, EditButton, List, useTable } from "@refinedev/antd";
import type { HttpError } from "@refinedev/core";
import { Select, Space, Table, Tag, Typography } from "antd";
import { useContext, useEffect, useState } from "react";
import { StoreSwitcher } from "../../components";
import { StoreScopeContext } from "../../contexts/store-scope/context";
import { request } from "../../providers/http";
import { ProductStatusOptions, type ICategory, type IProduct } from "../../types/catalog";

const { Text } = Typography;

const flatten = (nodes: ICategory[]): ICategory[] => nodes.flatMap((node) => [node, ...flatten(node.children ?? [])]);

const statusColor = (status: string) => (status === "active" ? "green" : status === "draft" ? "gold" : "default");

export const ProductList = () => {
  const { storeId } = useContext(StoreScopeContext);
  const [categories, setCategories] = useState<ICategory[]>([]);

  useEffect(() => {
    if (storeId == null) return;

    request<{ data: ICategory[] }>("catalog/admin/categories", { query: { storeId } }).then((res) =>
      setCategories(flatten(res.data)),
    );
  }, [storeId]);

  const { tableProps, setFilters } = useTable<IProduct, HttpError>({
    resource: "products",
    meta: { storeId, dataProviderName: "catalog" },
    queryOptions: { enabled: storeId != null },
    pagination: { pageSize: 20 },
  });

  const categoryName = (id: number) => categories.find((category) => category.id === id)?.name ?? id;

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
      <Space style={{ marginBottom: 16 }}>
        <Select
          allowClear
          placeholder="Filter by category"
          style={{ width: 220 }}
          options={categories.map((category) => ({ label: category.name, value: category.id }))}
          onChange={(value) => setFilters([{ field: "categoryId", operator: "eq", value }], "replace")}
        />
        <Select
          allowClear
          placeholder="Filter by status"
          style={{ width: 160 }}
          options={ProductStatusOptions}
          onChange={(value) => setFilters([{ field: "status", operator: "eq", value }], "replace")}
        />
      </Space>
      <Table {...tableProps} rowKey="id" scroll={{ x: true }}>
        <Table.Column dataIndex="sku" title="SKU" />
        <Table.Column dataIndex="name" title="Name" />
        <Table.Column dataIndex="categoryId" title="Category" render={(value: number) => categoryName(value)} />
        <Table.Column
          dataIndex="priceMinor"
          title="Price"
          render={(value: number, record: IProduct) => `${(value / 100).toFixed(2)} ${record.currency}`}
        />
        <Table.Column dataIndex="status" title="Status" render={(value: string) => <Tag color={statusColor(value)}>{value}</Tag>} />
        <Table.Column
          title="Actions"
          dataIndex="actions"
          render={(_, record: IProduct) => (
            <Space>
              <EditButton hideText size="small" recordItemId={record.id} meta={{ storeId, dataProviderName: "catalog" }} />
              <DeleteButton
                hideText
                size="small"
                recordItemId={record.id}
                resource="products"
                meta={{ storeId, dataProviderName: "catalog" }}
              />
            </Space>
          )}
        />
      </Table>
    </List>
  );
};
