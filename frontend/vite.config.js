import { fileURLToPath, URL } from 'node:url'

import { defineConfig } from 'vite'
import { env } from 'node:process'
import vue from '@vitejs/plugin-vue'

export default defineConfig({
  base: './',
  plugins: [vue()],
  server: {
    // PHP backend: cd backend && php -S 127.0.0.1:8000 -t public public/index.php
    proxy: {
      '/api': env.API_PROXY ?? 'http://127.0.0.1:8000',
    },
  },
  preview: {
    proxy: {
      '/api': env.API_PROXY ?? 'http://127.0.0.1:8000',
    },
  },
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
})
