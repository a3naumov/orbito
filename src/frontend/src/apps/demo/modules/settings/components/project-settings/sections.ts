export const sections = [
    { id: 'general', label: 'General' },
    { id: 'members', label: 'Members' },
    { id: 'workflow', label: 'Workflow' },
    { id: 'taskTypes', label: 'Task types' },
] as const;

export type SettingsSection = (typeof sections)[number]['id'];
