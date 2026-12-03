import react from "@vitejs/plugin-react";
import { defineConfig, loadEnv } from "vite";

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), "");
  const target = env.VITE_PROXY_TARGET || "http://localhost:8081";
  const notificationTarget = env.VITE_NOTIFICATION_PROXY_TARGET || "http://localhost:8083";
  const catalogTarget = env.VITE_CATALOG_PROXY_TARGET || "http://localhost:8084";
  const analyticsTarget = env.VITE_ANALYTICS_PROXY_TARGET || "https://localhost:8447";

  const orderTarget = env.VITE_ORDER_PROXY_TARGET || "https://localhost:8443";

  return {
    plugins: [react()],
    server: {
      port: 5174,
      proxy: {
        "/api/notifications": {
          target: notificationTarget,
          changeOrigin: true,
        },
        "/api/catalog": {
          target: catalogTarget,
          changeOrigin: true,
        },
        "/api/analytics": {
          target: analyticsTarget,
          changeOrigin: true,
          secure: false,
        },
        "/api/orders": {
          target: orderTarget,
          changeOrigin: true,
          secure: false,
        },
        "/media": {
          target: catalogTarget,
          changeOrigin: true,
        },
        "/api": {
          target,
          changeOrigin: true,
        },
      },
    },
  };
});
