import type { RefineThemedLayoutHeaderProps } from "@refinedev/antd";
import { useGetIdentity } from "@refinedev/core";
import { Layout as AntdLayout, Space, Switch, theme, Typography } from "antd";
import React, { useContext } from "react";
import { ColorModeContext } from "../../contexts/color-mode/context";
import { useIsMobile } from "../../hooks/useIsMobile";
import { Logo, PROJECT_NAME } from "../logo";

const { Text } = Typography;
const { useToken } = theme;

type IUser = {
  id: string;
  name: string;
  email: string;
};

export const Header: React.FC<RefineThemedLayoutHeaderProps> = ({
  sticky = true,
}) => {
  const { token } = useToken();
  const { data: user } = useGetIdentity<IUser>();
  const { mode, setMode } = useContext(ColorModeContext);
  const isMobile = useIsMobile();

  const headerStyles: React.CSSProperties = {
    backgroundColor: token.colorBgElevated,
    display: "flex",
    justifyContent: isMobile ? "space-between" : "flex-end",
    alignItems: "center",
    padding: isMobile ? "0px 12px" : "0px 24px",
    height: "64px",
  };

  if (sticky) {
    headerStyles.position = "sticky";
    headerStyles.top = 0;
    headerStyles.zIndex = 1;
  }

  return (
    <AntdLayout.Header style={headerStyles}>
      {isMobile && (
        <Space>
          <Logo />
          <Text strong>{PROJECT_NAME}</Text>
        </Space>
      )}
      <Space>
        <Switch
          checkedChildren="🌛"
          unCheckedChildren="🔆"
          onChange={() => setMode(mode === "light" ? "dark" : "light")}
          defaultChecked={mode === "dark"}
        />
        {!isMobile && (
          <Space style={{ marginLeft: "8px" }} size="middle">
            {user?.name && <Text strong>{user.name}</Text>}
            {user?.email && <Text type="secondary">{user.email}</Text>}
          </Space>
        )}
      </Space>
    </AntdLayout.Header>
  );
};
