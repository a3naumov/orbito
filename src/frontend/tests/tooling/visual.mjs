import { execFileSync } from 'node:child_process';
import { mkdir, mkdtemp, readFile, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';

const frontend = fileURLToPath(new URL('../../', import.meta.url));
const version = JSON.parse(await readFile(join(frontend, 'package.json'), 'utf8')).devDependencies[
    '@playwright/test'
];
const baselines = 'tests/browser/visual/baselines';
const output = 'test-results/visual';

for (const directory of [baselines, output]) {
    await mkdir(join(frontend, directory), { recursive: true });
}
const dependencies = await mkdtemp(join(tmpdir(), 'orbito-visual-dependencies-'));

try {
    execFileSync(
        'docker',
        [
            'run',
            '--rm',
            '--platform',
            'linux/amd64',
            '--ipc=host',
            '--user',
            `${process.getuid()}:${process.getgid()}`,
            '--env',
            'HOME=/tmp',
            '--env',
            'CI',
            '--env',
            `PLAYWRIGHT_HTML_OUTPUT_DIR=${output}/report`,
            '--volume',
            `${frontend}:/app:ro`,
            '--volume',
            `${dependencies}:/app/node_modules`,
            '--volume',
            `${join(frontend, baselines)}:/app/${baselines}`,
            '--volume',
            `${join(frontend, output)}:/app/${output}`,
            '--workdir',
            '/app',
            `mcr.microsoft.com/playwright:v${version}-noble`,
            'sh',
            '-c',
            'npm ci --no-audit --no-fund && exec npm exec -- playwright test "$@"',
            'sh',
            '--project=visual',
            '--workers=1',
            `--output=${output}/artifacts`,
            ...process.argv.slice(2),
        ],
        { stdio: 'inherit' },
    );
} finally {
    await rm(dependencies, { recursive: true, force: true });
}
