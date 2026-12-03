import { DeleteButton, EditButton, List, useTable } from "@refinedev/antd";
import type { CrudFilters, HttpError } from "@refinedev/core";
import { PictureOutlined } from "@ant-design/icons";
import { Image, Input, Select, Space, Table, Tag, Typography } from "antd";
import { useContext, useEffect, useState } from "react";
import { StoreSwitcher } from "../../components";
import { StoreScopeContext } from "../../contexts/store-scope/context";
import { request } from "../../providers/http";
import { ProductStatusOptions, type ICategory, type IProduct } from "../../types/catalog";

const { Text } = Typography;

const flatten = (nodes: ICategory[]): ICategory[] => nodes.flatMap((node) => [node, ...flatten(node.children ?? [])]);

const THUMB_SIZE = 44;

const Thumbnail = ({ src, name }: { src?: string; name: string }) =>
  src ? (
    <Image
      src={src}
      alt={name}
      width={THUMB_SIZE}
      height={THUMB_SIZE}
      preview={{ mask: null }}
      style={{ objectFit: "contain", borderRadius: 8, background: "rgba(255, 255, 255, 0.04)", padding: 3 }}
    />
  ) : (
    <span
      aria-hidden
      style={{
        display: "inline-flex",
        alignItems: "center",
        justifyContent: "center",
        width: THUMB_SIZE,
        height: THUMB_SIZE,
        borderRadius: 8,
        background: "rgba(255, 255, 255, 0.04)",
      }}
    >
      <PictureOutlined style={{ opacity: 0.35 }} />
    </span>
  );

interface FilterState {
  categoryId?: number;
  status?: string;
  search?: string;
}

const statusColor = (status: string) => (status === "active" ? "green" : status === "draft" ? "gold" : "default");

export const ProductList = () => {
  const { storeId } = useContext(StoreScopeContext);
  const [categories, setCategories] = useState<ICategory[]>([]);
  const [filterState, setFilterState] = useState<FilterState>({});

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

  const applyFilters = (next: FilterState) => {
    const filters: CrudFilters = [];

    if (next.categoryId !== undefined) filters.push({ field: "categoryId", operator: "eq", value: next.categoryId });
    if (next.status !== undefined) filters.push({ field: "status", operator: "eq", value: next.status });
    if (next.search) filters.push({ field: "search", operator: "contains", value: next.search });

    setFilterState(next);
    setFilters(filters, "replace");
  };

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
      <Space style={{ marginBottom: 16 }} wrap>
        <Input.Search
          allowClear
          placeholder="Search by name, SKU or ID"
          style={{ width: 280 }}
          onSearch={(value) => applyFilters({ ...filterState, search: value.trim() || undefined })}
        />
        <Select
          allowClear
          placeholder="Filter by category"
          style={{ width: 220 }}
          options={categories.map((category) => ({ label: category.name, value: category.id }))}
          onChange={(value) => applyFilters({ ...filterState, categoryId: value })}
        />
        <Select
          allowClear
          placeholder="Filter by status"
          style={{ width: 160 }}
          options={ProductStatusOptions}
          onChange={(value) => applyFilters({ ...filterState, status: value })}
        />
      </Space>
      <Table {...tableProps} rowKey="id" scroll={{ x: true }}>
        <Table.Column
          dataIndex="images"
          title=""
          width={THUMB_SIZE + 24}
          render={(images: string[] | undefined, record: IProduct) => <Thumbnail src={images?.[0]} name={record.name} />}
        />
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
