import { useMutation, useQuery } from '@tanstack/react-query';
import { Archive, LoaderCircle } from 'lucide-react';
import { useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { useLocation, useNavigate, useParams } from 'react-router';
import { z } from 'zod';
import { Button } from '@/shared/ui';
import {
    ArchiveProjectDialog,
    ProjectEditor,
    ProjectNameForm,
    ProjectToast,
} from '../../../../components';
import { projectDetailsQuery, updateProjectMutation } from '../../../../queries';
import { projectListLocation } from '../../../../routes';
import './styles.css';

interface EditProjectPageProps {
    renderWorkspace: (content: ReactNode) => ReactNode;
    renderError: (error: unknown, retry: () => void, retrying: boolean) => ReactNode;
    renderNotFound: () => ReactNode;
}

const projectIdSchema = z.guid();

export function EditProjectPage({
    renderWorkspace,
    renderError,
    renderNotFound,
}: EditProjectPageProps) {
    const id = projectIdSchema.safeParse(useParams<'projectId'>().projectId).data?.toLowerCase();
    const query = useQuery(projectDetailsQuery(id));
    const update = useMutation(updateProjectMutation);
    const listLocation = projectListLocation(useLocation().state);
    const navigate = useNavigate();
    const archiveTrigger = useRef<HTMLButtonElement>(null);
    const [archiving, setArchiving] = useState(false);
    const [saved, setSaved] = useState<{ name: string; version: number }>();

    if (!id) {
        return renderNotFound();
    }

    if (query.isError) {
        return renderError(query.error, () => void query.refetch(), query.isFetching);
    }

    const project = query.data;

    return renderWorkspace(
        <ProjectEditor
            title="Edit project"
            listLocation={listLocation}
            {...(project && { projectName: project.name })}
        >
            {project ? (
                <>
                    <ProjectNameForm
                        key={id}
                        initialName={project.name}
                        listLocation={listLocation}
                        onSubmitName={async (name) => (await update.mutateAsync({ id, name })).name}
                        onSaved={(name) => {
                            setSaved((previous) => ({
                                name,
                                version: (previous?.version ?? 0) + 1,
                            }));
                        }}
                    />
                    <section className="edit-project-archive">
                        <div className="edit-project-archive-copy">
                            <span className="edit-project-archive-icon">
                                <Archive aria-hidden="true" />
                            </span>
                            <div>
                                <h2>Project lifecycle</h2>
                                <p>Archiving hides {project.name} from active project lists.</p>
                            </div>
                        </div>
                        <Button
                            ref={archiveTrigger}
                            type="button"
                            variant="outline"
                            disabled={update.isPending}
                            onClick={() => setArchiving(true)}
                        >
                            Archive project
                        </Button>
                    </section>
                    {archiving && (
                        <ArchiveProjectDialog
                            project={project}
                            onClose={() => setArchiving(false)}
                            onArchived={() => {
                                void navigate(listLocation, {
                                    replace: true,
                                    state: {
                                        projectNotice: { kind: 'archived', name: project.name },
                                    },
                                });
                            }}
                            onRestoreFocus={(archived) => {
                                if (!archived) {
                                    archiveTrigger.current?.focus();
                                }
                            }}
                        />
                    )}
                    {saved && (
                        <ProjectToast
                            key={saved.version}
                            kind="updated"
                            name={saved.name}
                            onDismiss={() => setSaved(undefined)}
                        />
                    )}
                </>
            ) : (
                <p className="edit-project-loading" role="status">
                    <LoaderCircle className="motion-safe:animate-spin" aria-hidden="true" />
                    Loading project…
                </p>
            )}
        </ProjectEditor>,
    );
}
