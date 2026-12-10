import assert from 'node:assert/strict';
import { test } from 'node:test';
import { parse } from '@babel/parser';
import { collectImports, dependencyViolation, inspectArchitecture } from './architecture.mjs';

const app = 'src/apps/workspace/app.tsx';
const projects = 'src/apps/workspace/modules/projects';
const profile = 'src/apps/workspace/modules/profile';
const page = projects + '/pages/projects/page.tsx';
const errorScreen = 'src/apps/workspace/shared/error-screen';
const globalUi = 'src/shared/ui';

test('frontend source follows the ownership and layout rules', () => {
    const failures = inspectArchitecture();
    assert.deepEqual(failures, [], failures.join('\n'));
});

test('compose features and shared UI through their public API', () => {
    assert.equal(dependencyViolation(app, projects + '/index.ts'), null);
    assert.equal(dependencyViolation(page, errorScreen + '/index.ts'), null);
    assert.equal(dependencyViolation(page, globalUi + '/index.ts'), null);
    assert.equal(dependencyViolation(errorScreen + '/index.ts', globalUi + '/index.ts'), null);
    assert.equal(dependencyViolation(page, projects + '/components/index.ts'), null);
});

test('reject ownership crossings and private imports regardless of import syntax', () => {
    assert.ok(dependencyViolation('src/apps/landing/app.tsx', projects + '/index.ts'));
    assert.ok(dependencyViolation(page, profile + '/index.ts'));
    assert.ok(dependencyViolation(globalUi + '/index.ts', errorScreen + '/index.ts'));
    assert.ok(dependencyViolation('src/shared/lib/index.ts', globalUi + '/index.ts'));
    assert.ok(dependencyViolation(errorScreen + '/index.ts', projects + '/index.ts'));
    assert.ok(dependencyViolation(app, projects + '/pages/projects/index.ts'));
    assert.ok(dependencyViolation(page, globalUi + '/components/button/index.ts'));
    assert.ok(dependencyViolation(page, projects + '/index.ts'));
});

test('include static imports, type expressions, re-exports and lazy imports in the graph', () => {
    const { program } = parse(
        `
        import type { Task } from './task';
        export { BoardPage } from './board';
        export type { Summary } from './summary';
        type Hidden = import('./hidden').Hidden;
        void import('./page');
    `,
        {
            sourceType: 'module',
            plugins: ['typescript'],
            createImportExpressions: true,
        },
    );

    assert.deepEqual(collectImports(program), [
        './task',
        './board',
        './summary',
        './hidden',
        './page',
    ]);
});
