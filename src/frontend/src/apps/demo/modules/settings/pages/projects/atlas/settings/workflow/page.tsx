import {
    ProjectSettingsLayout,
    WorkflowSettings,
    type SettingsSection,
} from '../../../../../components/project-settings';

export function WorkflowSettingsPage({ links }: { links: Record<SettingsSection, string> }) {
    return (
        <ProjectSettingsLayout section="workflow" links={links}>
            <WorkflowSettings />
        </ProjectSettingsLayout>
    );
}
