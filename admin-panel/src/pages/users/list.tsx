import { List, useTable } from "@refinedev/antd";
import type { HttpError } from "@refinedev/core";
import { Form, Input, List as AntdList, Space, Table, Typography } from "antd";
import { useState } from "react";
import { useIsMobile } from "../../hooks/useIsMobile";
import type { IUser } from "../../types";
import { formatDate } from "../../utils";
import { BanButton } from "./BanButton";
import { RoleTag, StatusTag, UserTags } from "./tags";
import { UserDrawer } from "./UserDrawer";
import { Panel } from "../../components/panel";

const { Text } = Typography;

export const UserList = () => {
  const isMobile = useIsMobile();
  const [selectedId, setSelectedId] = useState<string | null>(null);

  const { tableProps, searchFormProps, result, currentPage, setCurrentPage, pageSize } = useTable<
    IUser,
    HttpError,
    { search: string }
  >({
    onSearch: (values) => [{ field: "search", operator: "contains", value: values.search }],
  });

  const actions = (user: IUser) => (
    <span onClick={(event) => event.stopPropagation()}>
      <BanButton user={user} size="small" />
    </span>
  );

  return (
    <List>
      <Panel
        toolbar={
          <Form {...searchFormProps} style={{ width: "100%", maxWidth: 360 }}>
            <Form.Item name="search" noStyle>
              <Input.Search
                placeholder="Search by name, email or phone"
                allowClear
                onSearch={() => searchFormProps.form?.submit()}
              />
            </Form.Item>
          </Form>
        }
      >
      {isMobile ? (
        <AntdList<IUser>
          style={{ padding: "0 20px 12px" }}
          loading={tableProps.loading}
          dataSource={[...(tableProps.dataSource ?? [])]}
          pagination={{
            current: currentPage,
            pageSize,
            total: result.total,
            showSizeChanger: false,
            simple: true,
            onChange: setCurrentPage,
          }}
          renderItem={(user) => (
            <AntdList.Item key={user.id} onClick={() => setSelectedId(user.id)} style={{ cursor: "pointer" }}>
              <Space direction="vertical" size={4} style={{ width: "100%" }}>
                <strong>{user.name}</strong>
                <Text type="secondary" style={{ fontSize: 12 }}>
                  {user.email} · {formatDate(user.createdAt)}
                </Text>
                <UserTags user={user} />
                {actions(user)}
              </Space>
            </AntdList.Item>
          )}
        />
      ) : (
        <Table<IUser>
          {...tableProps}
          rowKey="id"
          scroll={{ x: true }}
          onRow={(user) => ({ onClick: () => setSelectedId(user.id), style: { cursor: "pointer" } })}
        >
          <Table.Column<IUser>
            title="User"
            render={(_, user) => (
              <Space direction="vertical" size={0}>
                <span>{user.name}</span>
                <Text type="secondary" style={{ fontSize: 12 }}>
                  {user.email}
                </Text>
              </Space>
            )}
          />
          <Table.Column dataIndex="phone" title="Phone" render={(value) => value ?? "—"} />
          <Table.Column<IUser> title="Role" render={(_, user) => <RoleTag role={user.role} />} />
          <Table.Column<IUser> title="Status" render={(_, user) => <StatusTag user={user} />} />
          <Table.Column dataIndex="createdAt" title="Registered" render={formatDate} />
          <Table.Column<IUser> title="" render={(_, user) => actions(user)} />
        </Table>
      )}
      </Panel>

      <UserDrawer userId={selectedId} onClose={() => setSelectedId(null)} />
    </List>
  );
};
