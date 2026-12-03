import { DeleteButton, List, useTable } from "@refinedev/antd";
import type { CrudFilters, HttpError } from "@refinedev/core";
import { PictureOutlined } from "@ant-design/icons";
import { Image, Input, Select, Table, Tag, Typography } from "antd";
import { useContext, useEffect, useState } from "react";
import { StoreSwitcher } from "../../components";
import { Panel } from "../../components/panel";
import { StoreScopeContext } from "../../contexts/store-scope/context";
import { request } from "../../providers/http";
import { clickableRow } from "../../utils";
import { ProductDrawer } from "./ProductDrawer";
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
      preview={false}
      style={{ objectFit: "contain", borderRadius: 10, background: "var(--admin-tile)", padding: 3 }}
    />
  ) : (
    <span aria-hidden className="thumb" style={{ width: THUMB_SIZE, height: THUMB_SIZE }}>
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
  const [selected, setSelected] = useState<IProduct | null>(null);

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
      <Panel
        toolbar={
          <>
        <StoreSwitcher />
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
          </>
        }
      >
      <Table<IProduct> {...tableProps} rowKey="id" scroll={{ x: true }} onRow={(record) => clickableRow(() => setSelected(record))}>
        <Table.Column
          dataIndex="images"
          title=""
          width={THUMB_SIZE + 24}
          render={(images: string[] | undefined, record: IProduct) => <Thumbnail src={images?.[0]} name={record.name} />}
        />
        <Table.Column
          dataIndex="name"
          title="Product"
          render={(name: string, record: IProduct) => (
            <div className="cell-stack" style={{ minWidth: 220 }}>
              <Text strong>{name}</Text>
              <Text type="secondary" style={{ fontSize: 12 }}>
                {record.sku}
              </Text>
            </div>
          )}
        />
        <Table.Column dataIndex="categoryId" title="Category" render={(value: number) => categoryName(value)} />
        <Table.Column
          dataIndex="priceMinor"
          title="Price"
          render={(value: number, record: IProduct) => `${(value / 100).toFixed(2)} ${record.currency}`}
        />
        <Table.Column dataIndex="status" title="Status" render={(value: string) => <Tag color={statusColor(value)}>{value}</Tag>} />
        <Table.Column
          title=""
          width={64}
          render={(_, record: IProduct) => (
            <span onClick={(event) => event.stopPropagation()}>
              <DeleteButton
                hideText
                size="small"
                recordItemId={record.id}
                resource="products"
                meta={{ storeId, dataProviderName: "catalog" }}
              />
            </span>
          )}
        />
      </Table>
      </Panel>

      <ProductDrawer
        product={selected}
        storeId={storeId}
        categoryName={selected ? categoryName(selected.categoryId) : ""}
        statusColor={statusColor(selected?.status ?? "")}
        onClose={() => setSelected(null)}
      />
    </List>
  );
};
