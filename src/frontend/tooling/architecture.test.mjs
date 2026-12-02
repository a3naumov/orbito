import assert from 'node:assert/strict';
import { test } from 'node:test';
import { parse } from '@babel/parser';
import { collectImports, dependencyViolation, inspectArchitecture } from './architecture.mjs';

const router = 'src/apps/workspace/router/workspace-router.tsx';
const tasks = 'src/apps/workspace/modules/tasks';
const projects = 'src/apps/workspace/modules/projects';
const page = tasks + '/pages/my-tasks/page.tsx';
const workspaceUi = 'src/apps/workspace/shared/workspace-ui';
const globalUi = 'src/shared/ui';

test('frontend source follows the ownership and layout rules', () => {
    const failures = inspectArchitecture();
    assert.deepEqual(failures, [], failures.join('\n'));
});

test('compose features and shared UI through their public API', () => {
    assert.equal(dependencyViolation(router, tasks + '/index.ts'), null);
    assert.equal(dependencyViolation(page, workspaceUi + '/index.ts'), null);
    assert.equal(dependencyViolation(page, globalUi + '/index.ts'), null);
    assert.equal(dependencyViolation(workspaceUi + '/index.ts', globalUi + '/index.ts'), null);
    assert.equal(dependencyViolation(page, tasks + '/components/task-lists/index.ts'), null);
});

test('reject ownership crossings and private imports regardless of import syntax', () => {
    assert.ok(dependencyViolation('src/apps/landing/app.tsx', tasks + '/index.ts'));
    assert.ok(dependencyViolation(page, projects + '/index.ts'));
    assert.ok(dependencyViolation(globalUi + '/index.ts', workspaceUi + '/index.ts'));
    assert.ok(dependencyViolation('src/shared/lib/index.ts', globalUi + '/index.ts'));
    assert.ok(dependencyViolation(workspaceUi + '/index.ts', tasks + '/index.ts'));
    assert.ok(dependencyViolation(router, tasks + '/pages/my-tasks/index.ts'));
    assert.ok(dependencyViolation(page, globalUi + '/components/button/index.ts'));
    assert.ok(dependencyViolation(page, tasks + '/index.ts'));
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
