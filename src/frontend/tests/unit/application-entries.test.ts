import { IncomingMessage, ServerResponse } from 'node:http';
import { Socket } from 'node:net';
import { describe, expect, it, vi } from 'vitest';
import { routeApplicationEntries } from '../../tooling/application-entries.ts';

function route(url: string, { method = 'GET', accept = 'text/html' } = {}) {
    const request = new IncomingMessage(new Socket());
    request.url = url;
    request.method = method;
    request.headers.accept = accept;
    const response = new ServerResponse(request);
    const writeHead = vi.spyOn(response, 'writeHead');
    const next = vi.fn();

    routeApplicationEntries(request, response, next);

    return { request, response, writeHead, next };
}

describe('application entry routing', () => {
    it.each([
        ['/?campaign=qa', '/landing/index.html?campaign=qa'],
        ['/workspace/', '/workspace/index.html'],
        ['/workspace/sign-in?ref=qa', '/workspace/index.html?ref=qa'],
        ['/workspace/sign-up/', '/workspace/index.html'],
        ['/workspace/projects?page=2&per_page=20', '/workspace/index.html?page=2&per_page=20'],
        ['/workspace/projects/', '/workspace/index.html'],
        ['/workspace/projects/atlas/settings?tab=general', '/workspace/index.html?tab=general'],
    ])('routes %s to its HTML entry', (url, entry) => {
        const { request, response, next } = route(url);
        expect(request.url).toBe(entry);
        expect(response.writableEnded).toBe(false);
        expect(next).toHaveBeenCalledOnce();
    });

    it('redirects the Workspace root with its query string intact', () => {
        const { response, writeHead, next } = route('/workspace?ref=qa&return=%2Fworkspace%2F');
        expect(writeHead).toHaveBeenCalledWith(308, {
            Location: '/workspace/?ref=qa&return=%2Fworkspace%2F',
        });
        expect(response.writableEnded).toBe(true);
        expect(next).not.toHaveBeenCalled();
    });

    it.each([
        ['/demo/', {}],
        ['/demo/projects', {}],
        ['/app', {}],
        ['/projects', {}],
        ['/api/auth', {}],
        ['/assets/main.js', {}],
        ['/workspace/main.tsx', {}],
        ['/workspace/assets/missing.js/', {}],
        ['/workspace/.missing', {}],
        ['/workspace-other/file.txt', {}],
        ['/workspace/sign-in', { method: 'POST' }],
        ['/workspace/sign-in', { accept: 'application/json' }],
    ])('passes through %s when it is outside HTML routing', (url, options) => {
        const { request, response, next } = route(url, options);
        expect(request.url).toBe(url);
        expect(response.writableEnded).toBe(false);
        expect(next).toHaveBeenCalledOnce();
    });
});
