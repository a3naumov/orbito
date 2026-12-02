import {
    ProjectSettingsLayout,
    TaskTypesSettings,
    type SettingsSection,
} from '../../../../../components/project-settings';

export function TaskTypesSettingsPage({ links }: { links: Record<SettingsSection, string> }) {
    return (
        <ProjectSettingsLayout section="taskTypes" links={links}>
            <TaskTypesSettings />
        </ProjectSettingsLayout>
    );
}
