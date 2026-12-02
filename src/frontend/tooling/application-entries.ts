import { extname } from 'node:path';
import type { Connect, Plugin } from 'vite';

const legacyWorkspacePath =
    /^\/(?:projects(?:\/|$)|my-tasks\/?$|profile\/?$|sign-in\/?$|sign-up\/?$)/;
const passthroughPath = /^\/(?:api|assets)(?:\/|$)/;

const routeApplicationEntries: Connect.NextHandleFunction = (request, response, next) => {
    if (request.method !== 'GET' && request.method !== 'HEAD') {
        next();
        return;
    }

    const { pathname, search } = new URL(request.url ?? '/', 'http://localhost');
    let target: string | undefined;

    if (pathname === '/app') {
        target = '/app/';
    } else if (legacyWorkspacePath.test(pathname)) {
        target = `/app${pathname}`;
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
    } else if (pathname.startsWith('/app/')) {
        request.url = `/workspace/index.html${search}`;
    } else if (!(pathname.startsWith('/@') || pathname.startsWith('/node_modules/'))) {
        response.writeHead(308, { Location: `/${search}` });
        response.end();
        return;
    }

    next();
};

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
