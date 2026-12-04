import { previewReleases, previewTasks } from './preview-data';
import { ReleaseDiagram } from './release-diagram';
import { StructurePreview } from './structure-preview';

export function ProjectPreview({ variant }: { variant: 'structure' | 'release-diagram' }) {
    return variant === 'structure' ? (
        <StructurePreview releases={previewReleases} tasks={previewTasks} />
    ) : (
        <ReleaseDiagram releases={previewReleases} />
    );
}
