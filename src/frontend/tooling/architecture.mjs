import { existsSync, readdirSync, readFileSync, statSync } from 'node:fs';
import { basename, join, posix, relative } from 'node:path';
import { fileURLToPath } from 'node:url';
import { parse } from '@babel/parser';

const root = fileURLToPath(new URL('..', import.meta.url));
const codeFile = /\.[cm]?[jt]sx?$/;
const sourceName =
    /^(?:\[[a-z0-9]+(?:-[a-z0-9]+)*\]|[a-z0-9]+(?:-[a-z0-9]+)*)(?:\.[a-z0-9]+(?:-[a-z0-9]+)*)*$/;
const exportSections = [
    'Pages',
    'Routes',
    'Components',
    'Hooks',
    'Theme',
    'Runtime',
    'Language',
    'Utilities',
    'Translations',
    'Contracts',
];
const dividers = '// ' + '='.repeat(77);
const sharedDependencies = new Map([
    ['src/shared/ui', new Set(['src/shared/lib'])],
    ['src/shared/pagination', new Set(['src/shared/ui'])],
    ['src/apps/workspace/shared/error-screen', new Set(['src/shared/ui'])],
    ['src/apps/workspace/shared/current-user', new Set(['src/shared/api'])],
    ['src/apps/demo/shared/workspace-ui', new Set(['src/shared/ui'])],
]);

function filesUnder(directory) {
    return readdirSync(directory, { withFileTypes: true }).flatMap((entry) => {
        const location = join(directory, entry.name);

        return entry.isDirectory() ? filesUnder(location) : [location];
    });
}

function getOwner(file) {
    const [, area, app, layer, name] = file.split('/');

    if (area === 'shared') {
        return { layer: 'global', directory: `src/shared/${app}` };
    }

    if (area !== 'apps' || !app) {
        return null;
    }

    if (layer === 'modules' || layer === 'shared') {
        return { app, layer, directory: `src/apps/${app}/${layer}/${name}` };
    }

    return { app, layer: 'composition', directory: `src/apps/${app}` };
}

export function dependencyViolation(from, to) {
    const owner = getOwner(from);
    const destination = getOwner(to);

    if (!owner || !destination) {
        return 'dependency is outside an architecture owner';
    }

    if (owner.directory !== destination.directory) {
        if (destination.app && destination.app !== owner.app) {
            return 'applications integrate through public URLs';
        }

        if (owner.layer === 'global' && destination.layer !== 'global') {
            return 'global shared cannot depend on an app';
        }

        if (
            owner.layer !== 'composition' &&
            destination.layer !== 'global' &&
            destination.layer !== 'shared'
        ) {
            return 'only composition can consume a product module';
        }

        if (
            (owner.layer === 'global' || owner.layer === 'shared') &&
            !sharedDependencies.get(owner.directory)?.has(destination.directory)
        ) {
            return 'declare the allowed shared module dependency in the architecture policy';
        }

        if (codeFile.test(to) && to !== destination.directory + '/index.ts') {
            return 'use the destination module public index.ts';
        }

        return null;
    }

    if (!codeFile.test(to)) {
        return null;
    }
    const sourceDirectory = posix.dirname(from);
    const targetDirectory = posix.dirname(to);

    if (
        basename(to) === 'index.ts' &&
        (sourceDirectory === targetDirectory || sourceDirectory.startsWith(targetDirectory + '/'))
    ) {
        return 'an implementation cannot import its own or an ancestor index.ts';
    }

    if (sourceDirectory !== targetDirectory && basename(to) !== 'index.ts') {
        return 'use the destination directory index.ts';
    }

    if (
        basename(from) === 'index.ts' &&
        sourceDirectory !== targetDirectory &&
        posix.dirname(targetDirectory) !== sourceDirectory
    ) {
        return 'an index.ts must re-export through its immediate child index.ts';
    }

    return null;
}

function resolveDependency(from, specifier) {
    const clean = specifier.split('?')[0];
    const target = clean.startsWith('@/')
        ? 'src/' + clean.slice(2)
        : clean.startsWith('.')
          ? posix.join(posix.dirname(from), clean)
          : null;

    if (target === null) {
        return null;
    }
    const candidates = [target, target + '.ts', target + '.tsx', target + '/index.ts'];
    const resolved = candidates.find((candidate) => {
        const absolute = join(root, candidate);

        return existsSync(absolute) && statSync(absolute).isFile();
    });

    if (!resolved) {
        throw new Error(`${from} cannot resolve ${specifier}`);
    }

    return resolved;
}

export function collectImports(program) {
    const imports = [];
    function visit(node) {
        if (!node || typeof node !== 'object') {
            return;
        }

        if (Array.isArray(node)) {
            node.forEach(visit);

            return;
        }

        let source;

        switch (node.type) {
            case 'ImportDeclaration':
            case 'ExportNamedDeclaration':
            case 'ExportAllDeclaration':
                source = node.source;
                break;
            case 'ImportExpression':
                source = node.source;
                break;
            case 'TSImportType':
                source =
                    node.source?.literal ?? node.source ?? node.argument?.literal ?? node.argument;
                break;
            case 'CallExpression':
                if (
                    node.callee.type === 'Import' ||
                    (node.callee.type === 'Identifier' && node.callee.name === 'require')
                ) {
                    source = node.arguments[0];
                }
                break;
        }

        if (source) {
            imports.push(source.type === 'StringLiteral' ? source.value : null);
        }

        for (const value of Object.values(node)) {
            visit(value);
        }
    }
    visit(program);

    return imports;
}

