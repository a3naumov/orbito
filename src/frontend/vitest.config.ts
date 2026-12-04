import { fileURLToPath } from 'node:url';
import react from '@vitejs/plugin-react';
import { defineConfig } from 'vitest/config';

export default defineConfig({
    plugins: [react()],
    resolve: { alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) } },
    test: {
        include: ['tests/{unit,components}/**/*.test.{ts,tsx}'],
        coverage: {
            provider: 'v8',
            include: [
                'src/apps/{landing,workspace}/**/*.{ts,tsx}',
                'tooling/application-entries.ts',
            ],
            reporter: ['text-summary', 'html', 'json-summary'],
        },
    },
});
