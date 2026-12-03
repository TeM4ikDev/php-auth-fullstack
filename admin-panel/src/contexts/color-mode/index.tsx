import { ConfigProvider, theme, type ThemeConfig } from "antd";
import {
  type PropsWithChildren,
  useEffect,
  useState,
} from "react";
import { ColorModeContext } from "./context";

const PRIMARY = "#3b82f6";
const FONT = "'Golos Text Variable', -apple-system, 'Segoe UI', Arial, sans-serif";

const PALETTES = {
  dark: { layout: "#0f1012", container: "#17181b", elevated: "#1d1e22", border: "#26272b", borderStrong: "#3a3b40", tile: "rgb(255 255 255 / 0.05)" },
  light: { layout: "#eef1f5", container: "#ffffff", elevated: "#ffffff", border: "#e3e7ee", borderStrong: "#cfd5df", tile: "rgb(15 16 18 / 0.05)" },
};

const buildTheme = (isDark: boolean): ThemeConfig => {
  const palette = isDark ? PALETTES.dark : PALETTES.light;

  return {
    algorithm: isDark ? theme.darkAlgorithm : theme.defaultAlgorithm,
    token: {
      colorPrimary: PRIMARY,
      colorInfo: PRIMARY,
      colorBgLayout: palette.layout,
      colorBgContainer: palette.container,
      colorBgElevated: palette.elevated,
      colorBorderSecondary: palette.border,
      colorBorder: palette.borderStrong,
      borderRadius: 10,
      borderRadiusLG: 16,
      controlHeight: 36,
      fontFamily: FONT,
    },
    components: {
      Layout: { headerBg: palette.container, siderBg: palette.container, bodyBg: palette.layout },
      Menu: { itemBg: "transparent", itemBorderRadius: 10, itemHeight: 42, itemMarginInline: 8 },
      Table: { headerBg: "transparent", cellPaddingBlock: 12, cellPaddingInline: 16 },
      Button: { fontWeight: 600, primaryShadow: "none", defaultShadow: "none" },
      Card: { headerFontSize: 16 },
    },
  };
};

export const ColorModeContextProvider: React.FC<PropsWithChildren> = ({
  children,
}) => {
  const colorModeFromLocalStorage = localStorage.getItem("colorMode");
  const isSystemPreferenceDark = window?.matchMedia(
    "(prefers-color-scheme: dark)"
  ).matches;

  const systemPreference = isSystemPreferenceDark ? "dark" : "light";
  const [mode, setMode] = useState(
    colorModeFromLocalStorage || systemPreference
  );
  const isDark = mode === "dark";

  useEffect(() => {
    window.localStorage.setItem("colorMode", mode);
  }, [mode]);

  useEffect(() => {
    const palette = isDark ? PALETTES.dark : PALETTES.light;
    const root = document.documentElement;

    root.style.colorScheme = isDark ? "dark" : "light";
    root.style.setProperty("--admin-layout", palette.layout);
    root.style.setProperty("--admin-border", palette.border);
    root.style.setProperty("--admin-tile", palette.tile);
  }, [isDark]);

  const setColorMode = () => {
    if (mode === "light") {
      setMode("dark");
    } else {
      setMode("light");
    }
  };

  return (
    <ColorModeContext.Provider
      value={{
        setMode: setColorMode,
        mode,
      }}
    >
      <ConfigProvider theme={buildTheme(isDark)}>
        {children}
      </ConfigProvider>
    </ColorModeContext.Provider>
  );
};
