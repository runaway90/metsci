import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import tailwindcss from '@tailwindcss/vite'
import symfonyPlugin from 'vite-plugin-symfony'
import { resolve } from 'path'

export default defineConfig({
    plugins: [
        tailwindcss(),
        vue(),
        symfonyPlugin(),
    ],
    build: {
        outDir: 'public/build',
        emptyOutDir: false,
        manifest: true,
        rollupOptions: {
            input: {
                app: resolve(__dirname, 'assets/app.js'),
            },
        },
    },
    server: {
        origin: 'http://localhost:5173',
    },
})
