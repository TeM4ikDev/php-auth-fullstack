import { useGetIdentity, useInvalidate } from "@refinedev/core";
import { App as AntdApp, Button, Popconfirm, type ButtonProps } from "antd";
import { useState } from "react";
import { setUserBanned } from "../../providers/data";
import type { IUser } from "../../types";

/** Ban/unban with confirmation. Refreshes both the list and the open user card. */
export const BanButton = ({ user, size }: { user: IUser; size?: ButtonProps["size"] }) => {
  const { message } = AntdApp.useApp();
  const { data: identity } = useGetIdentity<IUser>();
  const invalidate = useInvalidate();
  const [saving, setSaving] = useState(false);

  const isSelf = identity?.id === user.id;

  const toggle = async () => {
    setSaving(true);

    try {
      await setUserBanned(user.id, !user.banned);
      message.success(user.banned ? "User unbanned" : "User banned");
      await invalidate({ resource: "users", id: user.id, invalidates: ["list", "detail"] });
    } catch (error) {
      message.error(error instanceof Error ? error.message : "Failed to update ban status");
    } finally {
      setSaving(false);
    }
  };

  return (
    <Popconfirm title={user.banned ? "Unban this user?" : "Ban this user?"} disabled={isSelf} onConfirm={toggle}>
      <Button
        size={size}
        danger={!user.banned}
        loading={saving}
        disabled={isSelf}
        title={isSelf ? "You cannot ban yourself" : undefined}
      >
        {user.banned ? "Unban" : "Ban"}
      </Button>
    </Popconfirm>
  );
};
