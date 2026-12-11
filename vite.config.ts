/// <reference types="vitest/config" />
import react from '@vitejs/plugin-react';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [react()],
    // o GLPI serve public/ em /plugins/qualidade360/: os caminhos entre arquivos do build são relativos
    base: './',
    publicDir: false,
    build: {
        outDir: 'public/dist',
        emptyOutDir: true,
        manifest: true,
        rollupOptions: { input: 'frontend/main.tsx' },
    },
    test: { environment: 'jsdom', include: ['frontend/**/*.test.{ts,tsx}'] },
});
