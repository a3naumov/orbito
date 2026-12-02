import {
    ProjectSettingsLayout,
    GeneralSettings,
    type SettingsSection,
} from '../../../../components/project-settings';

export function GeneralSettingsPage({ links }: { links: Record<SettingsSection, string> }) {
    return (
        <ProjectSettingsLayout section="general" links={links}>
            <GeneralSettings />
        </ProjectSettingsLayout>
    );
}
