import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// The browser only ever talks to this dev server. Requests to /api are passed on to
// the PHP API, so there is no cross-origin setup. Inside Docker the API is "api:8080".
const apiUrl = process.env.API_URL ?? 'http://localhost:8080';

export default defineConfig({
  plugins: [react()],
  server: {
    host: '0.0.0.0',
    port: 5173,
    // File-change events don't reach Docker from a Windows/macOS folder; polling does.
    watch: { usePolling: process.env.WATCH_POLLING === 'true' },
    proxy: {
      '/api': apiUrl,
    },
  },
});