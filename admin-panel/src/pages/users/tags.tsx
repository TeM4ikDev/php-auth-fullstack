import { Space, Tag } from "antd";
import { RoleOptions, UserRoles, type IUser, type UserRole } from "../../types";

const ROLE_COLORS: Record<UserRole, string> = {
  [UserRoles.Admin]: "gold",
  [UserRoles.Analyst]: "blue",
  [UserRoles.Customer]: "default",
};

export const RoleTag = ({ role }: { role: UserRole }) => (
  <Tag color={ROLE_COLORS[role]}>{RoleOptions.find((option) => option.value === role)?.label ?? role}</Tag>
);

export const StatusTag = ({ user }: { user: IUser }) => (
  <Tag color={user.banned ? "red" : "green"}>{user.banned ? "Banned" : "Active"}</Tag>
);

export const UserTags = ({ user }: { user: IUser }) => (
  <Space wrap size={[4, 4]}>
    <RoleTag role={user.role} />
    <StatusTag user={user} />
  </Space>
);
