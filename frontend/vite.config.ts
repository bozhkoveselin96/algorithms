import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// Every /api request goes to the PHP server, which does all the real work.
// In Docker Compose the PHP service is reachable as http://api:8000.
const apiTarget = process.env.API_URL ?? 'http://localhost:8000';

export default defineConfig({
  plugins: [react()],
  server: {
    host: true,
    port: 5173,
    proxy: {
      '/api': { target: apiTarget, changeOrigin: true },
    },
  },
});
