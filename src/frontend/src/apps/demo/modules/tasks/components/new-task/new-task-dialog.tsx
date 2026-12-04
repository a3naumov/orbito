import { Dialog, DialogContent } from '@/shared/ui';
import { NewTaskForm } from './new-task-form';

export function NewTaskDialog({
    open,
    onOpenChange,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                className="task-dialog"
                showCloseButton={false}
                onOpenAutoFocus={(event) => {
                    const title = document.getElementById('new-task-title');

                    if (title) {
                        event.preventDefault();
                        title.focus();
                    }
                }}
            >
                <NewTaskForm onSubmit={() => onOpenChange(false)} />
            </DialogContent>
        </Dialog>
    );
}
