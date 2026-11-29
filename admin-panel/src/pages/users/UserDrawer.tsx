import { EditButton } from "@refinedev/antd";
import { useGetIdentity, useInvalidate, useOne } from "@refinedev/core";
import { Alert, App as AntdApp, Descriptions, Drawer, Select, Space, Spin, Typography } from "antd";
import { useState } from "react";
import { useIsMobile } from "../../hooks/useIsMobile";
import { setUserRole } from "../../providers/data";
import { RoleOptions, type IUser, type UserRole } from "../../types";
import { formatDateTime } from "../../utils";
import { BanButton } from "./BanButton";
import { UserTags } from "./tags";

const { Text } = Typography;

interface Props {
  /** null: the drawer is closed */
  userId: string | null;
  onClose: () => void;
}

export const UserDrawer = ({ userId, onClose }: Props) => {
  const { message } = AntdApp.useApp();
  const isMobile = useIsMobile();
  const invalidate = useInvalidate();
  const { data: identity } = useGetIdentity<IUser>();
  const [changingRole, setChangingRole] = useState(false);

  const { query } = useOne<IUser>({
    resource: "users",
    id: userId ?? "",
    queryOptions: { enabled: !!userId },
  });

  const user = userId ? query.data?.data : undefined;
  const isSelf = !!user && identity?.id === user.id;

  const changeRole = async (role: UserRole) => {
    if (!user) return;

    setChangingRole(true);

    try {
      await setUserRole(user.id, role);
      message.success("Role updated");
      await invalidate({ resource: "users", id: user.id, invalidates: ["list", "detail"] });
    } catch (error) {
      message.error(error instanceof Error ? error.message : "Failed to update role");
    } finally {
      setChangingRole(false);
    }
  };

  return (
    <Drawer open={!!userId} onClose={onClose} width={isMobile ? "100%" : 560} title={user?.name ?? "User"} destroyOnClose>
      {query.isError && <Alert type="error" showIcon message={query.error?.message ?? "Failed to load the user"} />}
      {!user && !query.isError && <Spin />}

      {user && (
        <Space direction="vertical" size="large" style={{ width: "100%" }}>
          <UserTags user={user} />

          <Descriptions column={1} size="small" bordered layout={isMobile ? "vertical" : "horizontal"}>
            <Descriptions.Item label="ID">
              <Text copyable>{String(user.id)}</Text>
            </Descriptions.Item>
            <Descriptions.Item label="Name">{user.name}</Descriptions.Item>
            <Descriptions.Item label="Email">
              <Text copyable>{user.email}</Text>
            </Descriptions.Item>
            <Descriptions.Item label="Phone">{user.phone ?? "—"}</Descriptions.Item>
            <Descriptions.Item label="Registered">{formatDateTime(user.createdAt)}</Descriptions.Item>
            <Descriptions.Item label="Updated">{formatDateTime(user.updatedAt)}</Descriptions.Item>
            {user.deletedAt && <Descriptions.Item label="Deleted">{formatDateTime(user.deletedAt)}</Descriptions.Item>}
          </Descriptions>

          <Space direction="vertical">
            <Text strong>Role</Text>
            <Select
              value={user.role}
              options={RoleOptions}
              style={{ width: 240 }}
              loading={changingRole}
              disabled={isSelf}
              onChange={changeRole}
            />
            {isSelf && <Text type="secondary">You cannot change your own role or ban yourself.</Text>}
          </Space>

          <Space wrap>
            <EditButton resource="users" recordItemId={user.id}>
              Edit profile
            </EditButton>
            <BanButton user={user} />
          </Space>
        </Space>
      )}
    </Drawer>
  );
};
