import { Box, FolderOpen } from 'lucide-react';

export function ProjectMark({
    tone = 'slate',
    size = 'normal',
}: {
    tone?: string;
    size?: 'small' | 'normal';
}) {
    return (
        <span className={`project-mark project-mark-${size}`} data-tone={tone}>
            {tone === 'slate' ? <Box /> : <FolderOpen />}
        </span>
    );
}
