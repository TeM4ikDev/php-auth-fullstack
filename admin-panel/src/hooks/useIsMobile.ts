import { Grid } from "antd";

/** Phone: anything narrower than the antd md breakpoint (768px) */
export const useIsMobile = (): boolean => {
  const screens = Grid.useBreakpoint();
  return screens.md === false;
};
