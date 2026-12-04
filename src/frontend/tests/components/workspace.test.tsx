// @vitest-environment jsdom

import { cleanup, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { MemoryRouter } from 'react-router';
import { afterEach, describe, expect, it } from 'vitest';
import { WorkspaceShell } from '@/apps/workspace/layouts';
import { AuthPage } from '@/apps/workspace/modules/auth/components';

afterEach(cleanup);

describe('Workspace components', () => {
    it('renders an empty sidebar and main area in the Workspace shell', () => {
        render(
            <MemoryRouter>
                <WorkspaceShell />
            </MemoryRouter>,
        );
        const sidebar = screen.getByRole('complementary');
        expect(sidebar.childElementCount).toBe(0);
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
