import type { Task } from '../../demo';
import { Sheet, SheetContent } from '@/shared/ui';
import { DrawerBody } from './drawer-body';

export function TaskDrawer({
    task,
    taskHref,
    onClose,
}: {
    task: Task | null;
    taskHref: string;
    onClose: () => void;
}) {
    return (
        <Sheet
            open={task !== null}
            onOpenChange={(open) => {
                if (!open) {
                    onClose();
                }
            }}
        >
            <SheetContent side="right" className="task-drawer" showCloseButton={false}>
                {task && (
                    <DrawerBody key={task.key} task={task} taskHref={taskHref} onClose={onClose} />
                )}
            </SheetContent>
        </Sheet>
    );
}
