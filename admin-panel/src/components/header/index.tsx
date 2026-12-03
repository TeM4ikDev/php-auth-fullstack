import { MoonOutlined, SunOutlined } from "@ant-design/icons";
import type { RefineThemedLayoutHeaderProps } from "@refinedev/antd";
import { useGetIdentity } from "@refinedev/core";
import { Avatar, Button, Layout as AntdLayout, Space, theme, Tooltip, Typography } from "antd";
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
  const isDark = mode === "dark";

  const headerStyles: React.CSSProperties = {
    backgroundColor: token.colorBgContainer,
    borderBottom: `1px solid ${token.colorBorderSecondary}`,
    display: "flex",
    justifyContent: isMobile ? "space-between" : "flex-end",
    alignItems: "center",
    padding: isMobile ? "0px 12px" : "0px 24px",
    height: "64px",
  };

  if (sticky) {
    headerStyles.position = "sticky";
    headerStyles.top = 0;
    headerStyles.zIndex = 10;
  }

  return (
    <AntdLayout.Header style={headerStyles}>
      {isMobile && (
        <Space>
          <Logo />
          <Text strong>{PROJECT_NAME}</Text>
        </Space>
      )}
      <Space size="middle">
        <Tooltip title={isDark ? "Light theme" : "Dark theme"}>
          <Button
            shape="circle"
            aria-label={isDark ? "Switch to the light theme" : "Switch to the dark theme"}
            icon={isDark ? <SunOutlined /> : <MoonOutlined />}
            onClick={() => setMode(isDark ? "light" : "dark")}
          />
        </Tooltip>
        {user?.name && (
          <Space size={10}>
            <Avatar style={{ backgroundColor: token.colorPrimary }}>{user.name.charAt(0).toUpperCase()}</Avatar>
            {!isMobile && (
              <div className="cell-stack">
                <Text strong>{user.name}</Text>
                <Text type="secondary" style={{ fontSize: 12 }}>
                  {user.email}
                </Text>
              </div>
            )}
          </Space>
        )}
      </Space>
    </AntdLayout.Header>
  );
};
