import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'

// Трафік іде через Traefik (http://127.0.0.1:8080): /api та Mercure на game, решта сюди.
export default defineConfig({
  plugins: [vue()],
  // Bind-mount з Windows не передає події файлової системи в контейнер, тому стежимо опитуванням.
  server: { allowedHosts: true, watch: { usePolling: true, interval: 300 } },
  test: { environment: 'node' },
})
