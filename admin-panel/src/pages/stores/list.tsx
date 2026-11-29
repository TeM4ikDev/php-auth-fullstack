import { DeleteButton, EditButton, List, useTable } from "@refinedev/antd";
import type { HttpError } from "@refinedev/core";
import { Space, Table, Tag } from "antd";
import { StoreStatusOptions, type IStore } from "../../types/catalog";

const statusLabel = (status: string) => StoreStatusOptions.find((option) => option.value === status)?.label ?? status;

export const StoreList = () => {
  const { tableProps } = useTable<IStore, HttpError>({
    meta: { dataProviderName: "catalog" },
    pagination: { mode: "off" },
  });

  return (
    <List>
      <Table {...tableProps} rowKey="id" scroll={{ x: true }}>
        <Table.Column dataIndex="name" title="Name" />
        <Table.Column dataIndex="slug" title="Slug" />
        <Table.Column dataIndex="currency" title="Currency" />
        <Table.Column
          dataIndex="status"
          title="Status"
          render={(value: string) => <Tag color={value === "active" ? "green" : "default"}>{statusLabel(value)}</Tag>}
        />
        <Table.Column
          title="Actions"
          dataIndex="actions"
          render={(_, record: IStore) => (
            <Space>
              <EditButton hideText size="small" recordItemId={record.id} />
              <DeleteButton hideText size="small" recordItemId={record.id} />
            </Space>
          )}
        />
      </Table>
    </List>
  );
};
