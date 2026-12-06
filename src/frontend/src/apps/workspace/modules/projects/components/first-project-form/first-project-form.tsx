import { useMutation } from '@tanstack/react-query';
import { createProjectMutation } from '../../queries';
import { ProjectForm } from '../project-form';

interface FirstProjectFormProps {
    onBack: () => void;
    onCreated: (project: { id: string; name: string; key: string }) => void;
}

export function FirstProjectForm({ onBack, onCreated }: FirstProjectFormProps) {
    const { mutateAsync } = useMutation(createProjectMutation);

    return <ProjectForm onBack={onBack} onSubmit={mutateAsync} onSaved={onCreated} />;
}