function isComponent(node) {
    const declaration = node.declaration ?? node;

    if (['FunctionDeclaration', 'ClassDeclaration'].includes(declaration.type)) {
        return /^[A-Z]/.test(declaration.id?.name ?? '') ? 1 : 0;
    }

    if (declaration.type !== 'VariableDeclaration') {
        return 0;
    }

    return declaration.declarations.filter(
        ({ id, init }) =>
            /^[A-Z]/.test(id.name ?? '') &&
            ['ArrowFunctionExpression', 'FunctionExpression'].includes(init?.type),
    ).length;
}

function moduleHeaderValid(content) {
    const lines = content.split('\n');
    const headings = lines.flatMap((line, index) =>
        line === dividers && lines[index + 2] === dividers ? [lines[index + 1]?.slice(3)] : [],
    );

    return (
        headings.length > 0 &&
        headings.every(
            (heading, index) =>
                exportSections.indexOf(heading) >
                (index === 0 ? -1 : exportSections.indexOf(headings[index - 1])),
        )
    );
}

function cycleViolations(graph) {
    const visited = new Set();
    const active = new Set();
    const errors = [];
    function visit(file) {
        if (active.has(file)) {
            errors.push(`cyclic import: ${[...active, file].join(' → ')}`);

            return;
        }

        if (visited.has(file)) {
            return;
        }
        visited.add(file);
        active.add(file);

        for (const dependency of graph.get(file) ?? []) {
            visit(dependency);
        }
        active.delete(file);
    }

    for (const file of graph.keys()) {
        visit(file);
    }

    return errors;
}

export function inspectArchitecture() {
    const failures = [];
    const graph = new Map();
    const modules = new Set();
    const files = filesUnder(join(root, 'src')).map((file) =>
        relative(root, file).split(/[\\/]/).join('/'),
    );
    const fileSet = new Set(files);

    for (const file of files) {
        if (file.split('/').some((part) => !sourceName.test(part))) {
            failures.push(`${file}: use kebab-case for files and directories`);
        }
        const owner = getOwner(file);

        if (!owner) {
            failures.push(`${file}: no application or shared owner`);
            continue;
        }

        if (owner.layer !== 'composition') {
            modules.add(owner.directory);
        }

        if (!codeFile.test(file)) {
            continue;
        }

        const content = readFileSync(join(root, file), 'utf8');
        const directory = posix.dirname(file);
        const compositionRoot = owner.layer === 'composition' && directory === owner.directory;

        if (!compositionRoot && !fileSet.has(directory + '/index.ts')) {
            failures.push(`${file}: directory has no index.ts`);
        }

        if (
            owner.layer !== 'composition' &&
            directory === owner.directory &&
            file !== directory + '/index.ts'
        ) {
            failures.push(`${file}: the module root only contains index.ts and directories`);
        }

        if (
            file === owner.directory + '/index.ts' &&
            owner.layer !== 'composition' &&
            !moduleHeaderValid(content)
        ) {
            failures.push(`${file}: missing or out-of-order public export sections`);
        }

        const isTsx = file.endsWith('.tsx');
        const { program } = parse(content, {
            sourceType: 'module',
            plugins: ['typescript', ...(isTsx ? ['jsx'] : [])],
            createImportExpressions: true,
        });

        if (isTsx) {
            if (program.body.reduce((total, node) => total + isComponent(node), 0) > 1) {
                failures.push(`${file}: define one React component per file`);
            }

            if (
                owner.layer === 'composition' &&
                !/^(?:app|main)\.tsx$/.test(basename(file)) &&
                !/^(?:layouts|providers|router)\//.test(file.slice(owner.directory.length + 1))
            ) {
                failures.push(`${file}: product components belong in product modules`);
            }
        }
        const imports = collectImports(program);

        if (
            ['demo', 'workspace'].includes(owner.app) &&
            basename(file) === 'page.tsx' &&
            !readFileSync(join(root, directory, 'index.ts'), 'utf8').includes("import('./page')")
        ) {
            failures.push(`${file}: route index.ts must load its adjacent page lazily`);
        }
        const edges = new Set();

        for (const specifier of imports) {
            if (specifier === null) {
                failures.push(`${file}: dynamic imports must use a literal source`);
                continue;
            }

            try {
                const resolved = resolveDependency(file, specifier);

                if (!resolved) {
                    continue;
                }
                edges.add(resolved);
                const violation = dependencyViolation(file, resolved);

                if (violation) {
                    failures.push(`${file} → ${specifier}: ${violation}`);
                }
            } catch (error) {
                failures.push(String(error));
            }
        }
        graph.set(file, edges);
    }

    for (const module of modules) {
        if (!fileSet.has(module + '/index.ts')) {
            failures.push(`${module}: missing module index.ts`);
        }
    }

    return [...failures, ...cycleViolations(graph)];
}
