import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'

// Трафік іде через Traefik (http://127.0.0.1:8080): /api та Mercure на game, решта сюди.
export default defineConfig({
  plugins: [vue()],
  server: { allowedHosts: true },
  test: { environment: 'node' },
})
