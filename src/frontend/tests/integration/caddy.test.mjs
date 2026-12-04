import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFile } from 'node:fs/promises';
import { request } from 'node:https';
import { test } from 'node:test';
import { setTimeout } from 'node:timers/promises';
import { fileURLToPath } from 'node:url';

const repository = new URL('../../../../', import.meta.url);
const configPath = fileURLToPath(new URL('docker/caddy/Caddyfile', repository));
const dist = new URL('../../dist/', import.meta.url);

function docker(...args) {
    return execFileSync('docker', args, { encoding: 'utf8' }).trim();
}

function probe(port, path, method = 'GET') {
    return new Promise((resolve, reject) => {
        const client = request(
            {
                hostname: '127.0.0.1',
                port,
                servername: 'localhost',
                path,
                method,
                headers: { Host: 'localhost' },
                rejectUnauthorized: false,
            },
            (response) => {
                let body = '';
                response.setEncoding('utf8');
                response.on('data', (chunk) => {
                    body += chunk;
                });
                response.on('end', () =>
                    resolve({ status: response.statusCode, headers: response.headers, body }),
                );
                response.on('error', reject);
            },
        );
        client.setTimeout(5000, () => client.destroy(new Error('Local Caddy request timed out')));
        client.on('error', reject);
        client.end();
    });
}

async function waitForCaddy(port) {
    for (let attempt = 0; attempt < 20; attempt++) {
        try {
            return await probe(port, '/');
        } catch (error) {
            if (attempt === 19) throw error;
            await setTimeout(250);
        }
    }
}

test('production Caddy serves Landing and Workspace from the built HTML', async (context) => {
    const landing = await readFile(new URL('landing/index.html', dist), 'utf8');
    const workspace = await readFile(new URL('workspace/index.html', dist), 'utf8');
    const dockerfile = await readFile(new URL('docker/frontend/Dockerfile', repository), 'utf8');
    const version = dockerfile.match(/^ARG CADDY_VERSION=(\S+)$/m)?.[1];
    assert.ok(version, 'CADDY_VERSION must be set in docker/frontend/Dockerfile');

    const container = docker(
        'run',
        '--rm',
        '--detach',
        '--publish',
        '127.0.0.1::443',
        '--env',
        'CADDY_DOMAIN=localhost',
        '--volume',
        `${configPath}:/etc/caddy/Caddyfile:ro`,
        '--volume',
        `${fileURLToPath(dist)}:/srv:ro`,
        `caddy:${version}-alpine`,
    );
    context.after(() => {
        docker('stop', container);
    });
    const port = Number(docker('port', container, '443/tcp').split(':').at(-1));
    assert.ok(port > 0);

    const home = await waitForCaddy(port);
    assert.equal(home.status, 200);
    assert.equal(home.body, landing);

    const redirect = await probe(port, '/workspace?ref=qa&return=%2Fworkspace%2F');
    assert.equal(redirect.status, 308);
    assert.equal(redirect.headers.location, '/workspace/?ref=qa&return=%2Fworkspace%2F');

    for (const path of ['/workspace/', '/workspace/sign-in', '/workspace/sign-up']) {
        const page = await probe(port, path);
        assert.equal(page.status, 200, path);
        assert.equal(page.body, workspace, path);
        const head = await probe(port, path, 'HEAD');
        assert.equal(head.status, 200, path);
        assert.equal(head.body, '', path);
    }

    const assetPath = landing.match(/(?:src|href)="(\/assets\/[^"\s]+\.js)"/)?.[1];
    assert.ok(assetPath, 'Landing must reference a built JavaScript asset');
    const asset = await probe(port, assetPath);
    assert.equal(asset.status, 200);
    assert.match(asset.headers['content-type'], /javascript/);
    assert.equal((await probe(port, '/assets/nonexistent-test-file.js')).status, 404);
    assert.equal((await probe(port, '/workspace/nonexistent')).status, 404);
});
