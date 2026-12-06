import { useMutation } from '@tanstack/react-query';
import { useLocation, useNavigate } from 'react-router';
import { ProjectEditor, ProjectForm } from '../../../components';
import { createProjectMutation } from '../../../queries';
import { projectListLocation } from '../../../routes';

export function NewProjectPage() {
    const listLocation = projectListLocation(useLocation().state);
    const navigate = useNavigate();
    const { mutateAsync } = useMutation(createProjectMutation);

    return (
        <ProjectEditor title="New project" listLocation={listLocation}>
            <ProjectForm
                listLocation={listLocation}
                onSubmit={mutateAsync}
                onSaved={({ id, name }) => {
                    void navigate(listLocation, {
                        replace: true,
                        state: { projectNotice: { kind: 'created', name, projectId: id } },
                    });
                }}
            />
        </ProjectEditor>
    );
}
