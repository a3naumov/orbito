import { defineConfig, loadEnv } from 'vite';
import react from '@vitejs/plugin-react';

export default defineConfig(({ command, mode }) => {
    const config = { plugins: [react()] };

    if (command === 'build') {
        return config;
    }

    const { API_PROXY_TARGET } = loadEnv(mode, process.cwd(), 'API_PROXY_');

    if (!API_PROXY_TARGET) {
        throw new Error('Set API_PROXY_TARGET in src/frontend/.env.');
    }

    return {
        ...config,
        server: {
            host: '0.0.0.0',
            port: 5173,
            strictPort: true,
            proxy: {
                '^/api(?:/|\\?|$)': API_PROXY_TARGET,
            },
        },
    };
});
