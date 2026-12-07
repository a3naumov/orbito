export const projectsPath = '/projects';
export const newProjectPath = `${projectsPath}/new`;
export const editProjectRoute = `${projectsPath}/:projectId/edit`;

export function editProjectPath(id: string) {
    return `${projectsPath}/${encodeURIComponent(id)}/edit`;
}

export function projectListLocation(state: unknown) {
    const search =
        state &&
        typeof state === 'object' &&
        'projectsSearch' in state &&
        typeof state.projectsSearch === 'string' &&
        state.projectsSearch.startsWith('?')
            ? state.projectsSearch
            : '';

    return { pathname: projectsPath, search };
}
