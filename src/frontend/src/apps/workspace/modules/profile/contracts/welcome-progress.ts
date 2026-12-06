export interface WelcomeProject {
    id: string;
    name: string;
    key: string;
}

export type WelcomeProgress =
    | { step: 'name' }
    | { step: 'first-project' }
    | { step: 'project-ready'; project: WelcomeProject };

export interface WelcomeProjectFormProps {
    onBack: () => void;
    onCreated: (project: WelcomeProject) => void;
}
