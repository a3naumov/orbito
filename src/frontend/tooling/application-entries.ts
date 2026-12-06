import type { IncomingMessage, ServerResponse } from 'node:http';
import { extname } from 'node:path';
import type { Connect, Plugin } from 'vite';

const demoRoot = '/demo/';
const workspaceRoot = '/workspace/';
const workspacePagePath = /^\/workspace\/(?:sign-in|sign-up|projects)\/?$/;
const legacyWorkspacePath =
    /^\/(?:projects(?:\/|$)|my-tasks\/?$|profile\/?$|sign-in\/?$|sign-up\/?$)/;
const passthroughPath = /^\/(?:api|assets)(?:\/|$)/;

export function routeApplicationEntries(
    request: IncomingMessage,
    response: ServerResponse,
    next: Connect.NextFunction,
) {
    if (request.method !== 'GET' && request.method !== 'HEAD') {
        next();

        return;
    }

    const { pathname, search } = new URL(request.url ?? '/', 'http://localhost');
    let target: string | undefined;

    if (pathname === '/demo' || pathname === '/app') {
        target = demoRoot;
    } else if (pathname === '/workspace') {
        target = workspaceRoot;
    } else if (pathname.startsWith('/app/')) {
        target = `/demo${pathname.slice('/app'.length)}`;
    } else if (legacyWorkspacePath.test(pathname)) {
        target = `/demo${pathname}`;
    }

    if (target) {
        response.writeHead(308, { Location: `${target}${search}` });
        response.end();

        return;
    }

    const accept = request.headers.accept;

    if (
        (accept && !accept.includes('text/html') && !accept.includes('*/*')) ||
        passthroughPath.test(pathname) ||
        extname(pathname)
    ) {
        next();

        return;
    }

    if (pathname === '/') {
        request.url = `/landing/index.html${search}`;
    } else if (pathname.startsWith(demoRoot)) {
        request.url = `/demo/index.html${search}`;
    } else if (pathname === workspaceRoot || workspacePagePath.test(pathname)) {
        request.url = `/workspace/index.html${search}`;
    } else if (
        !pathname.startsWith(workspaceRoot) &&
        !pathname.startsWith('/@') &&
        !pathname.startsWith('/node_modules/')
    ) {
        response.writeHead(308, { Location: `${demoRoot}${search}` });
        response.end();

        return;
    }

    next();
}

export function applicationEntries(): Plugin {
    return {
        name: 'application-entries',
        configureServer(server) {
            server.middlewares.use(routeApplicationEntries);
        },
        configurePreviewServer(server) {
            server.middlewares.use(routeApplicationEntries);
        },
    };
}
