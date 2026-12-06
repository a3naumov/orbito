import { CircleAlert, LoaderCircle } from 'lucide-react';
import { useId, useRef, useState } from 'react';
import type { SubmitEvent } from 'react';
import { Link } from 'react-router';
import type { To } from 'react-router';
import { Button, Input, Label } from '@/shared/ui';
import { readProjectNameError } from '../../api';
import { projectNameSchema } from './project-name-schema';
import './styles.css';

interface SavedProject {
    id: string;
    name: string;
}

interface ProjectNameFormProps {
    listLocation: To;
    initialName?: string;
    onSubmitName: (name: string) => Promise<SavedProject>;
    onSaved: (project: SavedProject) => void;
}

export function ProjectNameForm({
    listLocation,
    initialName,
    onSubmitName,
    onSaved,
}: ProjectNameFormProps) {
    const [name, setName] = useState(initialName ?? '');
    const [savedName, setSavedName] = useState(initialName);
    const [errors, setErrors] = useState<ReturnType<typeof readProjectNameError>>({});
    const [isPending, setPending] = useState(false);
    const inputId = useId();
    const nameInput = useRef<HTMLInputElement>(null);
    const submitting = useRef(false);
    const editing = initialName !== undefined;
    const action = editing ? 'Save changes' : 'Create project';
    const pendingAction = editing ? 'Saving changes…' : 'Creating project…';

    async function submit(event: SubmitEvent<HTMLFormElement>) {
        event.preventDefault();

        if (submitting.current || name.trim() === savedName) {
            return;
        }

        const form = event.currentTarget;
        const result = projectNameSchema.safeParse(name);

        if (!result.success) {
            setErrors({ name: result.error.issues[0]?.message ?? 'Enter a project name.' });
            nameInput.current?.focus();

            return;
        }

        submitting.current = true;
        setPending(true);
        setErrors({});

        try {
            const saved = await onSubmitName(result.data);

            if (form.isConnected) {
                setName(saved.name);
                setSavedName(saved.name);
                onSaved(saved);
            }
        } catch (error) {
            const fallback = editing
                ? 'Couldn’t save the changes. Try again.'
                : 'Couldn’t create the project. Try again.';
            const nextErrors = readProjectNameError(error, fallback);
            setErrors(nextErrors);

            if (nextErrors.name) {
                nameInput.current?.focus();
            }
        } finally {
            submitting.current = false;
            setPending(false);
        }
    }

    return (
        <form
            className="project-name-form"
            data-editing={editing || undefined}
            noValidate
            onSubmit={(event) => {
                void submit(event);
            }}
        >
            {errors.form && (
                <p className="project-name-form-alert" role="alert">
                    <CircleAlert aria-hidden="true" />
                    {errors.form}
                </p>
            )}
            <div className="project-name-form-details">
                <h2>Project details</h2>
                <div className="project-name-form-field">
                    <Label htmlFor={inputId}>
                        Project name <span aria-hidden="true">*</span>
                    </Label>
                    <Input
                        id={inputId}
                        ref={nameInput}
                        type="text"
                        name="name"
                        placeholder="e.g. Atlas"
                        autoComplete="off"
                        required
                        readOnly={isPending}
                        aria-invalid={errors.name ? true : undefined}
                        aria-describedby={errors.name ? `${inputId}-error` : undefined}
                        value={name}
                        onChange={(event) => {
                            setName(event.currentTarget.value);

                            if (errors.name || errors.form) {
                                setErrors({});
                            }
                        }}
                    />
                    {errors.name && (
                        <p id={`${inputId}-error`} className="project-name-form-error" role="alert">
                            <CircleAlert aria-hidden="true" />
                            {errors.name}
                        </p>
                    )}
                </div>
            </div>
            <div className="project-name-form-actions">
                <Button className="project-name-form-cancel" variant="outline" asChild>
                    <Link to={listLocation} replace>
                        Cancel
                    </Link>
                </Button>
                <Button
                    className="project-name-form-submit"
                    type="submit"
                    disabled={!name.trim() || name.trim() === savedName || isPending}
                    data-submitting={isPending || undefined}
                >
                    {isPending && (
                        <LoaderCircle className="motion-safe:animate-spin" aria-hidden="true" />
                    )}
                    {isPending ? pendingAction : action}
                </Button>
            </div>
            <span className="sr-only" role="status">
                {isPending ? pendingAction : null}
            </span>
        </form>
    );
}
