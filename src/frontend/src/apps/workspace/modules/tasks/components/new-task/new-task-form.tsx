import { useState } from 'react';
import { DialogTitle, DialogDescription, DialogClose, Button, Input, Textarea } from '@/shared/ui';
import { X } from 'lucide-react';
import { Field } from '@/apps/workspace/shared/workspace-ui';
import { NewTaskSelectors } from './new-task-selectors';

export function NewTaskForm({ onSubmit }: { onSubmit: () => void }) {
    const [title, setTitle] = useState('');

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                onSubmit();
            }}
        >
            <header className="task-dialog-header">
                <div>
                    <DialogTitle>New task</DialogTitle>
                    <DialogDescription>Atlas</DialogDescription>
                </div>
                <DialogClose asChild>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        className="icon-button"
                        aria-label="Close new task"
                    >
                        <X />
                    </Button>
                </DialogClose>
            </header>
            <div className="task-dialog-fields">
                <Field label="Title" id="new-task-title">
                    <Input
                        id="new-task-title"
                        placeholder="Enter a task title"
                        value={title}
                        onChange={(event) => setTitle(event.currentTarget.value)}
                        required
                    />
                </Field>
                <Field label="Description" id="new-task-description">
                    <Textarea
                        id="new-task-description"
                        placeholder="Describe the work to be done…"
                        rows={3}
                    />
                </Field>
                <NewTaskSelectors />
            </div>
            <footer className="task-dialog-footer">
                <DialogClose asChild>
                    <Button variant="outline" type="button">
                        Cancel
                    </Button>
                </DialogClose>
                <Button type="submit" disabled={!title.trim()}>
                    Create task
                </Button>
            </footer>
        </form>
    );
}
