import {
    ProjectSettingsLayout,
    MembersSettings,
    type SettingsSection,
} from '../../../../../components/project-settings';

export function MembersSettingsPage({ links }: { links: Record<SettingsSection, string> }) {
    return (
        <ProjectSettingsLayout section="members" links={links}>
            <MembersSettings />
        </ProjectSettingsLayout>
    );
}
