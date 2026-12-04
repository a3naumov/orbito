import type { Task } from '../../demo';
import { Bug, Bookmark, ClipboardList } from 'lucide-react';
import { IconTile } from '@/shared/ui';

export function TaskTypeIcon({ type }: { type: Task['type'] }) {
    const Icon = type === 'Bug' ? Bug : type === 'Story' ? Bookmark : ClipboardList;
    const tone = type === 'Bug' ? 'orange' : type === 'Story' ? 'blue' : 'slate';

    return <IconTile icon={Icon} tone={tone} />;
}
