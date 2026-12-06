// @vitest-environment jsdom

import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { cleanup, render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { MemoryRouter } from 'react-router';
import { afterEach, describe, expect, it } from 'vitest';
import { WorkspaceShell } from '@/apps/workspace/layouts';
import { AuthPage } from '@/apps/workspace/modules/auth/components';

afterEach(cleanup);

describe('Workspace components', () => {
    it('renders the sidebar brand, current navigation item, and cached identity', () => {
        const queryClient = new QueryClient();
        queryClient.setQueryData(['auth', 'current-user'], {
            id: 'user-id',
            email: 'user@example.com',
            first_name: 'Sofia',
            last_name: 'Chen',
        });
        render(
            <QueryClientProvider client={queryClient}>
                <MemoryRouter basename="/workspace/" initialEntries={['/workspace/projects']}>
                    <WorkspaceShell />
                </MemoryRouter>
            </QueryClientProvider>,
        );
        const sidebar = within(screen.getByRole('complementary'));
        expect(sidebar.getByRole('link', { name: 'Orbito home' }).getAttribute('href')).toBe(
            '/workspace/',
        );
        const projects = sidebar.getByRole('link', { name: 'Projects' });
        expect(projects.getAttribute('href')).toBe('/workspace/projects');
        expect(projects.getAttribute('aria-current')).toBe('page');
        expect(sidebar.getByRole('button', { name: 'Sofia Chen user@example.com' })).toBeTruthy();
        expect(screen.getByRole('main').childElementCount).toBe(0);
    });

    it('shows and hides the password with an accessible toggle', async () => {
        const user = userEvent.setup();
        render(
            <MemoryRouter>
                <AuthPage mode="sign-in" homeHref="/" alternateHref="/sign-up" />
            </MemoryRouter>,
        );
        const password = screen.getByLabelText('Password', { exact: true });
        expect(password.getAttribute('autocomplete')).toBe('current-password');

        await user.click(screen.getByRole('button', { name: 'Show password' }));
        expect(password.getAttribute('type')).toBe('text');
        expect(
            screen.getByRole('button', { name: 'Hide password' }).getAttribute('aria-pressed'),
        ).toBe('true');

        await user.click(screen.getByRole('button', { name: 'Hide password' }));
        expect(password.getAttribute('type')).toBe('password');
    });

    it('renders registration fields and provides a way back to sign-in', () => {
        render(
            <MemoryRouter basename="/workspace" initialEntries={['/workspace/sign-up']}>
                <AuthPage mode="sign-up" homeHref="/" alternateHref="/sign-in" />
            </MemoryRouter>,
        );
        expect(screen.getByLabelText('Confirm password')).toBeTruthy();
        expect(
            screen.getByLabelText('Password', { exact: true }).getAttribute('autocomplete'),
        ).toBe('new-password');

        expect(screen.getByRole('link', { name: /^Sign in$/ }).getAttribute('href')).toBe(
            '/workspace/sign-in',
        );
    });
});
