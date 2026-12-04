// @vitest-environment jsdom

import { cleanup, render, screen, within } from '@testing-library/react';
import { MemoryRouter } from 'react-router';
import { afterEach, describe, expect, it } from 'vitest';
import { ProjectPreview } from '@/apps/landing/modules/home/components';
import { LandingPage } from '@/apps/landing/modules/home';

afterEach(cleanup);

describe('Landing components', () => {
    it('renders section anchors and links to both Workspace forms', () => {
        render(
            <MemoryRouter>
                <LandingPage signInHref="/workspace/sign-in" signUpHref="/workspace/sign-up" />
            </MemoryRouter>,
        );

        const navigation = within(screen.getByRole('navigation', { name: 'Product sections' }));

        for (const [label, anchor] of [
            ['Product', 'product'],
            ['Workflow', 'workflow'],
            ['Board', 'board'],
            ['Task view', 'task-view'],
        ] as const) {
            expect(navigation.getByRole('link', { name: label }).getAttribute('href')).toBe(
                `/#${anchor}`,
            );
            expect(document.getElementById(anchor)).not.toBeNull();
        }

        for (const link of screen.getAllByRole('link', { name: 'Sign in' })) {
            expect(link.getAttribute('href')).toBe('/workspace/sign-in');
        }

        for (const link of screen.getAllByRole('link', { name: 'Get started' })) {
            expect(link.getAttribute('href')).toBe('/workspace/sign-up');
        }
    });

    it('shows tasks in the structure preview and release names in the diagram', () => {
        const { rerender } = render(<ProjectPreview variant="structure" />);
        expect(screen.getByText('Invite teammates by email')).toBeTruthy();

        rerender(<ProjectPreview variant="release-diagram" />);
        expect(screen.getByText('Project structure')).toBeTruthy();
        expect(screen.getByText('Workspace sharing')).toBeTruthy();
        expect(screen.queryByText('Invite teammates by email')).toBeNull();
    });
});
