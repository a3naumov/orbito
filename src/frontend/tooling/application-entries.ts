import type { IncomingMessage, ServerResponse } from 'node:http';
import type { Connect, Plugin } from 'vite';

const workspaceRoot = '/workspace/';
const workspaceFilePath = /\.[^/]*\/?$/;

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

    if (pathname === '/workspace') {
        response.writeHead(308, { Location: `${workspaceRoot}${search}` });
        response.end();

        return;
    }

    const accept = request.headers.accept;

    if (accept && !accept.includes('text/html') && !accept.includes('*/*')) {
        next();

        return;
    }

    if (pathname === '/') {
        request.url = `/landing/index.html${search}`;
    } else if (pathname.startsWith(workspaceRoot) && !workspaceFilePath.test(pathname)) {
        request.url = `/workspace/index.html${search}`;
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
