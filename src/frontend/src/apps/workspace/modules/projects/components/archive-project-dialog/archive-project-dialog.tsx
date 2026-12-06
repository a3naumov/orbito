import { useMutation } from '@tanstack/react-query';
import { Archive, LoaderCircle, X } from 'lucide-react';
import { useRef } from 'react';
import { Button, Dialog, DialogContent, DialogDescription, DialogTitle } from '@/shared/ui';
import { archiveProjectMutation } from '../../queries';
import './styles.css';

interface ArchiveProjectDialogProps {
    project: { id: string; name: string };
    onClose: () => void;
    onArchived: () => void;
    onRestoreFocus: (archived: boolean) => void;
}

export function ArchiveProjectDialog({
    project,
    onClose,
    onArchived,
    onRestoreFocus,
}: ArchiveProjectDialogProps) {
    const { mutate, isPending, isError } = useMutation(archiveProjectMutation);
    const cancel = useRef<HTMLButtonElement>(null);
    const submitting = useRef(false);
    const archived = useRef(false);

    function close() {
        if (!submitting.current) {
            onClose();
        }
    }

    function archive() {
        if (submitting.current) {
            return;
        }

        submitting.current = true;
        mutate(project.id, {
            onSuccess: () => {
                archived.current = true;
                onArchived();
            },
            onSettled: () => {
                submitting.current = false;
            },
        });
    }

    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open) {
                    close();
                }
            }}
        >
            <DialogContent
                className="archive-project-dialog"
                overlayClassName="archive-project-scrim"
                showCloseButton={false}
                onOpenAutoFocus={(event) => {
                    event.preventDefault();
                    cancel.current?.focus();
                }}
                onCloseAutoFocus={(event) => {
                    event.preventDefault();
                    onRestoreFocus(archived.current);
                }}
            >
                <div className="archive-project-dialog-body">
                    <div className="archive-project-dialog-heading">
                        <span className="archive-project-dialog-icon">
                            <Archive aria-hidden="true" />
                        </span>
                        <DialogTitle>Archive {project.name}?</DialogTitle>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            className="archive-project-dialog-close"
                            aria-label="Close"
                            disabled={isPending}
                            onClick={close}
                        >
                            <X aria-hidden="true" />
                        </Button>
                    </div>
                    <DialogDescription>
                        {project.name} will be hidden from active project lists.
                    </DialogDescription>
                    {isError && (
                        <p className="archive-project-dialog-error" role="alert">
                            Couldn’t archive the project. Try again.
                        </p>
                    )}
                </div>
                <div className="archive-project-dialog-actions">
                    <Button
                        ref={cancel}
                        type="button"
                        variant="outline"
                        disabled={isPending}
                        onClick={close}
                    >
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        className="archive-project-dialog-confirm"
                        variant="destructive"
                        disabled={isPending}
                        onClick={archive}
                    >
                        {isPending && (
                            <LoaderCircle className="motion-safe:animate-spin" aria-hidden="true" />
                        )}
                        {isPending ? 'Archiving…' : 'Archive project'}
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}
