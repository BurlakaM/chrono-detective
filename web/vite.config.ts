import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'

// Traffic goes through Traefik (http://127.0.0.1:8080): /api and Mercure to game, the rest here.
export default defineConfig({
  plugins: [vue()],
  // A bind mount from Windows delivers no file system events to the container, so watch by polling.
  server: { allowedHosts: true, watch: { usePolling: true, interval: 300 } },
  test: { environment: 'node' },
})
