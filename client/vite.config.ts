import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import { fileURLToPath, URL } from 'node:url'
import { defineConfig, loadEnv } from 'vite'

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  const target = env.VITE_PROXY_TARGET || 'http://localhost:80'

  return {
    plugins: [react(), tailwindcss()],
    resolve: {
      alias: {
        '@': fileURLToPath(new URL('./src', import.meta.url)),
      },
    },
    server: {
      proxy: {
        '/api/catalog': {
          target: env.VITE_CATALOG_PROXY_TARGET || 'http://localhost:8084',
          changeOrigin: true,
        },
        '/api/orders': {
          target: env.VITE_ORDER_PROXY_TARGET || 'https://localhost:8443',
          changeOrigin: true,
          secure: false,
        },
        '/api/search': {
          target: env.VITE_SEARCH_PROXY_TARGET || 'https://localhost:8444',
          changeOrigin: true,
          secure: false,
        },
        '/api/recommendations': {
          target: env.VITE_RECOMMENDATION_PROXY_TARGET || 'https://localhost:8448',
          changeOrigin: true,
          secure: false,
        },
        '/media': {
          target: env.VITE_CATALOG_PROXY_TARGET || 'http://localhost:8084',
          changeOrigin: true,
        },
        '/api': {
          target,
          changeOrigin: true,
          configure: (proxy) => {
            proxy.on('error', (err) => {
              console.error(
                `[proxy] ${target} не отвечает — бэкенд запущен? (${err.message})`,
              )
            })
          },
        },
      },
    },
  }
})
