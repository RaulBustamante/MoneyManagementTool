import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

// In development the PWA and the API share one origin through this proxy, so Sanctum's
// session cookies and CSRF work as in production, where both are served from the same domain.
const api = 'http://127.0.0.1:8000'
const apiPaths = ['/api', '/sanctum', '/login', '/logout', '/register', '/two-factor-challenge', '/user', '/forgot-password', '/reset-password']

export default defineConfig({
  plugins: [react()],
  server: {
    proxy: Object.fromEntries(apiPaths.map((path) => [path, { target: api, changeOrigin: false }])),
  },
})
