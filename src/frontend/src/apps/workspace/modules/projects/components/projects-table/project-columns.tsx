import { createColumnHelper, rowPaginationFeature, tableFeatures } from '@tanstack/react-table';
import { Box } from 'lucide-react';
import { Link } from 'react-router';
import { IconTile } from '@/shared/ui';
import type { Project } from '../../api';
import { editProjectPath } from '../../routes';
import { ProjectActions } from '../project-actions';

export type ProjectArchiveTarget = Pick<Project, 'id' | 'name'> & {
    trigger: HTMLButtonElement | null;
};

export const projectTableFeatures = tableFeatures({ rowPaginationFeature });

export const projectColumnClasses: Readonly<Partial<Record<string, string>>> = {
    key: 'workspace-projects-key',
    actions: 'workspace-projects-actions',
};

const column = createColumnHelper<typeof projectTableFeatures, Project>();

export function projectColumns(
    listSearch: string,
    showingPreviousPage: boolean,
    onArchive: (target: ProjectArchiveTarget) => void,
) {
    return column.columns([
        column.accessor('name', {
            header: 'Project',
            cell: ({ row }) => {
                const { id, name, description } = row.original;
                const identity = (
                    <>
                        <IconTile icon={Box} />
                        <div className="workspace-projects-identity">
                            <strong>{name}</strong>
                            {description && <p>{description}</p>}
                        </div>
                    </>
                );

                return showingPreviousPage ? (
                    <div className="workspace-projects-item">{identity}</div>
                ) : (
                    <Link
                        className="workspace-projects-item"
                        to={editProjectPath(id)}
                        state={{ projectsSearch: listSearch }}
                    >
                        {identity}
                    </Link>
                );
            },
        }),
        column.accessor('key', {
            header: 'Key',
            cell: ({ getValue }) => (
                <span className="workspace-projects-key-badge">{getValue()}</span>
            ),
        }),
        column.display({
            id: 'actions',
            header: () => <span className="sr-only">Actions</span>,
            cell: ({ row }) => {
                const { id, name } = row.original;

                return (
                    <ProjectActions
                        id={id}
                        name={name}
                        listSearch={listSearch}
                        disabled={showingPreviousPage}
                        onArchive={(trigger) => onArchive({ id, name, trigger })}
                    />
                );
            },
        }),
    ]);
}
