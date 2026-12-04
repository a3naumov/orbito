import { execFile } from 'node:child_process';
import { mkdir, readFile } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';
import { chromium } from '@playwright/test';
import { preview } from 'vite';

const exec = promisify(execFile);
const output = new URL('../../test-results/lighthouse/', import.meta.url);
const lighthouse = fileURLToPath(
    new URL('../../node_modules/lighthouse/cli/index.js', import.meta.url),
);

await mkdir(output, { recursive: true });
let authenticated = false;
const server = await preview({
    preview: { host: '127.0.0.1', port: 0, strictPort: true },
    plugins: [
        {
            name: 'lighthouse-workspace-session',
            configurePreviewServer({ middlewares }) {
                middlewares.use((request, response, next) => {
                    if (request.url === '/api/auth/refresh' && request.method === 'POST') {
                        response.writeHead(authenticated ? 200 : 401, {
                            'Content-Type': 'application/json',
                        });
                        response.end(
                            JSON.stringify(
                                authenticated
                                    ? { access_token: 'lighthouse-access', token_type: 'Bearer' }
                                    : { message: 'Invalid refresh token.' },
                            ),
                        );
                    } else if (
                        request.url === '/api/users/me' &&
                        request.headers.authorization === 'Bearer lighthouse-access'
                    ) {
                        response.writeHead(200, { 'Content-Type': 'application/json' });
                        response.end(
                            JSON.stringify({
                                data: { id: 'lighthouse-user', email: 'example@example.com' },
                            }),
                        );
                    } else {
                        next();
                    }
                });
            },
        },
    ],
});

try {
    const origin = `http://127.0.0.1:${server.httpServer.address().port}`;

    for (const [name, path] of [
        ['landing', '/'],
        ['workspace', '/workspace/'],
        ['sign-in', '/workspace/sign-in'],
        ['sign-up', '/workspace/sign-up'],
    ]) {
        authenticated = name === 'workspace';
        const url = `${origin}${path}`;
        const reportPath = fileURLToPath(new URL(name, output));

        try {
            await exec(
                process.execPath,
                [
                    lighthouse,
                    url,
                    '--quiet',
                    '--only-categories=performance',
                    '--chrome-flags=--headless --no-sandbox',
                    '--output=html',
                    '--output=json',
                    `--output-path=${reportPath}`,
                ],
                {
                    env: {
                        ...process.env,
                        CHROME_PATH: process.env.CHROME_PATH || chromium.executablePath(),
                    },
                },
            );
            console.log(`Saved Lighthouse reports for ${path}`);
        } catch (error) {
            if (path !== '/workspace/' || !String(error).includes('(NO_FCP)')) {
                throw error;
            }

            const report = JSON.parse(await readFile(`${reportPath}.report.json`, 'utf8'));

            if (report.finalDisplayedUrl !== url || report.runtimeError?.code !== 'NO_FCP') {
                throw error;
            }
            console.log(`Saved Lighthouse reports for ${path} (NO_FCP on the empty shell)`);
        }
    }
} finally {
    await server.close();
}
