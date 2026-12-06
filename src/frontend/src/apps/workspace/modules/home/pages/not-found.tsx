import { WorkspaceErrorScreen } from '@/apps/workspace/shared/error-screen';

export function NotFoundPage({
    projectsHref,
    signInHref,
}: {
    projectsHref: string;
    signInHref: string;
}) {
    return (
        <WorkspaceErrorScreen status={404} projectsHref={projectsHref} signInHref={signInHref} />
    );
}
