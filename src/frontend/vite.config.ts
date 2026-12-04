import { fileURLToPath } from 'node:url';
import { resolve } from 'node:path';
import { defineConfig, loadEnv } from 'vite';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';
import { applicationEntries } from './tooling/application-entries.ts';

const projectRoot = fileURLToPath(new URL('.', import.meta.url));
const sourceRoot = resolve(projectRoot, 'src');
const appsRoot = resolve(sourceRoot, 'apps');

export default defineConfig(({ mode }) => {
    const { API_PROXY_TARGET } = loadEnv(mode, projectRoot, 'API_PROXY_');

    return {
        root: appsRoot,
        envDir: projectRoot,
        publicDir: resolve(projectRoot, 'public'),
        appType: 'mpa',
        plugins: [applicationEntries(), react(), tailwindcss()],
        resolve: { alias: { '@': sourceRoot } },
        server: {
            host: '0.0.0.0',
            port: 5173,
            strictPort: true,
            fs: { allow: [projectRoot] },
            ...(API_PROXY_TARGET && { proxy: { '^/api(?:/|\\?|$)': API_PROXY_TARGET } }),
        },
        build: {
            outDir: resolve(projectRoot, 'dist'),
            emptyOutDir: true,
            rolldownOptions: {
                input: [
                    resolve(appsRoot, 'demo/index.html'),
                    resolve(appsRoot, 'landing/index.html'),
                    resolve(appsRoot, 'workspace/index.html'),
                ],
            },
        },
    };
});
