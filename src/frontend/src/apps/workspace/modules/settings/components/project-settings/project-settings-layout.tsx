import type { ReactNode } from 'react';
import { type SettingsSection, sections } from './sections';
import { Button } from '@/shared/ui';
import { UserPlus, Plus } from 'lucide-react';
import { PageHeader } from '@/apps/workspace/shared/workspace-ui';
import { NavLink } from 'react-router';
import './settings.css';

export function ProjectSettingsLayout({
    section,
    links,
    children,
}: {
    section: SettingsSection;
    links: Record<SettingsSection, string>;
    children: ReactNode;
}) {
    const settingsAction = {
        general: (
            <Button className="primary-action" form="general-settings" type="submit">
                Save changes
            </Button>
        ),
        workflow: <Button className="primary-action">Save changes</Button>,
        members: (
            <Button className="primary-action">
                <UserPlus />
                Invite member
            </Button>
        ),
        taskTypes: (
            <Button className="primary-action">
                <Plus />
                Add task type
            </Button>
        ),
    };

    return (
        <>
            <PageHeader
                title="Project settings"
                description="Atlas"
                action={settingsAction[section]}
            />
            <nav className="settings-tabs" aria-label="Project settings">
                {sections.map(({ id, label }) => (
                    <NavLink to={links[id]} end key={id}>
                        {label}
                    </NavLink>
                ))}
            </nav>
            {children}
        </>
    );
}
